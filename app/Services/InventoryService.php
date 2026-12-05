<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryService
{
    /**
     * Lock product rows and reserve requested quantities for an order or checkout session.
     *
     * @param  array<int, array{product_id: int, quantity: int}>  $lineItems
     */
    public function reserveItems(array $lineItems, ?Order $order = null, ?string $sessionId = null): void
    {
        DB::transaction(function () use ($lineItems, $order, $sessionId): void {
            $minutes = (int) config('ukay.inventory.reservation_minutes', 30);
            $expiresAt = now()->addMinutes($minutes);

            foreach ($lineItems as $item) {
                $product = Product::query()
                    ->whereKey($item['product_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $product || $product->status !== ProductStatus::Published) {
                    throw new RuntimeException('Selected product is no longer available.');
                }

                $qty = (int) $item['quantity'];
                if ($qty < 1) {
                    throw new RuntimeException('Invalid quantity requested.');
                }

                if ($product->is_unique && config('ukay.inventory.enforce_unique_max_qty', true) && $qty > 1) {
                    throw new RuntimeException("{$product->name} is a unique 1-of-1 item and only 1 may be purchased.");
                }

                if ($product->availableStock() < $qty) {
                    throw new RuntimeException("Insufficient stock for {$product->name}.");
                }

                $product->increment('reserved_quantity', $qty);

                InventoryReservation::query()->create([
                    'product_id' => $product->id,
                    'order_id' => $order?->id,
                    'session_id' => $sessionId,
                    'quantity' => $qty,
                    'status' => 'active',
                    'expires_at' => $expiresAt,
                ]);
            }
        });
    }

    /**
     * Permanently deduct physical stock once when payment/COD confirmation commits the sale.
     * Idempotent: only converts 'active' reservations.
     */
    public function commitOrderReservations(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $reservations = InventoryReservation::query()
                ->where('order_id', $order->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->get();

            foreach ($reservations as $reservation) {
                $product = Product::query()
                    ->withTrashed()
                    ->whereKey($reservation->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($product) {
                    $deduct = min($product->stock_quantity, $reservation->quantity);
                    $releaseReserved = min($product->reserved_quantity, $reservation->quantity);

                    $product->update([
                        'stock_quantity' => max(0, $product->stock_quantity - $deduct),
                        'reserved_quantity' => max(0, $product->reserved_quantity - $releaseReserved),
                    ]);
                }

                $reservation->update(['status' => 'converted']);
            }
        });
    }

    /**
     * Release reservations or restore sold stock once when an order is cancelled or returned.
     * Idempotent: prevents double restoration across repeated status changes.
     */
    public function releaseOrRestoreForOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $reservations = InventoryReservation::query()
                ->where('order_id', $order->id)
                ->whereIn('status', ['active', 'converted'])
                ->lockForUpdate()
                ->get();

            if ($reservations->isNotEmpty()) {
                foreach ($reservations as $reservation) {
                    $product = Product::query()
                        ->withTrashed()
                        ->whereKey($reservation->product_id)
                        ->lockForUpdate()
                        ->first();

                    if ($product) {
                        if ($reservation->status === 'active') {
                            $product->update([
                                'reserved_quantity' => max(0, $product->reserved_quantity - $reservation->quantity),
                            ]);
                        } elseif ($reservation->status === 'converted') {
                            $newStock = $product->stock_quantity + $reservation->quantity;
                            if ($product->is_unique && config('ukay.inventory.enforce_unique_max_qty', true)) {
                                $newStock = min(1, $newStock);
                            }
                            $product->update(['stock_quantity' => $newStock]);
                        }
                    }

                    $reservation->update(['status' => 'released']);
                }

                return;
            }

            // Fallback when order was created without reservation records (e.g. seeded/manual order)
            $alreadyReleased = InventoryReservation::query()
                ->where('order_id', $order->id)
                ->where('status', 'released')
                ->exists();

            if ($alreadyReleased) {
                return;
            }

            foreach ($order->items as $item) {
                if (! $item->product_id) {
                    continue;
                }

                $product = Product::query()
                    ->withTrashed()
                    ->whereKey($item->product_id)
                    ->lockForUpdate()
                    ->first();

                if (! $product) {
                    continue;
                }

                $newStock = $product->stock_quantity + $item->quantity;
                if ($product->is_unique && config('ukay.inventory.enforce_unique_max_qty', true)) {
                    $newStock = min(1, $newStock);
                }

                $product->update(['stock_quantity' => $newStock]);

                InventoryReservation::query()->create([
                    'product_id' => $product->id,
                    'order_id' => $order->id,
                    'quantity' => $item->quantity,
                    'status' => 'released',
                    'expires_at' => now(),
                ]);
            }
        });
    }

    /**
     * Expire unpaid reservations whose window elapsed.
     */
    public function releaseExpiredReservations(): int
    {
        return DB::transaction(function (): int {
            $expired = InventoryReservation::query()
                ->where('status', 'active')
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())
                ->lockForUpdate()
                ->get();

            foreach ($expired as $reservation) {
                $product = Product::query()
                    ->withTrashed()
                    ->whereKey($reservation->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($product) {
                    $product->update([
                        'reserved_quantity' => max(0, $product->reserved_quantity - $reservation->quantity),
                    ]);
                }

                $reservation->update(['status' => 'expired']);
            }

            return $expired->count();
        });
    }
}
