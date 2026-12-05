<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Product;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class BestSellingProductsWidget extends TableWidget
{
    protected static ?int $sort = 4;

    protected static ?string $heading = 'Best-Selling Products';

    public static function canView(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                fn (): Builder => Product::query()
                    ->withTrashed()
                    ->whereHas('orderItems.order', function (Builder $query): void {
                        $query->whereNotIn('order_status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value]);
                    })
                    ->withSum(['orderItems as units_sold' => function (Builder $query): void {
                        $query->whereHas('order', fn (Builder $o) => $o->whereNotIn('order_status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value]));
                    }], 'quantity')
                    ->withSum(['orderItems as gross_revenue' => function (Builder $query): void {
                        $query->whereHas('order', fn (Builder $o) => $o->whereNotIn('order_status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value]));
                    }], 'line_total')
                    ->orderByDesc('units_sold')
                    ->limit(8)
            )
            ->columns([
                TextColumn::make('sku')->label('SKU'),
                TextColumn::make('name')->limit(28),
                TextColumn::make('units_sold')->label('Sold')->numeric(),
                TextColumn::make('gross_revenue')->label('Gross Item Sales')->money('PHP'),
            ])
            ->paginated(false);
    }
}
