<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayInterface $gateway,
        private readonly OrderService $orderService,
        private readonly InventoryService $inventoryService,
        private readonly NotificationService $notificationService,
    ) {}

    public function initiateHostedCheckout(Order $order): string
    {
        $session = $this->gateway->createCheckoutSession($order);

        $payment = $order->latestPayment;
        if ($payment) {
            $payment->update([
                'gateway_reference' => $session['checkout_id'],
                'gateway_metadata' => [
                    'checkout_id' => $session['checkout_id'],
                    'initiated_at' => now()->toIso8601String(),
                ],
            ]);
        }

        return $session['redirect_url'];
    }

    /**
     * Query the payment gateway directly and apply verified payment state to the order.
     * Never trusts client redirect URLs without server-side confirmation.
     */
    public function verifyAndSyncOrderPayment(Order $order, ?string $gatewayReference = null): Payment
    {
        return DB::transaction(function () use ($order, $gatewayReference): Payment {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            /** @var Payment $payment */
            $payment = $lockedOrder->payments()->latest('id')->lockForUpdate()->firstOrFail();

            if (in_array($payment->status, [PaymentStatus::Paid, PaymentStatus::Refunded], true)) {
                return $payment;
            }

            $reference = $gatewayReference ?: $payment->gateway_reference;
            if (! $reference) {
                return $payment;
            }

            $verified = $this->gateway->fetchPaymentStatus($reference);

            return $this->applyVerifiedResult($lockedOrder, $payment, $verified);
        });
    }

    /**
     * Process incoming payment webhook safely: source check, idempotency, and server verification.
     *
     * @return array{status: string, message: string}
     */
    public function handleWebhook(Request $request, string $provider = 'maya'): array
    {
        if (! $this->gateway->verifyWebhookSignature($request)) {
            Log::warning('Rejected unauthorized payment webhook request.', [
                'provider' => $provider,
                'ip' => $request->ip(),
            ]);
            throw new RuntimeException('Unauthorized webhook source.', 403);
        }

        $payload = $request->all();
        $eventId = (string) ($payload['id'] ?? $payload['eventId'] ?? '');
        $gatewayRef = (string) ($payload['id'] ?? $payload['paymentId'] ?? $payload['checkoutId'] ?? '');
        $orderRef = (string) ($payload['requestReferenceNumber'] ?? '');
        $eventType = (string) ($payload['status'] ?? $payload['name'] ?? 'UNKNOWN');

        if ($eventId === '' || $orderRef === '') {
            throw new RuntimeException('Invalid webhook payload.', 422);
        }

        return DB::transaction(function () use ($provider, $eventId, $gatewayRef, $orderRef, $eventType): array {
            $alreadyProcessed = WebhookEvent::query()
                ->where('provider', $provider)
                ->where('event_id', $eventId)
                ->lockForUpdate()
                ->first();

            if ($alreadyProcessed) {
                return ['status' => 'duplicate', 'message' => 'Event already processed.'];
            }

            // Store sanitized metadata only (no card/PII secrets)
            $webhookEvent = WebhookEvent::query()->create([
                'provider' => $provider,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'payload' => [
                    'event_id' => $eventId,
                    'order_number' => $orderRef,
                    'status' => $eventType,
                ],
                'processed_at' => null,
            ]);

            /** @var Order|null $order */
            $order = Order::query()->where('order_number', $orderRef)->lockForUpdate()->first();
            if (! $order) {
                $webhookEvent->update(['processed_at' => now()]);

                return ['status' => 'ignored', 'message' => 'Order not found.'];
            }

            /** @var Payment|null $payment */
            $payment = $order->payments()->latest('id')->lockForUpdate()->first();
            if (! $payment) {
                $webhookEvent->update(['processed_at' => now()]);

                return ['status' => 'ignored', 'message' => 'Payment record missing.'];
            }

            if ($payment->status === PaymentStatus::Paid) {
                $webhookEvent->update(['processed_at' => now()]);

                return ['status' => 'already_paid', 'message' => 'Order already paid.'];
            }

            $verified = $this->gateway->fetchPaymentStatus($gatewayRef ?: (string) $payment->gateway_reference);
            $this->applyVerifiedResult($order, $payment, $verified);

            $webhookEvent->update(['processed_at' => now()]);

            return ['status' => 'processed', 'message' => 'Webhook processed successfully.'];
        });
    }

    /**
     * @param  array{status: string, amount: float, currency: string, reference: string}  $verified
     */
    private function applyVerifiedResult(Order $order, Payment $payment, array $verified): Payment
    {
        $expectedAmount = round((float) $order->grand_total, 2);
        $receivedAmount = round((float) $verified['amount'], 2);
        $expectedCurrency = strtoupper((string) config('ukay.currency', 'PHP'));
        $receivedCurrency = strtoupper((string) $verified['currency']);

        if ($verified['reference'] !== '' && $verified['reference'] !== $order->order_number) {
            throw new RuntimeException('Payment reference mismatch.');
        }

        if ($verified['status'] === 'paid') {
            if (abs($expectedAmount - $receivedAmount) > 0.01 || $receivedCurrency !== $expectedCurrency) {
                Log::error('Payment amount or currency mismatch detected.', [
                    'order_number' => $order->order_number,
                    'expected_amount' => $expectedAmount,
                    'received_amount' => $receivedAmount,
                    'received_currency' => $receivedCurrency,
                ]);
                throw new RuntimeException('Payment amount or currency mismatch.');
            }

            $payment->update([
                'status' => PaymentStatus::Paid,
                'paid_at' => $payment->paid_at ?? now(),
            ]);

            $order->update(['payment_status' => PaymentStatus::Paid]);

            if ($order->order_status === OrderStatus::Pending) {
                $this->orderService->transitionStatus(
                    $order,
                    OrderStatus::Confirmed,
                    'Online payment verified on server.',
                );
            } else {
                $this->inventoryService->commitOrderReservations($order);
            }

            DB::afterCommit(fn () => $this->notificationService->notifyOrderEvent($order, 'payment_successful'));

            return $payment->fresh();
        }

        if (in_array($verified['status'], ['failed', 'cancelled'], true)) {
            $newPaymentStatus = $verified['status'] === 'cancelled'
                ? PaymentStatus::Cancelled
                : PaymentStatus::Failed;

            $payment->update(['status' => $newPaymentStatus]);
            $order->update(['payment_status' => $newPaymentStatus]);

            if ($order->order_status->canTransitionTo(OrderStatus::Cancelled)) {
                $this->orderService->transitionStatus(
                    $order,
                    OrderStatus::Cancelled,
                    "Online payment {$verified['status']}; reservation released.",
                );
            }

            if ($verified['status'] === 'failed') {
                DB::afterCommit(fn () => $this->notificationService->notifyOrderEvent($order, 'payment_failed'));
            }
        }

        return $payment->fresh();
    }
}
