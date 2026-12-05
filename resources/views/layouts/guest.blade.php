<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'thrift_topia8000') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-stone-50 text-stone-900 antialiased" style="font-family: 'Plus Jakarta Sans', sans-serif;">
    <header class="border-b border-stone-200 bg-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-bold tracking-tight text-lg text-stone-900">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-700 text-white text-sm font-extrabold">U</span>
                <span>{{ config('app.name', 'thrift_topia8000') }}</span>
            </a>

            <a href="{{ route('shop') }}" class="text-sm font-semibold text-stone-600 hover:text-emerald-700 transition">
                &larr; Back to Shop
            </a>
        </div>
    </header>

    <main class="flex-1 flex flex-col justify-center items-center px-4 py-10 sm:py-14">
        <div class="w-full max-w-md bg-white rounded-2xl border border-stone-200 shadow-sm p-6 sm:p-8">
            {{ $slot }}
        </div>

        <p class="mt-6 text-xs text-stone-500 text-center">
            Curated 1-of-1 Preloved Finds &middot; Nationwide Philippine Shipping
        </p>
    </main>
</body>
</html>
