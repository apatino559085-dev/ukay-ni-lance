@extends('layouts.storefront')

@section('title', 'Shopping Cart — ' . ($storeSettings['store_name'] ?? 'thrift_topia8000'))

@section('content')
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900">Your Shopping Cart</h1>
                <p class="text-sm text-stone-500 mt-1">Items in your cart are not reserved until checkout confirmation.</p>
            </div>
            <a href="{{ route('shop') }}" class="text-sm font-semibold text-emerald-700 hover:underline">&larr; Continue Shopping</a>
        </div>

        @if (! empty($warnings))
            <div class="mb-6 space-y-2">
                @foreach ($warnings as $warning)
                    <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        {{ $warning }}
                    </div>
                @endforeach
            </div>
        @endif

        @if ($cart->items->isEmpty())
            <div class="rounded-2xl bg-white border border-stone-200 p-12 text-center space-y-4">
                <p class="text-lg font-bold text-stone-800">Your cart is empty</p>
                <p class="text-sm text-stone-500">Explore our latest curated ukay-ukay drops before someone else claims them.</p>
                <a href="{{ route('shop') }}" class="inline-flex items-center rounded-xl bg-stone-900 px-6 py-3 text-sm font-bold text-white hover:bg-emerald-700 transition">
                    Browse Catalog
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                {{-- Cart Items --}}
                <div class="lg:col-span-8 space-y-4">
                    @foreach ($cart->items as $item)
                        @php
                            $product = $item->product;
                            $maxQty = $product->maxOrderableQuantity();
                        @endphp
                        <div class="flex gap-4 rounded-2xl bg-white border border-stone-200 p-4 items-center">
                            <a href="{{ route('products.show', $product->slug) }}" class="w-20 h-20 sm:w-24 sm:h-24 shrink-0 rounded-xl overflow-hidden bg-stone-100 border border-stone-200">
                                @if ($product->primaryImage)
                                    <img src="{{ $product->primaryImage->url() }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                @endif
                            </a>

                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-xs text-stone-500">{{ $product->category?->name ?? 'Ukay' }} · Size {{ $product->size }}</p>
                                        <h2 class="font-bold text-stone-900 text-sm sm:text-base truncate">
                                            <a href="{{ route('products.show', $product->slug) }}" class="hover:text-emerald-700">{{ $product->name }}</a>
                                        </h2>
                                        <p class="text-xs font-mono text-stone-400">{{ $product->sku }}</p>
                                    </div>
                                    <p class="font-bold text-stone-900 text-sm sm:text-base shrink-0">
                                        ₱{{ number_format((float) $product->price * $item->quantity, 2) }}
                                    </p>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                    @if ($product->is_unique || $maxQty <= 1)
                                        <span class="text-xs font-medium text-stone-500 bg-stone-100 rounded-lg px-2.5 py-1">
                                            Qty: 1 (Unique 1-of-1 piece)
                                        </span>
                                    @else
                                        <form action="{{ route('cart.update', $item) }}" method="POST" class="flex items-center gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <label for="qty-{{ $item->id }}" class="text-xs text-stone-500">Qty</label>
                                            <input
                                                id="qty-{{ $item->id }}"
                                                type="number"
                                                name="quantity"
                                                min="1"
                                                max="{{ $maxQty }}"
                                                value="{{ $item->quantity }}"
                                                class="w-16 rounded-lg border-stone-300 text-sm text-center"
                                            >
                                            <button type="submit" class="rounded-lg border border-stone-300 px-2.5 py-1 text-xs font-semibold hover:bg-stone-100">Update</button>
                                        </form>
                                    @endif

                                    <form action="{{ route('cart.remove', $item) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Remove</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Order Summary --}}
                <div class="lg:col-span-4 rounded-2xl bg-white border border-stone-200 p-6 space-y-4">
                    <h2 class="text-lg font-bold text-stone-900">Order Summary</h2>

                    @php
                        $remaining = max(0, $freeShippingThreshold - $subtotal);
                    @endphp
                    <div class="rounded-xl bg-stone-50 border border-stone-200 p-3.5 text-xs">
                        @if ($remaining <= 0)
                            <p class="font-semibold text-emerald-700">You qualify for FREE nationwide shipping!</p>
                        @else
                            <p class="text-stone-700">
                                Add <strong>₱{{ number_format($remaining, 2) }}</strong> more for free nationwide shipping (threshold: ₱{{ number_format($freeShippingThreshold, 0) }}).
                            </p>
                        @endif
                    </div>

                    <dl class="space-y-2 text-sm border-t border-stone-200 pt-4">
                        <div class="flex justify-between">
                            <dt class="text-stone-600">Subtotal</dt>
                            <dd class="font-bold text-stone-900">₱{{ number_format($subtotal, 2) }}</dd>
                        </div>
                        <div class="flex justify-between text-xs text-stone-500">
                            <dt>Shipping</dt>
                            <dd>Calculated by region at checkout</dd>
                        </div>
                    </dl>

                    <a href="{{ route('checkout.show') }}" class="block w-full text-center rounded-xl bg-stone-900 px-6 py-3.5 text-sm font-bold text-white hover:bg-emerald-700 transition">
                        Proceed to Checkout
                    </a>
                </div>
            </div>
        @endif
    </div>
@endsection
