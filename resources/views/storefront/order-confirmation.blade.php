@extends('layouts.storefront')

@php
    $isCancelled = $order->order_status === \App\Enums\OrderStatus::Cancelled;
@endphp

@section('title', ($isCancelled ? 'Order Cancelled' : 'Order Confirmed') . ' — ' . $order->order_number)

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-6">
        @if ($isCancelled)
            <div class="rounded-2xl bg-rose-50 border border-rose-200 p-6 sm:p-8 text-center space-y-2">
                <span class="inline-flex items-center rounded-full bg-rose-700 px-3 py-1 text-xs font-bold uppercase text-white">
                    Order Cancelled
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900">Order {{ $order->order_number }} was cancelled</h1>
                <p class="text-sm text-stone-700">
                    Your items were not reserved and have been released back to the store.
                </p>
            </div>
        @else
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-6 sm:p-8 text-center space-y-2">
                <span class="inline-flex items-center rounded-full bg-emerald-700 px-3 py-1 text-xs font-bold uppercase text-white">
                    Order Received
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900">Thank you, {{ $order->customer_name }}!</h1>
                <p class="text-sm text-stone-700">
                    Order <strong class="font-mono">{{ $order->order_number }}</strong> has been placed and your items have been reserved.
                </p>
                <p class="text-xs text-stone-600">
                    Save your tracking reference: <code class="rounded bg-white px-2 py-0.5 font-mono border border-emerald-200">{{ $order->tracking_token }}</code>
                </p>
            </div>
        @endif

        <div class="rounded-2xl bg-white border border-stone-200 p-6 space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm border-b border-stone-200 pb-4">
                <div>
                    <p class="text-xs text-stone-500 uppercase font-semibold">Order Status</p>
                    <p class="mt-1 font-bold text-stone-900">{{ $order->order_status->label() }}</p>
                </div>
                <div>
                    <p class="text-xs text-stone-500 uppercase font-semibold">Mode of Payment</p>
                    <p class="mt-1 font-bold text-stone-900">
                        {{ $order->paymentMethodLabel() }} — {{ $order->payment_status->label() }}
                    </p>
                    @if ($order->latestPayment?->gateway_reference)
                        <p class="text-xs text-stone-500 mt-0.5 font-mono">Ref: {{ $order->latestPayment->gateway_reference }}</p>
                    @endif
                </div>
                <div class="sm:col-span-2">
                    <p class="text-xs text-stone-500 uppercase font-semibold">Delivery Address</p>
                    <p class="mt-1 text-stone-800">{{ $order->formattedShippingAddress() }}</p>
                </div>
            </div>

            <div>
                <h2 class="font-bold text-stone-900 mb-3 text-sm uppercase tracking-wide">Items Ordered</h2>
                <div class="divide-y divide-stone-100 text-sm">
                    @foreach ($order->items as $item)
                        <div class="py-2.5 flex justify-between gap-4">
                            <div>
                                <p class="font-semibold text-stone-900">{{ $item->product_name_snapshot }}</p>
                                <p class="text-xs text-stone-500">SKU: {{ $item->sku_snapshot }} · Size: {{ $item->size_snapshot }} · Qty: {{ $item->quantity }}</p>
                            </div>
                            <span class="font-semibold text-stone-900">₱{{ number_format((float) $item->line_total, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <dl class="space-y-1.5 text-sm border-t border-stone-200 pt-4">
                <div class="flex justify-between text-stone-600">
                    <dt>Subtotal</dt>
                    <dd>₱{{ number_format((float) $order->subtotal, 2) }}</dd>
                </div>
                <div class="flex justify-between text-stone-600">
                    <dt>Shipping Fee</dt>
                    <dd>{{ (float) $order->shipping_fee === 0.0 ? 'FREE' : '₱'.number_format((float) $order->shipping_fee, 2) }}</dd>
                </div>
                <div class="flex justify-between text-base font-extrabold text-stone-900 pt-2 border-t border-stone-100">
                    <dt>Grand Total</dt>
                    <dd>₱{{ number_format((float) $order->grand_total, 2) }}</dd>
                </div>
            </dl>
        </div>

        <div class="flex flex-wrap justify-center gap-3">
            <a href="{{ route('shop') }}" class="rounded-xl bg-stone-900 px-6 py-3 text-sm font-bold text-white hover:bg-emerald-700 transition">
                Continue Shopping
            </a>
        </div>
    </div>
@endsection
