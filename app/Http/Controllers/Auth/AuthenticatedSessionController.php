<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, CartService $cartService): RedirectResponse
    {
        $guestCartToken = $request->session()->pull('cart_token');

        $request->authenticate();

        $request->session()->regenerate();

        if ($request->user() && is_string($guestCartToken) && $guestCartToken !== '') {
            $cartService->mergeGuestCartIntoUser($guestCartToken, $request->user());
        }

        $defaultRedirect = $request->user()?->canAccessAdmin()
            ? '/admin'
            : route('dashboard', absolute: false);

        return redirect()->intended($defaultRedirect);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
