@extends('layouts.storefront')

@section('title', 'Shipping & Store Policies — ' . ($storeSettings['store_name'] ?? 'thrift_topia8000'))

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <div>
            <h1 class="text-3xl font-extrabold text-stone-900">Shipping, Condition &amp; Store Policies</h1>
            <p class="mt-2 text-sm text-stone-600">Everything you need to know about shopping preloved pieces with {{ $storeSettings['store_name'] }}.</p>
        </div>

        {{-- Nationwide Shipping Rates --}}
        <section class="rounded-2xl bg-white border border-stone-200 p-6 space-y-4">
            <h2 class="text-lg font-bold text-stone-900">Nationwide Philippine Shipping Rates</h2>
            <p class="text-sm text-stone-600">
                Orders over <strong class="text-emerald-700">₱{{ number_format((float) $storeSettings['free_shipping_threshold'], 2) }}</strong> qualify for free standard shipping nationwide.
            </p>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-stone-200 text-stone-500">
                            <th class="py-2 pr-4">Delivery Zone</th>
                            <th class="py-2 pr-4">Rate</th>
                            <th class="py-2 pr-4">Estimated Transit</th>
                            <th class="py-2">COD Available</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($shippingZones as $zone)
                            <tr class="border-b border-stone-100 last:border-b-0">
                                <td class="py-2.5 pr-4 font-semibold text-stone-900">{{ $zone->name }}</td>
                                <td class="py-2.5 pr-4">₱{{ number_format((float) $zone->base_rate, 2) }}</td>
                                <td class="py-2.5 pr-4 text-stone-600">{{ $zone->estimated_days ?? 'Standard' }}</td>
                                <td class="py-2.5">{{ $zone->cod_supported ? 'Yes' : 'Online Payment Only' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Condition & Returns --}}
        <section class="rounded-2xl bg-white border border-stone-200 p-6 space-y-3 text-sm text-stone-700 leading-relaxed">
            <h2 class="text-lg font-bold text-stone-900">Condition Grading &amp; Return Policy</h2>
            <p>{{ $storeSettings['store_policy_summary'] }}</p>
            <ul class="list-disc pl-5 space-y-1">
                <li><strong>Excellent:</strong> Minimal to no visible signs of prior wear.</li>
                <li><strong>Good:</strong> Gently worn with light wash wear; no major flaws.</li>
                <li><strong>Fair:</strong> Visible vintage fade or minor flaw explicitly disclosed in product notes.</li>
            </ul>
        </section>

        {{-- Contact & Privacy --}}
        <section class="rounded-2xl bg-white border border-stone-200 p-6 space-y-2 text-sm text-stone-700">
            <h2 class="text-lg font-bold text-stone-900">Contact &amp; Privacy (RA 10173)</h2>
            <p>Email: <strong>{{ $storeSettings['contact_email'] }}</strong></p>
            <p>Phone: <strong>{{ $storeSettings['contact_phone'] }}</strong></p>
            <p>Location: {{ $storeSettings['store_address'] }}</p>
            <p class="pt-2 text-xs text-stone-500">
                Customer contact details and delivery addresses are collected solely for order fulfillment, courier dispatch, and customer support in accordance with the Philippine Data Privacy Act of 2012.
            </p>
        </section>
    </div>
@endsection
