<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use App\Services\ShippingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly ShippingService $shippingService,
    ) {}

    public function index(): View
    {
        $cart = $this->cartService->getOrCreateCart();
        $warnings = $this->cartService->syncAndCleanCart($cart);
        $cart->load('items.product.primaryImage', 'items.product.category');

        $subtotal = $this->cartService->subtotal($cart);
        $threshold = $this->shippingService->freeShippingThreshold();

        return view('storefront.cart', [
            'cart' => $cart,
            'warnings' => $warnings,
            'subtotal' => $subtotal,
            'freeShippingThreshold' => $threshold,
        ]);
    }

    public function add(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        try {
            $this->cartService->addItem($product, (int) ($validated['quantity'] ?? 1));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($request->boolean('buy_now')) {
            return redirect()->route('checkout.show');
        }

        return redirect()->route('cart.index')->with('status', "\"{$product->name}\" added to your cart.");
    }

    public function update(Request $request, CartItem $item): RedirectResponse
    {
        $cart = $this->cartService->getOrCreateCart();
        abort_unless($item->cart_id === $cart->id, 403);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        try {
            $this->cartService->updateQuantity($item, (int) $validated['quantity']);
        } catch (RuntimeException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        return redirect()->route('cart.index')->with('status', 'Cart updated.');
    }

    public function remove(CartItem $item): RedirectResponse
    {
        $cart = $this->cartService->getOrCreateCart();
        abort_unless($item->cart_id === $cart->id, 403);

        $this->cartService->removeItem($item);

        return redirect()->route('cart.index')->with('status', 'Item removed from cart.');
    }
}
