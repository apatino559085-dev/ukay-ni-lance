@extends('layouts.storefront')

@section('title', 'Tracking ' . $order->order_number . ' — ' . ($storeSettings['store_name'] ?? 'thrift_topia8000'))

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Order Tracking</p>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900 font-mono">{{ $order->order_number }}</h1>
                <p class="text-xs text-stone-500 mt-1">Placed on {{ $order->created_at->format('M d, Y h:i A') }}</p>
            </div>
            <span class="rounded-full bg-stone-900 px-4 py-1.5 text-xs font-bold uppercase text-white">
                {{ $order->order_status->label() }}
            </span>
        </div>

        {{-- Summary Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <section class="rounded-2xl bg-white border border-stone-200 p-5 space-y-2 text-sm">
                <h2 class="font-bold text-stone-900">Shipping &amp; Courier</h2>
                @if ($order->shipment)
                    <p><span class="text-stone-500">Shipment Status:</span> <strong>{{ $order->shipment->shipment_status->label() }}</strong></p>
                    <p><span class="text-stone-500">Courier:</span> {{ $order->shipment->courier_name ?? 'Pending assignment' }}</p>
                    <p><span class="text-stone-500">Tracking #:</span> <span class="font-mono">{{ $order->shipment->tracking_number ?? 'Not yet dispatched' }}</span></p>
                    @if ($order->shipment->shipped_at)
                        <p><span class="text-stone-500">Shipped At:</span> {{ $order->shipment->shipped_at->format('M d, Y h:i A') }}</p>
                    @endif
                    @if ($order->shipment->delivered_at)
                        <p><span class="text-stone-500">Delivered At:</span> {{ $order->shipment->delivered_at->format('M d, Y h:i A') }}</p>
                    @endif
                @endif
            </section>

            <section class="rounded-2xl bg-white border border-stone-200 p-5 space-y-2 text-sm">
                <h2 class="font-bold text-stone-900">Payment &amp; Destination</h2>
                <p><span class="text-stone-500">Mode of Payment:</span> {{ $order->paymentMethodLabel() }}</p>
                <p><span class="text-stone-500">Payment Status:</span> <strong>{{ $order->payment_status->label() }}</strong></p>
                <p><span class="text-stone-500">Contact:</span> {{ $isOwnerOrAdmin ? $order->customer_phone : $maskedPhone }}</p>
                <p>
                    <span class="text-stone-500">Destination:</span>
                    @if ($isOwnerOrAdmin)
                        {{ $order->formattedShippingAddress() }}
                    @else
                        {{ ($order->shipping_address_snapshot['city_or_municipality'] ?? '') }}, {{ ($order->shipping_address_snapshot['province'] ?? '') }} ({{ ($order->shipping_address_snapshot['region'] ?? '') }})
                    @endif
                </p>
            </section>
        </div>

        {{-- Purchased Items --}}
        <section class="rounded-2xl bg-white border border-stone-200 p-6 space-y-4">
            <h2 class="font-bold text-stone-900">Purchased Pieces</h2>
            <div class="divide-y divide-stone-100 text-sm">
                @foreach ($order->items as $item)
                    <div class="py-3 flex justify-between gap-4">
                        <div>
                            <p class="font-semibold text-stone-900">{{ $item->product_name_snapshot }}</p>
                            <p class="text-xs text-stone-500">SKU: {{ $item->sku_snapshot }} · Size {{ $item->size_snapshot }} · Qty {{ $item->quantity }}</p>
                        </div>
                        <span class="font-semibold">₱{{ number_format((float) $item->line_total, 2) }}</span>
                    </div>
                @endforeach
            </div>
            <div class="border-t border-stone-200 pt-3 flex justify-between text-base font-extrabold text-stone-900">
                <span>Grand Total</span>
                <span>₱{{ number_format((float) $order->grand_total, 2) }}</span>
            </div>
        </section>

        {{-- Timeline --}}
        <section class="rounded-2xl bg-white border border-stone-200 p-6 space-y-4">
            <h2 class="font-bold text-stone-900">Order Timeline</h2>
            <ol class="space-y-3 border-l-2 border-emerald-600 pl-4">
                @foreach ($order->statusHistories as $history)
                    <li class="text-sm">
                        <p class="font-bold text-stone-900 capitalize">{{ str_replace('_', ' ', $history->new_status) }}</p>
                        @if ($history->notes)
                            <p class="text-xs text-stone-600">{{ $history->notes }}</p>
                        @endif
                        <p class="text-[11px] text-stone-400">{{ $history->created_at->format('M d, Y h:i A') }}</p>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
@endsection
