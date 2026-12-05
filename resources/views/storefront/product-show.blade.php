@extends('layouts.storefront')

@section('title', $product->name . ' — ' . ($storeSettings['store_name'] ?? 'thrift_topia8000'))

@section('content')
    @php
        $images = $product->images;
        $imageUrls = $images->map(fn ($img) => $img->url())->values()->all();
        $initialImage = $imageUrls[0] ?? null;
        $isAvailable = $product->isPurchasable();
        $hasDiscount = $product->compare_at_price && (float) $product->compare_at_price > (float) $product->price;
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{-- Breadcrumb --}}
        <nav class="text-xs sm:text-sm text-stone-500 mb-6 flex flex-wrap items-center gap-2">
            <a href="{{ route('home') }}" class="hover:text-stone-900">Home</a>
            <span>/</span>
            <a href="{{ route('shop') }}" class="hover:text-stone-900">Shop</a>
            @if ($product->category)
                <span>/</span>
                <a href="{{ route('shop', ['category' => $product->category->slug]) }}" class="hover:text-stone-900">{{ $product->category->name }}</a>
            @endif
            <span>/</span>
            <span class="text-stone-900 font-medium truncate">{{ $product->name }}</span>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12">
            {{-- Gallery --}}
            <div
                x-data="{
                    images: @js($imageUrls),
                    activeIndex: 0,
                    get activeImage() { return this.images[this.activeIndex] ?? null; },
                    prev() { this.activeIndex = (this.activeIndex - 1 + this.images.length) % this.images.length; },
                    next() { this.activeIndex = (this.activeIndex + 1) % this.images.length; }
                }"
                class="lg:col-span-6 space-y-3"
            >
                <div class="relative aspect-square rounded-2xl bg-stone-100 border border-stone-200 overflow-hidden">
                    <template x-if="activeImage">
                        <img :src="activeImage" alt="{{ $product->name }}" class="h-full w-full object-cover">
                    </template>
                    @if (! $initialImage)
                        <div class="h-full w-full flex items-center justify-center text-stone-400 text-sm">No Image Available</div>
                    @endif

                    @if ($images->count() > 1)
                        <button
                            type="button"
                            @click="prev()"
                            aria-label="Previous image"
                            class="absolute left-3 top-1/2 -translate-y-1/2 h-10 w-10 rounded-full bg-white/90 hover:bg-white text-black shadow-md border border-stone-200 flex items-center justify-center transition"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </button>
                        <button
                            type="button"
                            @click="next()"
                            aria-label="Next image"
                            class="absolute right-3 top-1/2 -translate-y-1/2 h-10 w-10 rounded-full bg-white/90 hover:bg-white text-black shadow-md border border-stone-200 flex items-center justify-center transition"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </button>
                        <div class="absolute bottom-3 right-3 rounded-full bg-black/75 px-2.5 py-1 text-[11px] font-medium text-white">
                            <span x-text="activeIndex + 1"></span> / {{ $images->count() }}
                        </div>
                    @endif

                    @if (! $isAvailable)
                        <div class="absolute top-4 left-4 rounded-full bg-stone-900/90 px-4 py-1.5 text-xs font-bold uppercase tracking-wider text-white">
                            Sold Out
                        </div>
                    @endif
                </div>

                @if ($images->count() > 1)
                    <div class="grid grid-cols-5 gap-2.5">
                        @foreach ($images as $idx => $img)
                            <button
                                type="button"
                                @click="activeIndex = {{ $idx }}"
                                :class="activeIndex === {{ $idx }} ? 'ring-2 ring-black border-black' : 'border-stone-200'"
                                class="aspect-square rounded-xl overflow-hidden border bg-stone-100 focus:outline-none"
                            >
                                <img src="{{ $img->url() }}" alt="{{ $img->alt_text ?? $product->name }}" loading="lazy" class="h-full w-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Product Info --}}
            <div class="lg:col-span-6 space-y-6">
                <div>
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <span class="rounded-full bg-stone-200 text-stone-800 px-3 py-1">{{ $product->category?->name ?? 'Ukay' }}</span>
                        <span class="rounded-full bg-emerald-100 text-emerald-800 px-3 py-1">{{ $product->condition->label() }}</span>
                        <span class="font-mono text-stone-500">SKU: {{ $product->sku }}</span>
                    </div>

                    <h1 class="mt-3 text-2xl sm:text-3xl font-extrabold text-stone-900">{{ $product->name }}</h1>

                    @if ($product->brand)
                        <p class="mt-1 text-sm text-stone-500">Brand / Tag: <span class="font-medium text-stone-800">{{ $product->brand }}</span></p>
                    @endif
                </div>

                {{-- Price & Availability --}}
                <div class="flex flex-wrap items-baseline gap-3">
                    <span class="text-3xl font-extrabold text-stone-900">{{ $product->formattedPrice() }}</span>
                    @if ($hasDiscount)
                        <span class="text-lg text-stone-400 line-through">₱{{ number_format((float) $product->compare_at_price, 2) }}</span>
                    @endif
                </div>

                <div class="rounded-2xl border p-4 {{ $isAvailable ? 'border-emerald-200 bg-emerald-50' : 'border-stone-300 bg-stone-100' }}">
                    @if ($isAvailable)
                        <p class="text-sm font-semibold text-emerald-900">
                            Available: {{ $product->availableStock() }} {{ $product->is_unique ? 'unique 1-of-1 piece' : 'in stock' }}
                        </p>
                        <p class="text-xs text-emerald-700 mt-0.5">Items in cart are not reserved until checkout confirmation.</p>
                    @elseif ($product->reserved_quantity > 0 && $product->stock_quantity > 0)
                        <p class="text-sm font-semibold text-amber-800">Currently Reserved in Active Checkout</p>
                        <p class="text-xs text-amber-700 mt-0.5">Another shopper is completing checkout. Check back shortly in case it is released.</p>
                    @else
                        <p class="text-sm font-semibold text-stone-800">Sold Out</p>
                        <p class="text-xs text-stone-600 mt-0.5">This one-of-a-kind ukay piece has already been sold.</p>
                    @endif
                </div>

                {{-- Size & Measurements --}}
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div class="rounded-xl bg-white border border-stone-200 p-3.5">
                        <p class="text-xs text-stone-500 uppercase font-semibold">Size</p>
                        <p class="mt-1 font-bold text-stone-900">{{ $product->size }}</p>
                    </div>
                    <div class="rounded-xl bg-white border border-stone-200 p-3.5">
                        <p class="text-xs text-stone-500 uppercase font-semibold">Stock Rule</p>
                        <p class="mt-1 font-bold text-stone-900">{{ $product->is_unique ? 'One-of-One Piece' : 'Multi-Qty Available' }}</p>
                    </div>
                </div>

                @if (! empty($product->measurements))
                    <div class="rounded-2xl bg-white border border-stone-200 p-4">
                        <h2 class="text-sm font-bold text-stone-900 mb-2">Flat-Lay Measurements</h2>
                        <dl class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-sm">
                            @foreach ($product->measurements as $key => $val)
                                <div class="rounded-lg bg-stone-50 px-3 py-2">
                                    <dt class="text-xs text-stone-500 capitalize">{{ str_replace('_', ' ', (string) $key) }}</dt>
                                    <dd class="font-semibold text-stone-900">{{ $val }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endif

                {{-- Description & Flaws --}}
                <div class="space-y-2 text-sm text-stone-700 leading-relaxed">
                    <h2 class="font-bold text-stone-900">Description</h2>
                    <p>{{ $product->description ?: 'Carefully selected secondhand ukay-ukay piece.' }}</p>
                    @if ($product->flaws_notes)
                        <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900">
                            <strong>Condition Note:</strong> {{ $product->flaws_notes }}
                        </div>
                    @endif
                </div>

                {{-- Add to Cart & Buy Now --}}
                <div class="pt-2">
                    @if ($isAvailable)
                        <form action="{{ route('cart.add', $product) }}" method="POST" class="flex flex-col sm:flex-row gap-3">
                            @csrf
                            @if (! $product->is_unique && $product->maxOrderableQuantity() > 1)
                                <input type="number" name="quantity" value="1" min="1" max="{{ $product->maxOrderableQuantity() }}" class="w-24 rounded-xl border-stone-300 text-center text-sm font-semibold">
                            @else
                                <input type="hidden" name="quantity" value="1">
                            @endif
                            <button type="submit" class="flex-1 rounded-xl bg-stone-900 px-6 py-3.5 text-sm font-bold text-white hover:bg-emerald-700 transition">
                                Add to Cart — {{ $product->formattedPrice() }}
                            </button>
                            <button type="submit" name="buy_now" value="1" class="rounded-xl border-2 border-stone-900 px-6 py-3.5 text-sm font-bold text-stone-900 hover:bg-stone-900 hover:text-white transition">
                                Buy Now
                            </button>
                        </form>
                    @else
                        <button type="button" disabled class="w-full rounded-xl bg-stone-200 px-6 py-3.5 text-sm font-bold text-stone-500 cursor-not-allowed">
                            Unavailable for Purchase
                        </button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Related Products --}}
        @if ($relatedProducts->isNotEmpty())
            <section class="mt-16 pt-10 border-t border-stone-200">
                <h2 class="text-xl font-bold text-stone-900 mb-6">More in {{ $product->category?->name ?? 'Store' }}</h2>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6">
                    @foreach ($relatedProducts as $related)
                        <x-product-card :product="$related" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
