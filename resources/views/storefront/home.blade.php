@extends('layouts.storefront')

@section('title', ($storeSettings['store_name'] ?? 'thrift_topia8000') . ' — Curated Preloved Thrift Store')

@section('content')
    {{-- Minimal Editorial Hero --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-10">
        <div class="max-w-xl mx-auto bg-stone-100 border border-stone-200 p-8 sm:p-12 text-center space-y-4">
            <p class="text-[11px] font-bold uppercase tracking-widest text-stone-500">Curated 1-of-1 Ukay-Ukay Drops</p>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight uppercase text-black">
                {{ $storeSettings['store_name'] ?? 'thrift_topia8000' }}
            </h1>
            <p class="text-xs sm:text-sm text-stone-600">
                {{ $storeSettings['store_tagline'] }}
            </p>
            <div class="pt-2 flex justify-center gap-3">
                <a href="{{ route('shop') }}" class="bg-black text-white px-6 py-2.5 text-xs font-bold uppercase tracking-wider hover:bg-stone-800 transition">
                    Shop All
                </a>
                @guest
                    <a href="{{ route('register') }}" class="border border-black text-black px-6 py-2.5 text-xs font-bold uppercase tracking-wider hover:bg-black hover:text-white transition">
                        Register
                    </a>
                @endguest
            </div>
        </div>
    </section>

    {{-- Clean 4-Column Product Grid --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-x-5 gap-y-8">
            @forelse ($latestArrivals as $product)
                <x-product-card :product="$product" />
            @empty
                <div class="col-span-full py-12 text-center text-sm text-stone-500">
                    New ukay-ukay drops are being prepared. Check back soon!
                </div>
            @endforelse
        </div>

        <div class="mt-10 text-center">
            <a href="{{ route('shop') }}" class="inline-block border border-black px-8 py-3 text-xs font-bold uppercase tracking-widest text-black hover:bg-black hover:text-white transition">
                View Full Catalog
            </a>
        </div>
    </section>
@endsection
