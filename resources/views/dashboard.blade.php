@extends('layouts.storefront')

@section('title', 'Shop & My Account — ' . ($storeSettings['store_name'] ?? 'thrift_topia8000'))

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-10">
        {{-- Simple Customer Welcome Bar --}}
        <div class="border border-stone-200 bg-stone-50 p-5 sm:p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-widest text-stone-500">Customer Account</p>
                <h1 class="text-xl font-bold text-black mt-0.5">Welcome, {{ auth()->user()->name }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-xs font-semibold uppercase tracking-wider">
                <a href="{{ route('shop') }}" class="bg-black text-white px-5 py-2.5 hover:bg-stone-800 transition">
                    Browse All Products
                </a>
                <a href="{{ route('cart.index') }}" class="border border-black text-black px-5 py-2.5 hover:bg-black hover:text-white transition">
                    My Cart ({{ $cartCount ?? 0 }})
                </a>
                <a href="{{ route('profile.edit') }}" class="text-stone-600 hover:text-black px-2 py-2">
                    Profile
                </a>
            </div>
        </div>

        {{-- Products & Add to Cart --}}
        <section>
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-sm font-bold uppercase tracking-widest text-black">Available Products</h2>
                <a href="{{ route('shop') }}" class="text-xs font-semibold uppercase tracking-wider underline">Filter &amp; Search &rarr;</a>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-x-5 gap-y-8">
                @foreach (\App\Models\Product::query()->with(['category', 'primaryImage'])->available()->latest('id')->limit(12)->get() as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </section>

        {{-- Customer Orders (only if they have placed orders) --}}
        @if ($orders->isNotEmpty())
            <section class="border-t border-stone-200 pt-8">
                <h2 class="text-sm font-bold uppercase tracking-widest text-black mb-4">My Orders</h2>
                <div class="overflow-x-auto border border-stone-200">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-stone-50 border-b border-stone-200 uppercase tracking-wider text-stone-600">
                            <tr>
                                <th class="py-3 px-4">Order #</th>
                                <th class="py-3 px-4">Date</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4">Payment</th>
                                <th class="py-3 px-4">Total</th>
                                <th class="py-3 px-4">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($orders as $order)
                                <tr>
                                    <td class="py-3 px-4 font-mono font-bold">{{ $order->order_number }}</td>
                                    <td class="py-3 px-4 text-stone-600">{{ $order->created_at->format('M d, Y') }}</td>
                                    <td class="py-3 px-4">{{ $order->order_status->label() }}</td>
                                    <td class="py-3 px-4">{{ $order->paymentMethodLabel() }}</td>
                                    <td class="py-3 px-4 font-bold">₱{{ number_format((float) $order->grand_total, 2) }}</td>
                                    <td class="py-3 px-4">
                                        <a href="{{ route('account.orders.show', $order) }}" class="underline font-semibold">View</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
