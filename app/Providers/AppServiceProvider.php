<?php

namespace App\Providers;

use App\Contracts\PaymentGatewayInterface;
use App\Http\Responses\FilamentLogoutResponse;
use App\Services\CartService;
use App\Services\Payment\MayaCheckoutGateway;
use App\Services\ProductService;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as FilamentLogoutResponseContract;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, MayaCheckoutGateway::class);
        $this->app->bind(FilamentLogoutResponseContract::class, FilamentLogoutResponse::class);
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('checkout', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('webhooks', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        RateLimiter::for('tracking', function (Request $request) {
            return Limit::perMinute(15)->by($request->ip());
        });

        View::composer('layouts.storefront', function ($view): void {
            $productService = app(ProductService::class);
            $cartService = app(CartService::class);
            $cart = $cartService->findExistingCart();

            if ($cart) {
                $cart->loadMissing('items.product.primaryImage');
            }

            $view->with('storeSettings', $productService->storeSettings());
            $view->with('navCategories', $productService->activeCategoriesWithCounts());
            $view->with('cartCount', $cart ? (int) $cart->items->sum('quantity') : 0);
            $view->with('drawerCart', $cart);
            $view->with('drawerSubtotal', $cart ? $cartService->subtotal($cart) : 0.0);
        });
    }
}
