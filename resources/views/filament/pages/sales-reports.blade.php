<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Period Breakdown --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            @foreach ($periods as $label => $metrics)
                <x-filament::section>
                    <x-slot name="heading">{{ $label }}</x-slot>
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Valid Orders</dt>
                            <dd class="font-semibold">{{ number_format($metrics['orders']) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Gross Product Sales</dt>
                            <dd class="font-medium">₱{{ number_format($metrics['gross_sales'], 2) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Discounts</dt>
                            <dd class="text-amber-600">-₱{{ number_format($metrics['discounts'], 2) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Shipping Charges</dt>
                            <dd>₱{{ number_format($metrics['shipping_charges'], 2) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Refunds</dt>
                            <dd class="text-rose-600">-₱{{ number_format($metrics['refunds'], 2) }}</dd>
                        </div>
                        <div class="flex justify-between border-t pt-2">
                            <dt class="font-semibold">Estimated Net Merchandise Revenue</dt>
                            <dd class="font-bold text-emerald-600">₱{{ number_format($metrics['estimated_net_revenue'], 2) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Collected Payments (Paid + COD)</dt>
                            <dd class="font-semibold">₱{{ number_format($metrics['collected_payments'], 2) }}</dd>
                        </div>
                    </dl>
                </x-filament::section>
            @endforeach
        </div>

        {{-- Inventory & Payment Reconciliation --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <x-filament::section>
                <x-slot name="heading">Inventory Snapshot</x-slot>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Available Published Units</dt>
                        <dd class="font-semibold">{{ number_format($inventory['published_available_units']) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Currently Reserved in Checkout</dt>
                        <dd class="font-semibold text-amber-600">{{ number_format($inventory['reserved_units']) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Sold-Out Published Products</dt>
                        <dd class="font-semibold">{{ number_format($inventory['sold_out_published']) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Total Units Sold (Non-Cancelled)</dt>
                        <dd class="font-semibold text-emerald-600">{{ number_format($inventory['products_sold_units']) }}</dd>
                    </div>
                </dl>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">Payment Reconciliation</x-slot>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Online Payments Collected</dt>
                        <dd class="font-semibold text-emerald-600">₱{{ number_format($reconciliation['online_paid'], 2) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Online Payments Pending</dt>
                        <dd class="font-semibold">₱{{ number_format($reconciliation['online_pending'], 2) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">COD Amounts Awaiting Collection</dt>
                        <dd class="font-semibold text-amber-600">₱{{ number_format($reconciliation['cod_pending'], 2) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">COD Amounts Collected</dt>
                        <dd class="font-semibold text-emerald-600">₱{{ number_format($reconciliation['cod_collected'], 2) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Total Refunded</dt>
                        <dd class="font-semibold text-rose-600">₱{{ number_format($reconciliation['refunded'], 2) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Total Change Recorded</dt>
                        <dd class="font-semibold">₱{{ number_format($reconciliation['total_change_given'], 2) }}</dd>
                    </div>
                </dl>
            </x-filament::section>
        </div>

        {{-- Breakdown by Mode of Payment --}}
        <x-filament::section>
            <x-slot name="heading">Transactions by Mode of Payment</x-slot>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b text-gray-500">
                            <th class="py-2 pr-4">Mode of Payment</th>
                            <th class="py-2 pr-4 text-right">Transactions</th>
                            <th class="py-2 pr-4 text-right">Billed Total</th>
                            <th class="py-2 pr-4 text-right">Collected</th>
                            <th class="py-2 pr-4 text-right">Pending</th>
                            <th class="py-2 text-right">Change Given</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($paymentByMode as $mode)
                            @php
                                $label = match ($mode->payment_method) {
                                    'cod' => 'Cash on Delivery (Cash)',
                                    'gcash' => 'GCash',
                                    'bank_transfer' => 'Bank Transfer',
                                    'maya' => 'Maya Online Checkout',
                                    default => strtoupper((string) $mode->payment_method),
                                };
                            @endphp
                            <tr class="border-b last:border-b-0">
                                <td class="py-2 pr-4 font-semibold">{{ $label }}</td>
                                <td class="py-2 pr-4 text-right">{{ number_format($mode->tx_count) }}</td>
                                <td class="py-2 pr-4 text-right">₱{{ number_format((float) $mode->total_billed, 2) }}</td>
                                <td class="py-2 pr-4 text-right font-semibold text-emerald-600">₱{{ number_format((float) $mode->total_collected, 2) }}</td>
                                <td class="py-2 pr-4 text-right text-amber-600">₱{{ number_format((float) $mode->total_pending, 2) }}</td>
                                <td class="py-2 text-right">₱{{ number_format((float) $mode->total_change, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-4 text-center text-gray-500">No payments recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        {{-- Revenue by Product --}}
        <x-filament::section>
            <x-slot name="heading">Revenue by Product (Top 10)</x-slot>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b text-gray-500">
                            <th class="py-2 pr-4">SKU</th>
                            <th class="py-2 pr-4">Product</th>
                            <th class="py-2 pr-4 text-right">Units Sold</th>
                            <th class="py-2 text-right">Gross Item Sales</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($revenueByProduct as $row)
                            <tr class="border-b last:border-b-0">
                                <td class="py-2 pr-4 font-mono text-xs">{{ $row->sku_snapshot }}</td>
                                <td class="py-2 pr-4">{{ $row->product_name_snapshot }}</td>
                                <td class="py-2 pr-4 text-right">{{ number_format($row->units_sold) }}</td>
                                <td class="py-2 text-right font-semibold">₱{{ number_format($row->gross_item_revenue, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-4 text-center text-gray-500">No sales recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
