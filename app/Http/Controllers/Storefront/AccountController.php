<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Order;
use App\Services\ShippingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function dashboard(Request $request, ShippingService $shippingService): View
    {
        $user = $request->user();

        return view('dashboard', [
            'orders' => $user->orders()->with(['items', 'shipment'])->latest()->paginate(10),
            'addresses' => $user->addresses()->orderByDesc('is_default')->latest()->get(),
            'zones' => $shippingService->activeZones(),
        ]);
    }

    public function showOrder(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['items', 'payments', 'shipment', 'statusHistories']);

        return view('account.order-show', [
            'order' => $order,
        ]);
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:60'],
            'recipient_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'regex:/^(09|\+639)\d{9}$/'],
            'region' => ['required', 'string', Rule::exists('shipping_zones', 'region_code')->where('is_active', true)],
            'province' => ['required', 'string', 'max:100'],
            'city_or_municipality' => ['required', 'string', 'max:120'],
            'barangay' => ['required', 'string', 'max:120'],
            'street_address' => ['required', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'address_notes' => ['nullable', 'string', 'max:500'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $isDefault = (bool) ($validated['is_default'] ?? false) || ! $user->addresses()->exists();

        if ($isDefault) {
            $user->addresses()->update(['is_default' => false]);
        }

        $user->addresses()->create([
            ...$validated,
            'is_default' => $isDefault,
        ]);

        return redirect()->route('dashboard')->with('status', 'Shipping address saved.');
    }

    public function setDefaultAddress(Request $request, Address $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        $request->user()->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return redirect()->route('dashboard')->with('status', 'Default address updated.');
    }

    public function destroyAddress(Request $request, Address $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        $address->delete();

        return redirect()->route('dashboard')->with('status', 'Address removed.');
    }
}
