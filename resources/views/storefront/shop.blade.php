@extends('layouts.storefront')

@section('title', 'Shop Catalog — ' . ($storeSettings['store_name'] ?? 'thrift_topia8000'))

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900">Shop Ukay-Ukay Catalog</h1>
            <p class="mt-1 text-sm text-stone-600">Search by name, brand, or SKU. Filter by category, size, condition, price, and availability.</p>
        </div>

        <livewire:storefront.product-catalog />
    </div>
@endsection
