<?php

namespace App\Filament\Resources\ShippingZones\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ShippingZoneForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Philippine Delivery Zone')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')->required()->maxLength(80),
                        TextInput::make('region_code')
                            ->required()
                            ->maxLength(40)
                            ->unique(ignoreRecord: true)
                            ->helperText('e.g. NCR, Luzon, Visayas, Mindanao'),
                        TextInput::make('base_rate')
                            ->label('Base Shipping Rate')
                            ->required()
                            ->numeric()
                            ->prefix('₱')
                            ->minValue(0),
                        TextInput::make('estimated_days')
                            ->label('Estimated Delivery Window')
                            ->maxLength(60)
                            ->placeholder('e.g. 2–5 business days'),
                        Toggle::make('cod_supported')
                            ->label('Cash on Delivery Supported')
                            ->default(true),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ]),
            ]);
    }
}
