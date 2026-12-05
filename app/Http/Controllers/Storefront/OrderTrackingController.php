<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    public function index(): View
    {
        return view('storefront.track-order');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:40'],
            'customer_phone' => ['required', 'string', 'max:30'],
        ]);

        $order = Order::query()
            ->where('order_number', strtoupper(trim($validated['order_number'])))
            ->first();

        if (! $order || ! $this->phonesMatch($order->customer_phone, $validated['customer_phone'])) {
            return back()
                ->withInput()
                ->with('error', 'No matching order was found. Please verify both your Order Number and Mobile Number.');
        }

        return redirect()->route('orders.track.token', ['token' => $order->tracking_token]);
    }

    public function show(Request $request, string $token): View
    {
        $order = Order::query()
            ->with(['items', 'shipment', 'latestPayment', 'statusHistories'])
            ->where('tracking_token', $token)
            ->firstOrFail();

        $isOwnerOrAdmin = $request->user() && Gate::forUser($request->user())->allows('view', $order);

        return view('storefront.track-show', [
            'order' => $order,
            'isOwnerOrAdmin' => $isOwnerOrAdmin,
            'maskedPhone' => $this->maskPhone($order->customer_phone),
        ]);
    }

    private function phonesMatch(string $stored, string $input): bool
    {
        $normalize = static function (string $phone): string {
            $digits = preg_replace('/\D+/', '', $phone) ?? '';
            if (str_starts_with($digits, '63') && strlen($digits) >= 12) {
                return '0'.substr($digits, 2);
            }

            return $digits;
        };

        $a = $normalize($stored);
        $b = $normalize($input);

        return $a !== '' && hash_equals($a, $b);
    }

    private function maskPhone(string $phone): string
    {
        $clean = preg_replace('/\s+/', '', $phone) ?? $phone;
        if (strlen($clean) <= 6) {
            return str_repeat('*', strlen($clean));
        }

        return substr($clean, 0, 4).str_repeat('*', max(3, strlen($clean) - 7)).substr($clean, -3);
    }
}
