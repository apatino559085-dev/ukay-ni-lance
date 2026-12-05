<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CartService
{
    public function getOrCreateCart(?User $user = null, ?string $sessionId = null): Cart
    {
        $user ??= Auth::user();

        if ($user) {
            return Cart::query()->firstOrCreate(['user_id' => $user->id]);
        }

        $token = $this->resolveGuestToken($sessionId, createIfMissing: true);

        return Cart::query()->firstOrCreate(['session_id' => $token]);
    }

    public function findExistingCart(?User $user = null, ?string $sessionId = null): ?Cart
    {
        $user ??= Auth::user();

        if ($user) {
            return Cart::query()->where('user_id', $user->id)->first();
        }

        $token = $this->resolveGuestToken($sessionId, createIfMissing: false);
        if (! $token) {
            return null;
        }

        return Cart::query()->where('session_id', $token)->first();
    }

    private function resolveGuestToken(?string $explicitToken, bool $createIfMissing): ?string
    {
        if ($explicitToken !== null && $explicitToken !== '') {
            return $explicitToken;
        }

        $token = session()->get('cart_token');
        if (! $token && $createIfMissing) {
            $token = (string) Str::uuid();
            session()->put('cart_token', $token);
        }

        return is_string($token) && $token !== '' ? $token : null;
    }

    public function addItem(Product $product, int $quantity = 1, ?User $user = null, ?string $sessionId = null): CartItem
    {
        if (! $product->isPurchasable()) {
            throw new RuntimeException('Sorry, this item was just sold or is no longer available.');
        }

        $maxQty = $product->maxOrderableQuantity();
        if ($quantity < 1 || $maxQty < 1) {
            throw new RuntimeException('Sorry, this item is currently unavailable.');
        }

        $cart = $this->getOrCreateCart($user, $sessionId);

        $existing = CartItem::query()
            ->where('cart_id', $cart->id)
            ->where('product_id', $product->id)
            ->first();

        $desiredQty = $existing ? ($existing->quantity + $quantity) : $quantity;
        $finalQty = min($desiredQty, $maxQty);

        if ($existing) {
            $existing->update([
                'quantity' => $finalQty,
                'unit_price_snapshot' => $product->price,
            ]);

            return $existing;
        }

        return CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => $finalQty,
            'unit_price_snapshot' => $product->price,
        ]);
    }

    public function updateQuantity(CartItem $item, int $quantity): void
    {
        if ($quantity < 1) {
            $item->delete();

            return;
        }

        $product = $item->product;
        if (! $product || ! $product->isPurchasable()) {
            $item->delete();
            throw new RuntimeException('Sorry, this item was just sold and has been removed from your cart.');
        }

        $maxQty = $product->maxOrderableQuantity();
        $item->update([
            'quantity' => min($quantity, $maxQty),
            'unit_price_snapshot' => $product->price,
        ]);
    }

    public function removeItem(CartItem $item): void
    {
        $item->delete();
    }

    /**
     * Revalidate every cart item against live DB availability and current product prices.
     *
     * @return list<string> Warnings for any items removed or adjusted
     */
    public function syncAndCleanCart(Cart $cart): array
    {
        $warnings = [];
        $items = $cart->items()->with('product.primaryImage')->get();

        foreach ($items as $item) {
            $product = $item->product;

            if (! $product || $product->trashed() || ! $product->isPurchasable()) {
                $name = $product?->name ?? 'An item in your cart';
                $warnings[] = "Sorry, \"{$name}\" was just sold or is no longer available and was removed from your cart.";
                $item->delete();

                continue;
            }

            $maxQty = $product->maxOrderableQuantity();
            $updates = [];

            if ($item->quantity > $maxQty) {
                $updates['quantity'] = $maxQty;
                $warnings[] = "Quantity for \"{$product->name}\" was adjusted to {$maxQty} based on available stock.";
            }

            if ((float) $item->unit_price_snapshot !== (float) $product->price) {
                $updates['unit_price_snapshot'] = $product->price;
            }

            if ($updates !== []) {
                $item->update($updates);
            }
        }

        return $warnings;
    }

    public function subtotal(Cart $cart): float
    {
        $cart->loadMissing('items.product');

        return (float) $cart->items->sum(function (CartItem $item): float {
            if (! $item->product) {
                return 0.0;
            }

            return (float) $item->product->price * $item->quantity;
        });
    }

    public function itemCount(?User $user = null, ?string $sessionId = null): int
    {
        $cart = $this->findExistingCart($user, $sessionId);

        if (! $cart) {
            return 0;
        }

        return (int) $cart->items()->sum('quantity');
    }

    public function mergeGuestCartIntoUser(string $guestSessionId, User $user): void
    {
        $guestCart = Cart::query()
            ->with('items.product')
            ->whereNull('user_id')
            ->where('session_id', $guestSessionId)
            ->first();

        if (! $guestCart) {
            return;
        }

        DB::transaction(function () use ($guestCart, $user): void {
            $userCart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

            foreach ($guestCart->items as $guestItem) {
                $product = $guestItem->product;
                if (! $product || ! $product->isPurchasable()) {
                    continue;
                }

                $maxQty = $product->maxOrderableQuantity();
                $existing = CartItem::query()
                    ->where('cart_id', $userCart->id)
                    ->where('product_id', $product->id)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'quantity' => min($existing->quantity + $guestItem->quantity, $maxQty),
                        'unit_price_snapshot' => $product->price,
                    ]);
                } else {
                    CartItem::query()->create([
                        'cart_id' => $userCart->id,
                        'product_id' => $product->id,
                        'quantity' => min($guestItem->quantity, $maxQty),
                        'unit_price_snapshot' => $product->price,
                    ]);
                }
            }

            $guestCart->items()->delete();
            $guestCart->delete();
        });
    }
}
