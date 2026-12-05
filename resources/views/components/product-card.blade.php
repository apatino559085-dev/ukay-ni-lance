@props(['product'])

@php
    $isAvailable = $product->isPurchasable();
    $hasDiscount = $product->compare_at_price && (float) $product->compare_at_price > (float) $product->price;
    $imageUrl = $product->primaryImage?->url();
@endphp

<article class="group flex flex-col">
    <a href="{{ route('products.show', $product->slug) }}" class="relative aspect-square bg-stone-50 overflow-hidden block">
        @if ($imageUrl)
            <img
                src="{{ $imageUrl }}"
                alt="{{ $product->primaryImage?->alt_text ?? $product->name }}"
                loading="lazy"
                class="h-full w-full object-cover object-center group-hover:scale-105 transition duration-300 {{ $isAvailable ? '' : 'opacity-50 grayscale' }}"
            >
        @else
            <div class="h-full w-full flex items-center justify-center text-stone-400 text-xs">No Photo</div>
        @endif

        @if (! $isAvailable)
            <span class="absolute top-2 left-2 bg-black text-white px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider">
                Sold Out
            </span>
        @endif
    </a>

    <div class="pt-3 flex-1 flex flex-col justify-between gap-2">
        <div>
            <h3 class="text-xs font-semibold uppercase tracking-wide text-black line-clamp-1">
                <a href="{{ route('products.show', $product->slug) }}" class="hover:underline">
                    {{ $product->name }}
                </a>
            </h3>

            @if ($hasDiscount && $isAvailable)
                <span class="inline-block mt-1 bg-black text-white px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider">
                    Sale!
                </span>
            @endif

            <div class="mt-1 flex items-baseline gap-2 text-xs">
                @if ($hasDiscount)
                    <span class="text-stone-400 line-through">₱{{ number_format((float) $product->compare_at_price, 2) }}</span>
                @endif
                <span class="font-bold text-black">{{ $product->formattedPrice() }}</span>
                <span class="text-stone-400 text-[11px]">&middot; {{ $product->size }}</span>
            </div>
        </div>

        @if ($isAvailable)
            <form action="{{ route('cart.add', $product) }}" method="POST">
                @csrf
                <input type="hidden" name="quantity" value="1">
                <button
                    type="submit"
                    class="w-full border border-black py-2 text-[11px] font-semibold uppercase tracking-wider text-black hover:bg-black hover:text-white transition"
                >
                    Add to Cart
                </button>
            </form>
        @else
            <button
                type="button"
                disabled
                class="w-full border border-stone-200 py-2 text-[11px] font-semibold uppercase tracking-wider text-stone-400 cursor-not-allowed"
            >
                Sold Out
            </button>
        @endif
    </div>
</article>
