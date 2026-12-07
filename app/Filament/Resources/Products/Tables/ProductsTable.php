<?php

namespace App\Filament\Resources\Products\Tables;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Services\AuditService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        $isAdmin = fn (): bool => auth()->user()?->isAdmin() ?? false;

        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('primaryImage.image_path')
                    ->label('Photo')
                    ->disk(fn () => config('filesystems.default') === 's3' ? 's3' : 'public')
                    ->square(),
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->limit(32),
                TextColumn::make('category.name')
                    ->sortable(),
                TextColumn::make('size')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('condition')
                    ->badge()
                    ->formatStateUsing(fn (ProductCondition $state): string => ucfirst($state->value)),
                TextColumn::make('price')
                    ->money('PHP')
                    ->sortable(),
                TextColumn::make('stock_quantity')
                    ->label('Stock')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('reserved_quantity')
                    ->label('Res.')
                    ->numeric(),
                TextColumn::make('available_stock')
                    ->label('Avail.')
                    ->state(fn (Product $record): int => $record->availableStock())
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'danger'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (ProductStatus $state): string => match ($state) {
                        ProductStatus::Published => 'success',
                        ProductStatus::Draft => 'warning',
                        ProductStatus::Archived => 'gray',
                    }),
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name'),
                SelectFilter::make('status')
                    ->options(ProductStatus::class),
                SelectFilter::make('condition')
                    ->options(ProductCondition::class),
                SelectFilter::make('availability')
                    ->options([
                        'available' => 'Available',
                        'reserved' => 'Has Active Reservation',
                        'sold' => 'Sold Out',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'available' => $query->whereColumn('stock_quantity', '>', 'reserved_quantity'),
                            'reserved' => $query->where('reserved_quantity', '>', 0),
                            'sold' => $query->whereColumn('stock_quantity', '<=', 'reserved_quantity'),
                            default => $query,
                        };
                    }),
                TernaryFilter::make('is_featured')->label('Featured'),
                TrashedFilter::make()->visible($isAdmin),
            ])
            ->recordActions([
                ViewAction::make()->label('Check Stock'),
                EditAction::make()->visible($isAdmin),
                Action::make('publish')
                    ->label('Publish')
                    ->color('success')
                    ->visible(fn (Product $record): bool => $isAdmin() && $record->status !== ProductStatus::Published)
                    ->action(function (Product $record): void {
                        $old = $record->status->value;
                        $record->update(['status' => ProductStatus::Published]);
                        app(AuditService::class)->log('product.published', $record, ['status' => $old], ['status' => ProductStatus::Published->value]);
                    }),
                Action::make('unpublish')
                    ->label('Unpublish')
                    ->color('warning')
                    ->visible(fn (Product $record): bool => $isAdmin() && $record->status === ProductStatus::Published)
                    ->action(function (Product $record): void {
                        $old = $record->status->value;
                        $record->update(['status' => ProductStatus::Draft]);
                        app(AuditService::class)->log('product.unpublished', $record, ['status' => $old], ['status' => ProductStatus::Draft->value]);
                    }),
                Action::make('archive')
                    ->label('Archive')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (Product $record): bool => $isAdmin() && $record->status !== ProductStatus::Archived)
                    ->action(function (Product $record): void {
                        $old = $record->status->value;
                        $record->update(['status' => ProductStatus::Archived]);
                        app(AuditService::class)->log('product.archived', $record, ['status' => $old], ['status' => ProductStatus::Archived->value]);
                    }),
                DeleteAction::make()->visible($isAdmin),
                RestoreAction::make()->visible($isAdmin),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ])->visible($isAdmin),
            ]);
    }
}
