<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ShippingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly ShippingService $shippingService,
        private readonly CheckoutService $checkoutService,
        private readonly PaymentService $paymentService,
        private readonly OrderService $orderService,
        private readonly NotificationService $notificationService,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $cart = $this->cartService->getOrCreateCart();
        $warnings = $this->cartService->syncAndCleanCart($cart);
        $cart->load('items.product.primaryImage');

        if ($cart->items->isEmpty()) {
            $redirect = redirect()->route('cart.index');

            return $warnings !== []
                ? $redirect->with('error', $warnings[0])
                : $redirect->with('status', 'Add at least one item to your cart before checking out.');
        }

        $subtotal = $this->cartService->subtotal($cart);
        $zones = $this->shippingService->activeZones();
        $defaultAddress = $request->user()?->addresses()->orderByDesc('is_default')->first();
        $defaultRegion = old('region', $defaultAddress?->region ?? $zones->first()?->region_code ?? 'NCR');
        $shippingPreview = $this->shippingService->calculateShipping($defaultRegion, $subtotal);

        return view('storefront.checkout', [
            'cart' => $cart,
            'warnings' => $warnings,
            'subtotal' => $subtotal,
            'zones' => $zones,
            'freeShippingThreshold' => $this->shippingService->freeShippingThreshold(),
            'shippingPreview' => $shippingPreview,
            'defaultAddress' => $defaultAddress,
            'idempotencyKey' => old('idempotency_key', (string) Str::uuid()),
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $cart = $this->cartService->getOrCreateCart();
        $warnings = $this->cartService->syncAndCleanCart($cart);

        if ($warnings !== []) {
            return redirect()->route('cart.index')->with('error', $warnings[0]);
        }

        try {
            $order = $this->checkoutService->placeOrder(
                cart: $cart,
                customerData: $request->validated(),
                user: $request->user(),
                sessionId: $request->session()->getId(),
            );
        } catch (RuntimeException $e) {
            return redirect()->route('checkout.show')->withInput()->with('error', $e->getMessage());
        }

        if ($order->payment_method === 'maya') {
            try {
                $redirectUrl = $this->paymentService->initiateHostedCheckout($order);

                return redirect()->away($redirectUrl);
            } catch (RuntimeException $e) {
                $this->orderService->transitionStatus(
                    $order,
                    OrderStatus::Cancelled,
                    'Online payment initiation failed; reservation released.',
                    $request->user(),
                );

                return redirect()->route('checkout.confirmation', [
                    'order' => $order->order_number,
                    'token' => $order->tracking_token,
                ])->with('error', $e->getMessage());
            }
        }

        $this->notificationService->notifyOrderEvent($order, 'order_received');

        return redirect()->route('checkout.confirmation', [
            'order' => $order->order_number,
            'token' => $order->tracking_token,
        ]);
    }

    public function confirmation(Request $request, Order $order): View
    {
        $token = (string) $request->query('token', '');
        $validToken = $token !== '' && hash_equals($order->tracking_token, $token);
        $authorizedUser = $request->user() && Gate::forUser($request->user())->allows('view', $order);

        if (! $validToken && ! $authorizedUser) {
            abort(403, 'You are not authorized to view this order confirmation.');
        }

        $order->load(['items', 'latestPayment', 'shipment', 'statusHistories']);

        return view('storefront.order-confirmation', [
            'order' => $order,
        ]);
    }
}
