@extends('layouts.storefront')

@section('title', 'Track Your Order — ' . ($storeSettings['store_name'] ?? 'thrift_topia8000'))

@section('content')
    <div class="max-w-lg mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="rounded-2xl bg-white border border-stone-200 p-6 sm:p-8 space-y-6">
            <div>
                <h1 class="text-2xl font-extrabold text-stone-900">Track Your Order</h1>
                <p class="mt-1 text-sm text-stone-600">
                    Enter both your Order Number and the Mobile Number used at checkout to view live order &amp; delivery updates.
                </p>
            </div>

            <form action="{{ route('orders.track.lookup') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="order_number" class="block text-sm font-medium text-stone-700">Order Number *</label>
                    <input
                        id="order_number"
                        type="text"
                        name="order_number"
                        required
                        value="{{ old('order_number') }}"
                        placeholder="e.g. UKY-20261205-AB12CD"
                        class="mt-1 w-full rounded-xl border-stone-300 text-sm uppercase focus:border-emerald-600 focus:ring-emerald-600"
                    >
                    @error('order_number')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="customer_phone" class="block text-sm font-medium text-stone-700">Mobile Number *</label>
                    <input
                        id="customer_phone"
                        type="tel"
                        name="customer_phone"
                        required
                        value="{{ old('customer_phone') }}"
                        placeholder="e.g. 09171234567"
                        class="mt-1 w-full rounded-xl border-stone-300 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                    >
                    @error('customer_phone')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <button type="submit" class="w-full rounded-xl bg-stone-900 px-6 py-3 text-sm font-bold text-white hover:bg-emerald-700 transition">
                    Check Order Status
                </button>
            </form>
        </div>
    </div>
@endsection
