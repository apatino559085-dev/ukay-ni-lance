@extends('layouts.storefront')

@section('title', 'Checkout — ' . ($storeSettings['store_name'] ?? 'thrift_topia8000'))

@section('content')
    @php
        $zoneMap = $zones->mapWithKeys(fn ($z) => [
            $z->region_code => [
                'name' => $z->name,
                'rate' => (float) $z->base_rate,
                'cod' => (bool) $z->cod_supported,
                'eta' => $z->estimated_days ?? '3–7 business days',
            ],
        ]);
        $initialRegion = old('region', $defaultAddress?->region ?? $zones->first()?->region_code ?? 'NCR');
    @endphp

    <div
        x-data="{
            region: @js($initialRegion),
            subtotal: {{ (float) $subtotal }},
            threshold: {{ (float) $freeShippingThreshold }},
            zones: @js($zoneMap),
            submitting: false,
            get zoneInfo() {
                return this.zones[this.region] || { name: this.region, rate: 120, cod: true, eta: '3–7 business days' };
            },
            get shippingFee() {
                return (this.threshold > 0 && this.subtotal >= this.threshold) ? 0 : this.zoneInfo.rate;
            },
            get grandTotal() {
                return this.subtotal + this.shippingFee;
            },
            formatPhp(val) {
                return '₱' + Number(val).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
        }"
        class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12"
    >
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900">Checkout</h1>
                <p class="text-sm text-stone-500 mt-1">Fast guest or member checkout across the Philippines.</p>
            </div>
            <a href="{{ route('cart.index') }}" class="text-sm font-semibold text-emerald-700 hover:underline">&larr; Back to Cart</a>
        </div>

        <form action="{{ route('checkout.store') }}" method="POST" @submit="submitting = true" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

            <div class="lg:col-span-7 space-y-6">
                {{-- Contact Details --}}
                <section class="rounded-2xl bg-white border border-stone-200 p-6 space-y-4">
                    <h2 class="text-lg font-bold text-stone-900">1. Contact Information</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="customer_name" class="block text-sm font-medium text-stone-700">Full Name *</label>
                            <input id="customer_name" type="text" name="customer_name" required value="{{ old('customer_name', auth()->user()?->name ?? $defaultAddress?->recipient_name) }}" class="mt-1 w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                            @error('customer_name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="customer_phone" class="block text-sm font-medium text-stone-700">Philippine Mobile Number *</label>
                            <input id="customer_phone" type="tel" name="customer_phone" required placeholder="09171234567" value="{{ old('customer_phone', auth()->user()?->phone ?? $defaultAddress?->phone) }}" class="mt-1 w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                            @error('customer_phone')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="customer_email" class="block text-sm font-medium text-stone-700">Email (for receipt &amp; online pay)</label>
                            <input id="customer_email" type="email" name="customer_email" value="{{ old('customer_email', auth()->user()?->email) }}" class="mt-1 w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                            @error('customer_email')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                {{-- Shipping Address --}}
                <section class="rounded-2xl bg-white border border-stone-200 p-6 space-y-4">
                    <h2 class="text-lg font-bold text-stone-900">2. Philippine Shipping Address</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="region" class="block text-sm font-medium text-stone-700">Delivery Zone / Region *</label>
                            <select id="region" name="region" x-model="region" required class="mt-1 w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                                @foreach ($zones as $zone)
                                    <option value="{{ $zone->region_code }}">{{ $zone->name }} (₱{{ number_format((float) $zone->base_rate, 0) }})</option>
                                @endforeach
                            </select>
                            @error('region')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="province" class="block text-sm font-medium text-stone-700">Province *</label>
                            <input id="province" type="text" name="province" required value="{{ old('province', $defaultAddress?->province) }}" placeholder="e.g. Metro Manila, Cebu, Davao del Sur" class="mt-1 w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                            @error('province')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="city_or_municipality" class="block text-sm font-medium text-stone-700">City / Municipality *</label>
                            <input id="city_or_municipality" type="text" name="city_or_municipality" required value="{{ old('city_or_municipality', $defaultAddress?->city_or_municipality) }}" class="mt-1 w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                            @error('city_or_municipality')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="barangay" class="block text-sm font-medium text-stone-700">Barangay *</label>
                            <input id="barangay" type="text" name="barangay" required value="{{ old('barangay', $defaultAddress?->barangay) }}" class="mt-1 w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                            @error('barangay')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="street_address" class="block text-sm font-medium text-stone-700">House/Unit #, Building, Street *</label>
                            <input id="street_address" type="text" name="street_address" required value="{{ old('street_address', $defaultAddress?->street_address) }}" class="mt-1 w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                            @error('street_address')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="postal_code" class="block text-sm font-medium text-stone-700">Postal Code</label>
                            <input id="postal_code" type="text" name="postal_code" value="{{ old('postal_code', $defaultAddress?->postal_code) }}" class="mt-1 w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                        </div>
                        <div>
                            <label for="notes" class="block text-sm font-medium text-stone-700">Delivery Landmark / Notes</label>
                            <input id="notes" type="text" name="notes" value="{{ old('notes') }}" placeholder="e.g. Call upon arrival" class="mt-1 w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                        </div>
                    </div>

                    @auth
                        <label class="inline-flex items-center gap-2 text-sm text-stone-700 pt-1">
                            <input type="checkbox" name="save_address" value="1" class="rounded border-stone-300 text-emerald-600 focus:ring-emerald-600">
                            <span>Save this address to my account</span>
                        </label>
                    @endauth
                </section>

                {{-- Payment Method --}}
                @php
                    $mayaConfigured = filled(config('ukay.payments.maya.public_key'));
                @endphp
                <section x-data="{ paymentMethod: @js(old('payment_method', 'cod')) }" class="rounded-2xl bg-white border border-stone-200 p-6 space-y-4">
                    <h2 class="text-lg font-bold text-stone-900">3. Mode of Payment</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-start gap-3 rounded-xl border border-stone-300 p-4 cursor-pointer hover:border-emerald-600" :class="paymentMethod === 'cod' ? 'border-emerald-600 bg-emerald-50/40' : ''">
                            <input type="radio" name="payment_method" value="cod" x-model="paymentMethod" class="mt-1 text-emerald-600 focus:ring-emerald-600">
                            <div>
                                <p class="font-bold text-sm text-stone-900">Cash on Delivery (Cash)</p>
                                <p class="text-xs text-stone-500 mt-0.5">Pay cash directly to the courier upon delivery.</p>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 rounded-xl border border-stone-300 p-4 cursor-pointer hover:border-emerald-600" :class="paymentMethod === 'gcash' ? 'border-emerald-600 bg-emerald-50/40' : ''">
                            <input type="radio" name="payment_method" value="gcash" x-model="paymentMethod" class="mt-1 text-emerald-600 focus:ring-emerald-600">
                            <div>
                                <p class="font-bold text-sm text-stone-900">GCash</p>
                                <p class="text-xs text-stone-500 mt-0.5">Send via GCash and enter your reference number for verification.</p>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 rounded-xl border border-stone-300 p-4 cursor-pointer hover:border-emerald-600" :class="paymentMethod === 'bank_transfer' ? 'border-emerald-600 bg-emerald-50/40' : ''">
                            <input type="radio" name="payment_method" value="bank_transfer" x-model="paymentMethod" class="mt-1 text-emerald-600 focus:ring-emerald-600">
                            <div>
                                <p class="font-bold text-sm text-stone-900">Bank Transfer</p>
                                <p class="text-xs text-stone-500 mt-0.5">InstaPay / PESONet transfer verified by our store admin.</p>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 rounded-xl border border-stone-300 p-4 {{ $mayaConfigured ? 'cursor-pointer hover:border-emerald-600' : 'opacity-50 cursor-not-allowed bg-stone-50' }}" :class="paymentMethod === 'maya' ? 'border-emerald-600 bg-emerald-50/40' : ''">
                            <input type="radio" name="payment_method" value="maya" x-model="paymentMethod" @disabled(! $mayaConfigured) class="mt-1 text-emerald-600 focus:ring-emerald-600 disabled:opacity-50">
                            <div>
                                <p class="font-bold text-sm text-stone-900">Maya Online Checkout</p>
                                <p class="text-xs text-stone-500 mt-0.5">
                                    {{ $mayaConfigured ? 'Cards, Maya Wallet, QR Ph (verified on server).' : 'Currently unavailable — please choose Cash on Delivery, GCash, or Bank Transfer.' }}
                                </p>
                            </div>
                        </label>
                    </div>

                    <div x-show="paymentMethod === 'gcash' || paymentMethod === 'bank_transfer'" x-cloak class="rounded-xl bg-stone-50 border border-stone-200 p-4 space-y-2">
                        <label for="payment_reference" class="block text-xs font-semibold text-stone-700">
                            Payment Reference Number (optional now; can also be verified by admin)
                        </label>
                        <input
                            id="payment_reference"
                            type="text"
                            name="payment_reference"
                            value="{{ old('payment_reference') }}"
                            placeholder="e.g. GCash Ref # 9012345678"
                            class="w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                        >
                        @error('payment_reference')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    @error('payment_method')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                </section>
            </div>

            {{-- Summary Sidebar --}}
            <aside class="lg:col-span-5 rounded-2xl bg-white border border-stone-200 p-6 space-y-5 sticky top-24">
                <h2 class="text-lg font-bold text-stone-900">Order Summary</h2>

                <div class="divide-y divide-stone-100 max-h-72 overflow-y-auto pr-1">
                    @foreach ($cart->items as $item)
                        <div class="py-3 flex items-center justify-between gap-3 text-sm">
                            <div class="min-w-0">
                                <p class="font-semibold text-stone-900 truncate">{{ $item->product->name }}</p>
                                <p class="text-xs text-stone-500">{{ $item->product->sku }} · Size {{ $item->product->size }} · Qty {{ $item->quantity }}</p>
                            </div>
                            <span class="font-semibold text-stone-900 shrink-0">
                                ₱{{ number_format((float) $item->product->price * $item->quantity, 2) }}
                            </span>
                        </div>
                    @endforeach
                </div>

                <dl class="space-y-2 text-sm border-t border-stone-200 pt-4">
                    <div class="flex justify-between">
                        <dt class="text-stone-600">Merchandise Subtotal</dt>
                        <dd class="font-semibold text-stone-900">₱{{ number_format($subtotal, 2) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-stone-600">
                            Shipping (<span x-text="zoneInfo.name"></span>)
                        </dt>
                        <dd class="font-semibold" :class="shippingFee === 0 ? 'text-emerald-700' : 'text-stone-900'" x-text="shippingFee === 0 ? 'FREE' : formatPhp(shippingFee)"></dd>
                    </div>
                    <div class="flex justify-between text-xs text-stone-500">
                        <dt>Estimated Transit</dt>
                        <dd x-text="zoneInfo.eta"></dd>
                    </div>
                    <div class="flex justify-between text-base font-extrabold text-stone-900 border-t border-stone-200 pt-3">
                        <dt>Total Due</dt>
                        <dd x-text="formatPhp(grandTotal)"></dd>
                    </div>
                </dl>

                <button
                    type="submit"
                    :disabled="submitting"
                    class="w-full rounded-xl bg-stone-900 px-6 py-3.5 text-sm font-bold text-white hover:bg-emerald-700 disabled:opacity-60 transition"
                >
                    <span x-show="!submitting">Place Order Now</span>
                    <span x-show="submitting" x-cloak>Processing Order...</span>
                </button>
                <p class="text-[11px] text-stone-500 text-center">
                    All totals and item availability are verified securely on the server at submission.
                </p>
            </aside>
        </form>
    </div>
@endsection
