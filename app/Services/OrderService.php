<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderService
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {}

    public function transitionStatus(
        Order $order,
        OrderStatus $targetStatus,
        ?string $notes = null,
        ?User $actor = null,
    ): Order {
        $actorId = $actor?->id ?? Auth::id();

        return DB::transaction(function () use ($order, $targetStatus, $notes, $actorId): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $currentStatus = $lockedOrder->order_status;

            if ($currentStatus === $targetStatus) {
                return $lockedOrder;
            }

            if (! $currentStatus->canTransitionTo($targetStatus)) {
                throw new InvalidArgumentException(
                    "Invalid order transition from {$currentStatus->label()} to {$targetStatus->label()}."
                );
            }

            $lockedOrder->update(['order_status' => $targetStatus]);

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'previous_status' => $currentStatus->value,
                'new_status' => $targetStatus->value,
                'notes' => $notes,
                'changed_by' => $actorId,
            ]);

            if (in_array($targetStatus, [OrderStatus::Confirmed, OrderStatus::Processing], true)) {
                $this->inventoryService->commitOrderReservations($lockedOrder);
            }

            if (in_array($targetStatus, [OrderStatus::Cancelled, OrderStatus::Returned], true)) {
                $this->inventoryService->releaseOrRestoreForOrder($lockedOrder);

                if (
                    $targetStatus === OrderStatus::Cancelled
                    && $lockedOrder->payment_status === PaymentStatus::CodCollectionPending
                ) {
                    $lockedOrder->update(['payment_status' => PaymentStatus::Cancelled]);
                    $lockedOrder->payments()
                        ->where('status', PaymentStatus::CodCollectionPending->value)
                        ->update(['status' => PaymentStatus::Cancelled->value]);
                }
            }

            if ($targetStatus === OrderStatus::Delivered && $lockedOrder->shipment) {
                $lockedOrder->shipment->update([
                    'shipment_status' => ShipmentStatus::Delivered,
                    'delivered_at' => $lockedOrder->shipment->delivered_at ?? now(),
                ]);
            }

            if ($targetStatus === OrderStatus::FailedDelivery && $lockedOrder->shipment) {
                $lockedOrder->shipment->update([
                    'shipment_status' => ShipmentStatus::DeliveryFailed,
                ]);
            }

            if ($targetStatus === OrderStatus::Returned && $lockedOrder->shipment) {
                $lockedOrder->shipment->update([
                    'shipment_status' => ShipmentStatus::Returned,
                ]);
            }

            $this->auditService->log(
                action: 'order.status_changed',
                auditable: $lockedOrder,
                oldValues: ['order_status' => $currentStatus->value],
                newValues: ['order_status' => $targetStatus->value, 'notes' => $notes],
                userId: $actorId,
            );

            $eventName = match ($targetStatus) {
                OrderStatus::Confirmed => 'order_confirmed',
                OrderStatus::Processing => 'order_processing',
                OrderStatus::Shipped => 'order_shipped',
                OrderStatus::Delivered => 'order_delivered',
                OrderStatus::Cancelled => 'order_cancelled',
                default => null,
            };

            if ($eventName !== null) {
                DB::afterCommit(fn () => $this->notificationService->notifyOrderEvent($lockedOrder, $eventName));
            }

            return $lockedOrder->fresh(['items', 'payments', 'shipment', 'statusHistories']);
        });
    }

    public function updateShipmentStatus(
        Order $order,
        ShipmentStatus $targetStatus,
        ?string $notes = null,
        ?User $actor = null,
    ): Order {
        $actorId = $actor?->id ?? Auth::id();

        return DB::transaction(function () use ($order, $targetStatus, $notes, $actorId): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $shipment = $lockedOrder->shipment()->lockForUpdate()->first();

            if (! $shipment) {
                throw new InvalidArgumentException('No shipment record found for this order.');
            }

            $previousStatus = $shipment->shipment_status;
            if ($previousStatus === $targetStatus) {
                return $lockedOrder;
            }

            if (! $previousStatus->canTransitionTo($targetStatus)) {
                throw new InvalidArgumentException(
                    "Invalid shipment transition from {$previousStatus->label()} to {$targetStatus->label()}."
                );
            }

            $shipment->update([
                'shipment_status' => $targetStatus,
                'shipped_at' => $shipment->shipped_at ?? (in_array($targetStatus, [ShipmentStatus::PickedUp, ShipmentStatus::InTransit, ShipmentStatus::OutForDelivery], true) ? now() : null),
                'delivered_at' => $targetStatus === ShipmentStatus::Delivered ? now() : $shipment->delivered_at,
                'notes' => $notes ?? $shipment->notes,
            ]);

            $this->auditService->log(
                action: 'shipment.status_changed',
                auditable: $shipment,
                oldValues: ['shipment_status' => $previousStatus->value],
                newValues: ['shipment_status' => $targetStatus->value, 'notes' => $notes],
                userId: $actorId,
            );

            $actorUser = $actorId ? User::query()->find($actorId) : null;

            if ($targetStatus === ShipmentStatus::Delivered && $lockedOrder->order_status->canTransitionTo(OrderStatus::Delivered)) {
                $this->transitionStatus($lockedOrder, OrderStatus::Delivered, $notes ?? 'Delivered by courier', $actorUser);
            } elseif ($targetStatus === ShipmentStatus::DeliveryFailed && $lockedOrder->order_status->canTransitionTo(OrderStatus::FailedDelivery)) {
                $this->transitionStatus($lockedOrder, OrderStatus::FailedDelivery, $notes ?? 'Delivery attempt failed', $actorUser);
            } elseif ($targetStatus === ShipmentStatus::Returned && $lockedOrder->order_status->canTransitionTo(OrderStatus::Returned)) {
                $this->transitionStatus($lockedOrder, OrderStatus::Returned, $notes ?? 'Package returned to seller', $actorUser);
            }

            return $lockedOrder->fresh(['items', 'payments', 'shipment', 'statusHistories']);
        });
    }

    public function recordShipmentAndShip(
        Order $order,
        string $courierName,
        string $trackingNumber,
        ?string $notes = null,
        ?User $actor = null,
    ): Order {
        $actorId = $actor?->id ?? Auth::id();

        return DB::transaction(function () use ($order, $courierName, $trackingNumber, $notes, $actorId): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $lockedOrder->order_status->canTransitionTo(OrderStatus::Shipped)) {
                throw new InvalidArgumentException(
                    "Order {$lockedOrder->order_number} cannot be shipped from status {$lockedOrder->order_status->label()}."
                );
            }

            Shipment::query()->updateOrCreate(
                ['order_id' => $lockedOrder->id],
                [
                    'courier_name' => $courierName,
                    'tracking_number' => $trackingNumber,
                    'shipping_fee' => $lockedOrder->shipping_fee,
                    'shipment_status' => ShipmentStatus::InTransit,
                    'shipped_at' => now(),
                    'notes' => $notes,
                ]
            );

            return $this->transitionStatus(
                $lockedOrder,
                OrderStatus::Shipped,
                trim("Shipped via {$courierName} (Tracking: {$trackingNumber})".($notes ? " — {$notes}" : '')),
                $actorId ? User::query()->find($actorId) : null,
            );
        });
    }

    public function markCodCollected(
        Order $order,
        ?string $notes = null,
        ?User $actor = null,
        ?float $amountTendered = null,
    ): Order {
        $actorId = $actor?->id ?? Auth::id();

        return DB::transaction(function () use ($order, $notes, $actorId, $amountTendered): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->payment_method !== 'cod') {
                throw new InvalidArgumentException('COD collection can only be confirmed for COD orders.');
            }

            if (! $lockedOrder->payment_status->canTransitionTo(PaymentStatus::CodCollected)) {
                throw new InvalidArgumentException(
                    "Cannot mark COD collected from payment status {$lockedOrder->payment_status->label()}."
                );
            }

            $grandTotal = round((float) $lockedOrder->grand_total, 2);
            $tendered = $amountTendered !== null ? round($amountTendered, 2) : $grandTotal;

            if ($tendered < $grandTotal) {
                throw new InvalidArgumentException('Amount tendered cannot be less than the order grand total.');
            }

            $changeAmount = round(max(0, $tendered - $grandTotal), 2);
            $oldPaymentStatus = $lockedOrder->payment_status->value;
            $lockedOrder->update(['payment_status' => PaymentStatus::CodCollected]);

            $payment = $lockedOrder->latestPayment;
            if ($payment) {
                $payment->update([
                    'status' => PaymentStatus::CodCollected,
                    'amount_tendered' => $tendered,
                    'change_amount' => $changeAmount,
                    'paid_at' => now(),
                    'gateway_metadata' => array_merge($payment->gateway_metadata ?? [], [
                        'cod_confirmed_by' => $actorId,
                        'cod_notes' => $notes,
                    ]),
                ]);
            }

            $this->auditService->log(
                action: 'order.cod_collected',
                auditable: $lockedOrder,
                oldValues: ['payment_status' => $oldPaymentStatus],
                newValues: [
                    'payment_status' => PaymentStatus::CodCollected->value,
                    'amount_tendered' => $tendered,
                    'change_amount' => $changeAmount,
                    'notes' => $notes,
                ],
                userId: $actorId,
            );

            return $lockedOrder->fresh();
        });
    }

    public function verifyManualPayment(
        Order $order,
        string $gatewayReference,
        ?float $amountTendered = null,
        ?string $notes = null,
        ?User $actor = null,
    ): Order {
        $actorId = $actor?->id ?? Auth::id();

        return DB::transaction(function () use ($order, $gatewayReference, $amountTendered, $notes, $actorId): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedOrder->payment_method, ['gcash', 'bank_transfer'], true)) {
                throw new InvalidArgumentException('Manual payment verification only applies to GCash or Bank Transfer orders.');
            }

            if (! $lockedOrder->payment_status->canTransitionTo(PaymentStatus::Paid)) {
                throw new InvalidArgumentException(
                    "Cannot mark payment paid from status {$lockedOrder->payment_status->label()}."
                );
            }

            $grandTotal = round((float) $lockedOrder->grand_total, 2);
            $tendered = $amountTendered !== null ? round($amountTendered, 2) : $grandTotal;

            if ($tendered < $grandTotal) {
                throw new InvalidArgumentException('Amount received cannot be less than the order grand total.');
            }

            $changeAmount = round(max(0, $tendered - $grandTotal), 2);
            $oldPaymentStatus = $lockedOrder->payment_status->value;
            $lockedOrder->update(['payment_status' => PaymentStatus::Paid]);

            $payment = $lockedOrder->latestPayment;
            if ($payment) {
                $payment->update([
                    'gateway_reference' => $gatewayReference,
                    'status' => PaymentStatus::Paid,
                    'amount_tendered' => $tendered,
                    'change_amount' => $changeAmount,
                    'paid_at' => now(),
                    'gateway_metadata' => array_merge($payment->gateway_metadata ?? [], [
                        'verified_by' => $actorId,
                        'notes' => $notes,
                    ]),
                ]);
            }

            if ($lockedOrder->order_status === OrderStatus::Pending) {
                $this->transitionStatus(
                    $lockedOrder,
                    OrderStatus::Confirmed,
                    trim("Verified {$lockedOrder->paymentMethodLabel()} (Ref: {$gatewayReference})".($notes ? " — {$notes}" : '')),
                    $actorId ? User::query()->find($actorId) : null,
                );
            }

            $this->auditService->log(
                action: 'order.manual_payment_verified',
                auditable: $lockedOrder,
                oldValues: ['payment_status' => $oldPaymentStatus],
                newValues: [
                    'payment_status' => PaymentStatus::Paid->value,
                    'gateway_reference' => $gatewayReference,
                    'amount_tendered' => $tendered,
                    'change_amount' => $changeAmount,
                ],
                userId: $actorId,
            );

            DB::afterCommit(fn () => $this->notificationService->notifyOrderEvent($lockedOrder, 'payment_successful'));

            return $lockedOrder->fresh(['items', 'payments', 'shipment', 'statusHistories']);
        });
    }

    public function overrideShippingFee(Order $order, float $newFee, string $reason, ?User $actor = null): Order
    {
        $actorId = $actor?->id ?? Auth::id();

        return DB::transaction(function () use ($order, $newFee, $reason, $actorId): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedOrder->order_status, [OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Cancelled, OrderStatus::Returned], true)) {
                throw new InvalidArgumentException('Shipping fee cannot be overridden after shipment or cancellation.');
            }

            $oldFee = (float) $lockedOrder->shipping_fee;
            $oldTotal = (float) $lockedOrder->grand_total;
            $newTotal = max(0, (float) $lockedOrder->subtotal - (float) $lockedOrder->discount_total + $newFee);

            $lockedOrder->update([
                'shipping_fee' => $newFee,
                'grand_total' => $newTotal,
            ]);

            $lockedOrder->shipment?->update(['shipping_fee' => $newFee]);

            $this->auditService->log(
                action: 'order.shipping_fee_overridden',
                auditable: $lockedOrder,
                oldValues: ['shipping_fee' => $oldFee, 'grand_total' => $oldTotal],
                newValues: ['shipping_fee' => $newFee, 'grand_total' => $newTotal, 'reason' => $reason],
                userId: $actorId,
            );

            return $lockedOrder->fresh();
        });
    }
}
