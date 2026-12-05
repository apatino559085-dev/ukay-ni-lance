<?php

namespace App\Filament\Widgets;

use App\Enums\ProductStatus;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LowStockProductsWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected static ?string $heading = 'Low-Stock & Sold-Out Products';

    public function table(Table $table): Table
    {
        $threshold = (int) config('ukay.inventory.low_stock_threshold', 2);

        return $table
            ->query(
                fn (): Builder => Product::query()
                    ->where('status', ProductStatus::Published)
                    ->whereRaw('stock_quantity <= (reserved_quantity + ?)', [$threshold])
                    ->orderBy('stock_quantity')
                    ->orderByDesc('reserved_quantity')
                    ->limit(8)
            )
            ->columns([
                TextColumn::make('sku')->label('SKU'),
                TextColumn::make('name')
                    ->limit(28)
                    ->url(fn (Product $record): string => ProductResource::getUrl('edit', ['record' => $record])),
                TextColumn::make('available_stock')
                    ->label('Available')
                    ->state(fn (Product $record): int => $record->availableStock())
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'warning' : 'danger'),
                TextColumn::make('reserved_quantity')->label('Reserved'),
            ])
            ->paginated(false);
    }
}
