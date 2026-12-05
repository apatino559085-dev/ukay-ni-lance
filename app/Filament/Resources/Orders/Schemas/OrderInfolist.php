<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Order Overview')
                    ->columns(4)
                    ->components([
                        TextEntry::make('order_number')->label('Order #')->copyable()->weight('bold'),
                        TextEntry::make('order_status')->label('Order Status')->badge(),
                        TextEntry::make('payment_method')
                            ->label('Mode of Payment')
                            ->formatStateUsing(fn (Order $record): string => $record->paymentMethodLabel()),
                        TextEntry::make('payment_status')->label('Payment Status')->badge(),
                        TextEntry::make('created_at')->label('Placed At')->dateTime('M d, Y h:i A'),
                        TextEntry::make('tracking_token')->label('Tracking Reference')->copyable()->columnSpan(2),
                        TextEntry::make('notes')->label('Delivery Instructions')->placeholder('None'),
                    ]),

                Section::make('Customer & Shipping Address')
                    ->columns(3)
                    ->components([
                        TextEntry::make('customer_name')->label('Customer Name'),
                        TextEntry::make('customer_phone')->label('Phone'),
                        TextEntry::make('customer_email')->label('Email')->placeholder('Not provided'),
                        TextEntry::make('shipping_address')
                            ->label('Shipping Address Snapshot')
                            ->state(fn (Order $record): string => $record->formattedShippingAddress())
                            ->columnSpanFull(),
                        TextEntry::make('admin_notes')->label('Internal Admin Notes')->placeholder('None')->columnSpanFull(),
                    ]),

                Section::make('Purchased Items')
                    ->components([
                        RepeatableEntry::make('items')
                            ->columns(5)
                            ->components([
                                TextEntry::make('sku_snapshot')->label('SKU'),
                                TextEntry::make('product_name_snapshot')->label('Product'),
                                TextEntry::make('size_snapshot')->label('Size')->placeholder('-'),
                                TextEntry::make('quantity')->label('Qty'),
                                TextEntry::make('line_total')->label('Line Total')->money('PHP'),
                            ]),
                    ]),

                Section::make('Totals & Shipment')
                    ->columns(4)
                    ->components([
                        TextEntry::make('subtotal')->money('PHP'),
                        TextEntry::make('shipping_fee')->label('Shipping Fee')->money('PHP'),
                        TextEntry::make('discount_total')->label('Discounts')->money('PHP'),
                        TextEntry::make('grand_total')->label('Grand Total')->money('PHP')->weight('bold'),
                        TextEntry::make('shipment.courier_name')->label('Courier')->placeholder('Not assigned'),
                        TextEntry::make('shipment.tracking_number')->label('Tracking #')->placeholder('Not assigned')->copyable(),
                        TextEntry::make('shipment.shipment_status')->label('Shipment Status')->badge()->placeholder('Awaiting shipment'),
                        TextEntry::make('shipment.shipped_at')->label('Shipped At')->dateTime('M d, Y h:i A')->placeholder('-'),
                    ]),

                Section::make('Payment Records')
                    ->components([
                        RepeatableEntry::make('payments')
                            ->columns(7)
                            ->components([
                                TextEntry::make('payment_method')
                                    ->label('Mode of Payment')
                                    ->formatStateUsing(fn ($record): string => $record->methodLabel()),
                                TextEntry::make('gateway_reference')->label('Reference #')->placeholder('-'),
                                TextEntry::make('amount')->label('Order Total')->money('PHP'),
                                TextEntry::make('amount_tendered')->label('Tendered')->money('PHP')->placeholder('-'),
                                TextEntry::make('change_amount')->label('Change')->money('PHP'),
                                TextEntry::make('status')->badge(),
                                TextEntry::make('paid_at')->label('Paid At')->dateTime('M d, Y h:i A')->placeholder('-'),
                            ]),
                    ]),

                Section::make('Status History')
                    ->components([
                        RepeatableEntry::make('statusHistories')
                            ->columns(4)
                            ->components([
                                TextEntry::make('previous_status')->label('From')->placeholder('Initial'),
                                TextEntry::make('new_status')->label('To')->badge(),
                                TextEntry::make('notes')->label('Notes')->placeholder('-'),
                                TextEntry::make('created_at')->label('At')->dateTime('M d, Y h:i A'),
                            ]),
                    ]),
            ]);
    }
}
