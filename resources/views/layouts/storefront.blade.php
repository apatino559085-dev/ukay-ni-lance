<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $storeSettings['store_name'] ?? 'thrift_topia8000')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/storefront.js'])
    @livewireStyles
</head>
<body
    x-data="{ mobileOpen: false, searchOpen: false, cartOpen: false }"
    class="min-h-screen flex flex-col bg-white text-black antialiased"
    style="font-family: 'Plus Jakarta Sans', sans-serif;"
>
    {{-- Top Announcement Bar --}}
    @php
        $threshold = (float) ($storeSettings['free_shipping_threshold'] ?? 3500);
    @endphp
    <div class="bg-black text-white text-[11px] uppercase tracking-widest py-2 px-4 text-center font-medium">
        Free nationwide shipping for orders over ₱{{ number_format($threshold, 0) }} &middot; 1-of-1 Curated Ukay Finds
    </div>

    {{-- Minimal Centered Header --}}
    <header class="sticky top-0 z-40 bg-white border-b border-stone-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex items-center justify-between md:justify-center relative">
                {{-- Mobile Menu Toggle --}}
                <button
                    type="button"
                    @click="mobileOpen = !mobileOpen"
                    class="md:hidden p-1.5 text-black focus:outline-none"
                    aria-label="Toggle menu"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                {{-- Centered Brand Logo --}}
                <a href="{{ route('home') }}" class="text-xl sm:text-2xl font-extrabold tracking-tight text-black">
                    {{ $storeSettings['store_name'] ?? 'thrift_topia8000' }}
                </a>

                {{-- Mobile Cart Button --}}
                <button
                    type="button"
                    @click="cartOpen = true"
                    class="md:hidden inline-flex items-center gap-1 text-xs font-semibold uppercase tracking-wider text-black"
                    aria-label="Open Cart"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                    <span>{{ $cartCount ?? 0 }}</span>
                </button>
            </div>

            {{-- Centered Desktop Navigation --}}
            <nav class="hidden md:flex items-center justify-center gap-7 mt-3 text-[11px] font-semibold uppercase tracking-widest text-stone-800">
                <a href="{{ route('shop') }}" class="hover:text-black {{ request()->routeIs('shop') ? 'underline underline-offset-4' : '' }}">Shop</a>
                <a href="{{ route('shop', ['sort' => 'newest']) }}" class="hover:text-black">New Drops</a>
                <a href="{{ route('policies') }}" class="hover:text-black {{ request()->routeIs('policies') ? 'underline underline-offset-4' : '' }}">Policies</a>
                <a href="{{ route('orders.track') }}" class="hover:text-black {{ request()->routeIs('orders.track*') ? 'underline underline-offset-4' : '' }}">Track Order</a>

                @auth
                    @if (auth()->user()->canAccessAdmin())
                        <a href="{{ url('/admin') }}" class="text-emerald-700 hover:text-emerald-900">Admin Dashboard</a>
                    @endif
                    <a href="{{ route('dashboard') }}" class="hover:text-black {{ request()->routeIs('dashboard') ? 'underline underline-offset-4' : '' }}">My Account</a>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="uppercase hover:text-black text-stone-500">Log Out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="hover:text-black {{ request()->routeIs('login') || request()->routeIs('register') ? 'underline underline-offset-4' : '' }}">Log In</a>
                @endauth

                <button
                    type="button"
                    @click="searchOpen = !searchOpen"
                    class="hover:text-black focus:outline-none"
                    aria-label="Search"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/>
                    </svg>
                </button>

                <button
                    type="button"
                    @click="cartOpen = true"
                    class="inline-flex items-center gap-1 hover:text-black focus:outline-none"
                    aria-label="Shopping Cart"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                    <span>{{ $cartCount ?? 0 }}</span>
                </button>
            </nav>

            {{-- Expandable Search Bar --}}
            <div x-show="searchOpen" x-cloak class="mt-3 max-w-md mx-auto">
                <form action="{{ route('shop') }}" method="GET" class="flex gap-2">
                    <input
                        type="search"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Search by item name or SKU..."
                        class="flex-1 border border-stone-300 px-3 py-2 text-xs focus:border-black focus:ring-black"
                    >
                    <button type="submit" class="bg-black text-white px-4 py-2 text-xs font-semibold uppercase tracking-wider">Search</button>
                </form>
            </div>

            {{-- Mobile Menu --}}
            <div x-show="mobileOpen" x-cloak class="md:hidden mt-4 pt-3 border-t border-stone-200 space-y-2 text-xs font-semibold uppercase tracking-wider">
                <form action="{{ route('shop') }}" method="GET" class="flex gap-2 pb-2">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search items or SKU..." class="flex-1 border border-stone-300 px-3 py-2 text-xs">
                    <button type="submit" class="bg-black text-white px-3 py-2 text-xs uppercase">Go</button>
                </form>
                <a href="{{ route('shop') }}" class="block py-1.5">Shop</a>
                <a href="{{ route('policies') }}" class="block py-1.5">Policies</a>
                <a href="{{ route('orders.track') }}" class="block py-1.5">Track Order</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="block py-1.5">My Account</a>
                    @if (auth()->user()->canAccessAdmin())
                        <a href="{{ url('/admin') }}" class="block py-1.5 text-emerald-700">Admin Dashboard</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="py-1.5 uppercase text-stone-500">Log Out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="block py-1.5">Log In</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Slide-Over Cart Drawer --}}
    <div x-show="cartOpen" x-cloak class="fixed inset-0 z-50 flex justify-end">
        <div @click="cartOpen = false" class="fixed inset-0 bg-black/40"></div>
        <aside class="relative z-10 w-full max-w-sm bg-white h-full flex flex-col justify-between shadow-xl">
            <div class="p-5 border-b border-stone-200 flex items-center justify-between">
                <h2 class="text-xs font-bold uppercase tracking-widest">Your Cart ({{ $cartCount ?? 0 }})</h2>
                <button type="button" @click="cartOpen = false" class="text-xs uppercase tracking-wider text-stone-500 hover:text-black">Close</button>
            </div>

            <div class="flex-1 overflow-y-auto p-5">
                @if (! isset($drawerCart) || $drawerCart->items->isEmpty())
                    <div class="h-full flex flex-col items-center justify-center text-center py-12 space-y-3">
                        <svg class="w-12 h-12 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                        <p class="text-sm font-semibold text-stone-800">No products in the cart.</p>
                        <a href="{{ route('shop') }}" @click="cartOpen = false" class="bg-black text-white px-5 py-2.5 text-xs font-semibold uppercase tracking-wider">
                            Shop Now
                        </a>
                    </div>
                @else
                    <div class="divide-y divide-stone-100">
                        @foreach ($drawerCart->items as $dItem)
                            @if ($dItem->product)
                                <div class="py-3 flex gap-3 items-center">
                                    <div class="w-16 h-16 bg-stone-100 shrink-0 overflow-hidden">
                                        @if ($dItem->product->primaryImage)
                                            <img src="{{ $dItem->product->primaryImage->url() }}" alt="{{ $dItem->product->name }}" class="w-full h-full object-cover">
                                        @endif
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-semibold truncate">{{ $dItem->product->name }}</p>
                                        <p class="text-[11px] text-stone-500">Size {{ $dItem->product->size }} &times; {{ $dItem->quantity }}</p>
                                        <p class="text-xs font-bold mt-0.5">₱{{ number_format((float) $dItem->product->price * $dItem->quantity, 2) }}</p>
                                    </div>
                                    <form action="{{ route('cart.remove', $dItem) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-[11px] text-stone-400 hover:text-black">Remove</button>
                                    </form>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            @if (isset($drawerCart) && $drawerCart->items->isNotEmpty())
                <div class="p-5 border-t border-stone-200 space-y-3">
                    <div class="flex justify-between text-sm font-bold">
                        <span>Subtotal</span>
                        <span>₱{{ number_format((float) ($drawerSubtotal ?? 0), 2) }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('cart.index') }}" class="text-center border border-black py-2.5 text-xs font-semibold uppercase tracking-wider hover:bg-stone-100">
                            View Cart
                        </a>
                        <a href="{{ route('checkout.show') }}" class="text-center bg-black text-white py-2.5 text-xs font-semibold uppercase tracking-wider hover:bg-stone-800">
                            Checkout
                        </a>
                    </div>
                </div>
            @endif
        </aside>
    </div>

    {{-- Flash Messages --}}
    @if (session('status') || session('error'))
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4">
            @if (session('status'))
                <div class="border border-emerald-300 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-900">
                    {{ session('status') }}
                </div>
            @endif
            @if (session('error'))
                <div class="border border-rose-300 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-900">
                    {{ session('error') }}
                </div>
            @endif
        </div>
    @endif

    {{-- Main Content --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Simple Minimal Footer --}}
    <footer class="border-t border-stone-200 mt-16 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 grid grid-cols-1 sm:grid-cols-3 gap-8 text-xs text-stone-600">
            <div>
                <p class="font-bold tracking-widest text-black">{{ $storeSettings['store_name'] ?? 'thrift_topia8000' }}</p>
                <p class="mt-2">{{ $storeSettings['store_address'] }}</p>
                <p class="mt-1">{{ $storeSettings['contact_email'] }} &middot; {{ $storeSettings['contact_phone'] }}</p>
            </div>
            <div>
                <p class="font-bold uppercase tracking-widest text-black">Navigation</p>
                <ul class="mt-2 space-y-1.5">
                    <li><a href="{{ route('shop') }}" class="hover:text-black">Shop All</a></li>
                    <li><a href="{{ route('orders.track') }}" class="hover:text-black">Track Order</a></li>
                    <li><a href="{{ route('policies') }}" class="hover:text-black">Shipping &amp; Policies</a></li>
                </ul>
            </div>
            <div>
                <p class="font-bold uppercase tracking-widest text-black">Payments</p>
                <p class="mt-2">Cash on Delivery (COD) &middot; GCash &middot; Bank Transfer &middot; Maya</p>
                <div class="mt-3 flex gap-4">
                    <a href="{{ $storeSettings['facebook_url'] }}" target="_blank" rel="noopener noreferrer" class="hover:text-black">Facebook</a>
                    <a href="{{ $storeSettings['instagram_url'] }}" target="_blank" rel="noopener noreferrer" class="hover:text-black">Instagram</a>
                    <a href="{{ $storeSettings['tiktok_url'] }}" target="_blank" rel="noopener noreferrer" class="hover:text-black">TikTok</a>
                </div>
            </div>
        </div>
        <div class="border-t border-stone-100 py-4 text-center text-[11px] text-stone-400">
            &copy; {{ date('Y') }} {{ $storeSettings['store_name'] ?? 'thrift_topia8000' }}. All rights reserved.
        </div>
    </footer>

    @livewireScripts
</body>
</html>
