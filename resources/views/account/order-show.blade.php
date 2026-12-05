<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight font-mono">
                Order {{ $order->order_number }}
            </h2>
            <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-emerald-700 hover:underline">&larr; Back to My Account</a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4 text-sm">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 border-b pb-4">
                    <div>
                        <p class="text-xs text-gray-500 uppercase">Order Status</p>
                        <p class="font-bold text-gray-900 mt-1">{{ $order->order_status->label() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 uppercase">Mode of Payment</p>
                        <p class="font-bold text-gray-900 mt-1">{{ $order->paymentMethodLabel() }} — {{ $order->payment_status->label() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 uppercase">Courier &amp; Tracking</p>
                        <p class="font-bold text-gray-900 mt-1">
                            {{ $order->shipment?->courier_name ?? 'Pending' }}
                            @if ($order->shipment?->tracking_number)
                                ({{ $order->shipment->tracking_number }})
                            @endif
                        </p>
                    </div>
                </div>

                <div>
                    <p class="text-xs text-gray-500 uppercase">Shipping Address</p>
                    <p class="text-gray-800 mt-1">{{ $order->formattedShippingAddress() }}</p>
                </div>

                <div class="divide-y divide-gray-100 border-t pt-3">
                    @foreach ($order->items as $item)
                        <div class="py-2.5 flex justify-between">
                            <span>{{ $item->product_name_snapshot }} ({{ $item->sku_snapshot }}) &times; {{ $item->quantity }}</span>
                            <span class="font-semibold">₱{{ number_format((float) $item->line_total, 2) }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="border-t pt-3 space-y-1 text-right">
                    <p>Subtotal: <strong>₱{{ number_format((float) $order->subtotal, 2) }}</strong></p>
                    <p>Shipping: <strong>₱{{ number_format((float) $order->shipping_fee, 2) }}</strong></p>
                    <p class="text-base">Grand Total: <strong>₱{{ number_format((float) $order->grand_total, 2) }}</strong></p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
