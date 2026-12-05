<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MayaCheckoutGateway implements PaymentGatewayInterface
{
    public function baseUrl(): string
    {
        $env = config('ukay.payments.maya.env', 'sandbox');

        return $env === 'production'
            ? rtrim((string) config('ukay.payments.maya.production_base_url', 'https://pg.paymaya.com'), '/')
            : rtrim((string) config('ukay.payments.maya.sandbox_base_url', 'https://pg-sandbox.paymaya.com'), '/');
    }

    public function createCheckoutSession(Order $order): array
    {
        $publicKey = (string) config('ukay.payments.maya.public_key', '');
        if ($publicKey === '') {
            throw new RuntimeException('Maya Checkout is not configured yet (MAYA_PUBLIC_KEY missing). Please choose Cash on Delivery or configure sandbox keys in .env.');
        }

        $order->loadMissing('items');

        $nameParts = preg_split('/\s+/', trim($order->customer_name), 2);
        $firstName = $nameParts[0] ?? $order->customer_name;
        $lastName = $nameParts[1] ?? 'Customer';

        $itemsPayload = $order->items->map(fn ($item) => [
            'name' => $item->product_name_snapshot,
            'quantity' => (int) $item->quantity,
            'code' => $item->sku_snapshot,
            'amount' => [
                'value' => round((float) $item->unit_price, 2),
            ],
            'totalAmount' => [
                'value' => round((float) $item->line_total, 2),
            ],
        ])->values()->all();

        $payload = [
            'totalAmount' => [
                'value' => round((float) $order->grand_total, 2),
                'currency' => config('ukay.currency', 'PHP'),
                'details' => [
                    'subtotal' => round((float) $order->subtotal, 2),
                    'shippingFee' => round((float) $order->shipping_fee, 2),
                    'discount' => round((float) $order->discount_total, 2),
                ],
            ],
            'buyer' => [
                'firstName' => $firstName,
                'lastName' => $lastName,
                'contact' => [
                    'phone' => $order->customer_phone,
                    'email' => $order->customer_email,
                ],
            ],
            'items' => $itemsPayload,
            'redirectUrl' => [
                'success' => route('payment.success', ['order' => $order->order_number, 'token' => $order->tracking_token]),
                'failure' => route('payment.failed', ['order' => $order->order_number, 'token' => $order->tracking_token]),
                'cancel' => route('payment.cancelled', ['order' => $order->order_number, 'token' => $order->tracking_token]),
            ],
            'requestReferenceNumber' => $order->order_number,
        ];

        $response = Http::withBasicAuth($publicKey, '')
            ->acceptJson()
            ->timeout(15)
            ->post($this->baseUrl().'/checkout/v1/checkouts', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Unable to initiate Maya Checkout session. Please try again or use COD.');
        }

        $data = $response->json();
        if (empty($data['checkoutId']) || empty($data['redirectUrl'])) {
            throw new RuntimeException('Maya Checkout returned an incomplete response.');
        }

        return [
            'checkout_id' => (string) $data['checkoutId'],
            'redirect_url' => (string) $data['redirectUrl'],
            'raw_response' => [
                'checkoutId' => $data['checkoutId'],
            ],
        ];
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        if (! config('ukay.payments.maya.verify_webhook_ip', false)) {
            return true;
        }

        $allowedIps = (array) config('ukay.payments.maya.webhook_allowed_ips', []);

        return in_array($request->ip(), $allowedIps, true);
    }

    public function fetchPaymentStatus(string $gatewayReference): array
    {
        $secretKey = (string) config('ukay.payments.maya.secret_key', '');
        if ($secretKey === '') {
            throw new RuntimeException('Maya Secret API Key is not configured.');
        }

        $response = Http::withBasicAuth($secretKey, '')
            ->acceptJson()
            ->timeout(15)
            ->get($this->baseUrl().'/payments/v1/payments/'.urlencode($gatewayReference));

        if (! $response->successful()) {
            throw new RuntimeException('Failed to verify payment status with Maya API.');
        }

        $data = $response->json();
        $rawStatus = strtoupper((string) ($data['status'] ?? 'PENDING'));

        $normalized = match ($rawStatus) {
            'PAYMENT_SUCCESS', 'AUTHORIZED', 'CAPTURED' => 'paid',
            'PAYMENT_FAILED', 'PAYMENT_EXPIRED', 'VOIDED' => 'failed',
            'PAYMENT_CANCELLED' => 'cancelled',
            default => 'pending',
        };

        return [
            'status' => $normalized,
            'amount' => (float) ($data['amount'] ?? ($data['totalAmount']['value'] ?? 0)),
            'currency' => (string) ($data['currency'] ?? ($data['totalAmount']['currency'] ?? 'PHP')),
            'reference' => (string) ($data['requestReferenceNumber'] ?? ''),
        ];
    }
}
