<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Category;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Product Information')
                    ->columns(2)
                    ->components([
                        Select::make('category_id')
                            ->relationship(
                                name: 'category',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query) => $query
                                    ->where('is_active', true)
                                    ->orderByRaw("CASE WHEN slug = 'others' THEN 1 ELSE 0 END")
                                    ->orderBy('name')
                            )
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required(),
                        TextInput::make('custom_category_name')
                            ->label('Specify Category')
                            ->placeholder('e.g. SHIRT, Polo, Vintage Caps')
                            ->visible(fn (Get $get): bool => Category::query()->whereKey($get('category_id'))->value('slug') === 'others')
                            ->required(fn (Get $get): bool => Category::query()->whereKey($get('category_id'))->value('slug') === 'others')
                            ->maxLength(120),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(180),
                        TextInput::make('brand')
                            ->maxLength(100)
                            ->placeholder('e.g. Uniqlo, Levi\'s, Vintage'),
                        TextInput::make('size')
                            ->required()
                            ->maxLength(50)
                            ->placeholder('e.g. M, L, Free Size, 32'),
                        Select::make('condition')
                            ->options(ProductCondition::class)
                            ->required()
                            ->default(ProductCondition::Good),
                        Select::make('status')
                            ->options(ProductStatus::class)
                            ->required()
                            ->default(ProductStatus::Draft),
                        Textarea::make('description')
                            ->rows(4)
                            ->columnSpanFull(),
                        Textarea::make('flaws_notes')
                            ->label('Flaws / Wear Notes')
                            ->rows(2)
                            ->placeholder('Optional note on minor fade, loose button, etc.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Pricing & Inventory')
                    ->columns(2)
                    ->components([
                        TextInput::make('price')
                            ->label('Selling Price')
                            ->required()
                            ->numeric()
                            ->prefix('₱')
                            ->minValue(1),
                        TextInput::make('compare_at_price')
                            ->label('Compare / Original Price')
                            ->numeric()
                            ->prefix('₱')
                            ->minValue(1),
                        TextInput::make('cost_price')
                            ->label('Cost Price (Admin Only)')
                            ->numeric()
                            ->prefix('₱')
                            ->minValue(0),
                        TextInput::make('stock_quantity')
                            ->label('Stock Quantity')
                            ->required()
                            ->numeric()
                            ->default(1)
                            ->minValue(0)
                            ->maxValue(fn (Get $get): int => $get('is_unique') ? 1 : 9999),
                        Toggle::make('is_unique')
                            ->label('Unique 1-of-1 Item (Max Qty: 1)')
                            ->default(true)
                            ->live()
                            ->afterStateUpdated(function (bool $state, Get $get, Set $set): void {
                                if ($state && (int) $get('stock_quantity') > 1) {
                                    $set('stock_quantity', 1);
                                }
                            }),
                        Toggle::make('is_featured')
                            ->label('Feature on Homepage'),
                        TextInput::make('reserved_quantity')
                            ->label('Reserved in Checkout')
                            ->numeric()
                            ->default(0)
                            ->disabled()
                            ->dehydrated(false)
                            ->hiddenOn('create'),
                    ]),

                Section::make('Measurements')
                    ->components([
                        KeyValue::make('measurements')
                            ->keyLabel('Dimension (e.g. chest_in, length_in, waist_in)')
                            ->valueLabel('Value (e.g. 40, 27, inches)')
                            ->addActionLabel('Add Measurement'),
                    ]),

                Section::make('Product Photos')
                    ->components([
                        Repeater::make('images')
                            ->relationship('images')
                            ->orderColumn('sort_order')
                            ->reorderable()
                            ->defaultItems(0)
                            ->maxItems(5)
                            ->columns(2)
                            ->components([
                                FileUpload::make('image_path')
                                    ->label('Image (Max 10MB)')
                                    ->disk(fn () => config('filesystems.default') === 's3' ? 's3' : 'public')
                                    ->directory('products')
                                    ->visibility('public')
                                    ->fetchFileInformation(false)
                                    ->image()
                                    ->maxSize(10240)
                                    ->required(),
                                TextInput::make('alt_text')
                                    ->label('Alt Text')
                                    ->maxLength(180),
                            ]),
                    ]),
            ]);
    }

    /**
     * Create or reuse a custom category when "Others" is selected.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function resolveCustomCategory(array $data): array
    {
        $customName = trim((string) ($data['custom_category_name'] ?? ''));
        unset($data['custom_category_name']);

        if ($customName !== '' && isset($data['category_id'])) {
            $selectedCategory = Category::query()->find($data['category_id']);

            if ($selectedCategory?->slug === 'others') {
                $slug = Str::slug($customName) ?: 'category-'.strtolower(Str::random(4));
                $category = Category::query()->firstOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $customName,
                        'is_active' => true,
                        'sort_order' => (int) Category::query()->where('slug', '!=', 'others')->max('sort_order') + 1,
                    ]
                );

                $data['category_id'] = $category->id;
            }
        }

        return $data;
    }
}
