<?php

namespace App\Filament\Resources\Products\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrderItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'orderItems';

    protected static ?string $title = 'Sales History';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('sku_snapshot')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order.order_number')
                    ->label('Order #')
                    ->searchable(),
                TextColumn::make('order.customer_name')
                    ->label('Customer'),
                TextColumn::make('order.order_status')
                    ->label('Order Status')
                    ->badge(),
                TextColumn::make('quantity')
                    ->numeric(),
                TextColumn::make('unit_price')
                    ->money('PHP'),
                TextColumn::make('line_total')
                    ->money('PHP'),
                TextColumn::make('created_at')
                    ->label('Sold At')
                    ->dateTime('M d, Y H:i'),
            ]);
    }
}
