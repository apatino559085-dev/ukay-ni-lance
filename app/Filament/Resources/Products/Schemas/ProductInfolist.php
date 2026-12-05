<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Stock & Availability')
                    ->columns(4)
                    ->components([
                        TextEntry::make('sku')->label('SKU')->copyable()->weight('bold'),
                        TextEntry::make('name')->label('Product Name')->columnSpan(2),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('stock_quantity')->label('Physical Stock')->numeric(),
                        TextEntry::make('reserved_quantity')->label('Reserved in Checkout')->numeric(),
                        TextEntry::make('available_stock')
                            ->label('Available to Sell')
                            ->state(fn (Product $record): int => $record->availableStock())
                            ->badge()
                            ->color(fn (int $state): string => $state > 0 ? 'success' : 'danger'),
                        IconEntry::make('is_unique')->label('1-of-1 Unique')->boolean(),
                    ]),

                Section::make('Catalog Details')
                    ->columns(3)
                    ->components([
                        TextEntry::make('category.name')->label('Category'),
                        TextEntry::make('brand')->placeholder('-'),
                        TextEntry::make('size'),
                        TextEntry::make('condition')->badge(),
                        TextEntry::make('price')->money('PHP'),
                        TextEntry::make('compare_at_price')->label('Compare Price')->money('PHP')->placeholder('-'),
                        TextEntry::make('cost_price')
                            ->label('Cost Price (Admin Only)')
                            ->money('PHP')
                            ->placeholder('-')
                            ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
                        TextEntry::make('description')->columnSpanFull()->placeholder('-'),
                        TextEntry::make('flaws_notes')->label('Flaws Notes')->columnSpanFull()->placeholder('None'),
                    ]),

                Section::make('Measurements')
                    ->components([
                        KeyValueEntry::make('measurements')->label('Dimensions'),
                    ]),
            ]);
    }
}
