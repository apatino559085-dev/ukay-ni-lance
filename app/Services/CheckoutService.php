<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ShipmentStatus;
use App\Models\Address;
use App\Models\Cart;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CheckoutService
{
    public function __construct(
        private readonly ShippingService $shippingService,
    ) {}

    /**
     * Atomically validate availability, lock product rows, reserve inventory, and create an order.
     *
     * @param  array<string, mixed>  $customerData
     */
    public function placeOrder(
        Cart $cart,
        array $customerData,
        ?User $user = null,
        ?string $sessionId = null,
    ): Order {
        $idempotencyKey = (string) ($customerData['idempotency_key'] ?? '');

        if ($idempotencyKey !== '') {
            $existing = Order::query()
                ->with(['items', 'latestPayment', 'shipment'])
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($cart, $customerData, $user, $sessionId, $idempotencyKey): Order {
            if ($idempotencyKey !== '') {
                $existingInTx = Order::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingInTx) {
                    return $existingInTx->load(['items', 'latestPayment', 'shipment']);
                }
            }

            $cartItems = $cart->items()->orderBy('product_id')->get();
            if ($cartItems->isEmpty()) {
                throw new RuntimeException('Your shopping cart is empty.');
            }

            $paymentMethod = (string) $customerData['payment_method'];
            $region = (string) $customerData['region'];

            if ($paymentMethod === 'cod' && ! $this->shippingService->supportsCod($region, (string) ($customerData['province'] ?? ''))) {
                throw new RuntimeException("Cash on Delivery is currently unavailable for {$region}. Please select online payment.");
            }

            $subtotal = 0.0;
            $lockedLineItems = [];

            foreach ($cartItems as $cartItem) {
                /** @var Product|null $product */
                $product = Product::query()
                    ->whereKey($cartItem->product_id)
                    ->lockForUpdate()
                    ->first();

                if (! $product || $product->trashed() || $product->status !== ProductStatus::Published) {
                    throw new RuntimeException('Sorry, one of the items in your cart is no longer available.');
                }

                $qty = (int) $cartItem->quantity;
                if ($qty < 1) {
                    throw new RuntimeException('Invalid quantity in cart.');
                }

                if ($product->is_unique && config('ukay.inventory.enforce_unique_max_qty', true) && $qty > 1) {
                    throw new RuntimeException("Sorry, \"{$product->name}\" is a unique 1-of-1 piece and only 1 may be purchased.");
                }

                if ($product->availableStock() < $qty) {
                    throw new RuntimeException("Sorry, \"{$product->name}\" was just sold or reserved by another customer.");
                }

                $unitPrice = (float) $product->price;
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;

                $lockedLineItems[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            $shippingCalc = $this->shippingService->calculateShipping($region, $subtotal);
            $shippingFee = (float) $shippingCalc['shipping_fee'];
            $discountTotal = 0.0;
            $grandTotal = round(max(0, $subtotal - $discountTotal + $shippingFee), 2);

            $initialPaymentStatus = $paymentMethod === 'cod'
                ? PaymentStatus::CodCollectionPending
                : PaymentStatus::Pending;

            $addressSnapshot = [
                'recipient_name' => (string) $customerData['customer_name'],
                'phone' => (string) $customerData['customer_phone'],
                'region' => $region,
                'province' => (string) $customerData['province'],
                'city_or_municipality' => (string) $customerData['city_or_municipality'],
                'barangay' => (string) $customerData['barangay'],
                'street_address' => (string) $customerData['street_address'],
                'postal_code' => $customerData['postal_code'] ?? null,
                'address_notes' => $customerData['notes'] ?? null,
            ];

            $order = Order::query()->create([
                'order_number' => $this->generateOrderNumber(),
                'tracking_token' => bin2hex(random_bytes(24)),
                'user_id' => $user?->id,
                'customer_name' => (string) $customerData['customer_name'],
                'customer_email' => $customerData['customer_email'] ?? null,
                'customer_phone' => (string) $customerData['customer_phone'],
                'shipping_address_snapshot' => $addressSnapshot,
                'subtotal' => $subtotal,
                'shipping_fee' => $shippingFee,
                'discount_total' => $discountTotal,
                'grand_total' => $grandTotal,
                'payment_method' => $paymentMethod,
                'payment_status' => $initialPaymentStatus,
                'order_status' => OrderStatus::Pending,
                'idempotency_key' => $idempotencyKey !== '' ? $idempotencyKey : null,
                'notes' => $customerData['notes'] ?? null,
            ]);

            $reservationMinutes = (int) config('ukay.inventory.reservation_minutes', 30);
            $expiresAt = now()->addMinutes($reservationMinutes);

            foreach ($lockedLineItems as $line) {
                /** @var Product $product */
                $product = $line['product'];
                $qty = $line['quantity'];

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'sku_snapshot' => $product->sku,
                    'product_name_snapshot' => $product->name,
                    'size_snapshot' => $product->size,
                    'quantity' => $qty,
                    'unit_price' => $line['unit_price'],
                    'line_total' => $line['line_total'],
                ]);

                $product->increment('reserved_quantity', $qty);

                InventoryReservation::query()->create([
                    'product_id' => $product->id,
                    'order_id' => $order->id,
                    'session_id' => $sessionId,
                    'quantity' => $qty,
                    'status' => 'active',
                    'expires_at' => $expiresAt,
                ]);
            }

            $gateway = match ($paymentMethod) {
                'cod' => 'cod',
                'gcash' => 'gcash',
                'bank_transfer' => 'bank_transfer',
                default => config('ukay.payments.default_gateway', 'maya'),
            };

            $gatewayReference = in_array($paymentMethod, ['gcash', 'bank_transfer'], true)
                ? ($customerData['payment_reference'] ?? null)
                : null;

            Payment::query()->create([
                'order_id' => $order->id,
                'payment_gateway' => $gateway,
                'payment_method' => $paymentMethod,
                'gateway_reference' => $gatewayReference,
                'amount' => $grandTotal,
                'amount_tendered' => null,
                'change_amount' => 0,
                'currency' => config('ukay.currency', 'PHP'),
                'status' => $initialPaymentStatus,
            ]);

            Shipment::query()->create([
                'order_id' => $order->id,
                'shipping_fee' => $shippingFee,
                'shipment_status' => ShipmentStatus::AwaitingShipment,
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'previous_status' => null,
                'new_status' => OrderStatus::Pending->value,
                'notes' => 'Order placed via storefront checkout.',
                'changed_by' => $user?->id,
            ]);

            if ($user && ! empty($customerData['save_address'])) {
                Address::query()->create([
                    'user_id' => $user->id,
                    'label' => 'Checkout Address',
                    'recipient_name' => $addressSnapshot['recipient_name'],
                    'phone' => $addressSnapshot['phone'],
                    'region' => $addressSnapshot['region'],
                    'province' => $addressSnapshot['province'],
                    'city_or_municipality' => $addressSnapshot['city_or_municipality'],
                    'barangay' => $addressSnapshot['barangay'],
                    'street_address' => $addressSnapshot['street_address'],
                    'postal_code' => $addressSnapshot['postal_code'],
                    'address_notes' => $addressSnapshot['address_notes'],
                    'is_default' => ! $user->addresses()->exists(),
                ]);
            }

            $cart->items()->delete();

            return $order->load(['items', 'latestPayment', 'shipment']);
        });
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'UKY-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}
