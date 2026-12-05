<?php

namespace App\Filament\Resources\Settings\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Store Setting')
                    ->columns(2)
                    ->components([
                        TextInput::make('key')
                            ->required()
                            ->maxLength(100)
                            ->unique(ignoreRecord: true)
                            ->disabled(fn (string $operation): bool => $operation === 'edit'),
                        Select::make('group')
                            ->options([
                                'store' => 'Storefront Branding',
                                'shipping' => 'Shipping Rules',
                                'contact' => 'Contact Details',
                                'social' => 'Social Media',
                                'policy' => 'Store Policies',
                                'general' => 'General',
                            ])
                            ->required()
                            ->default('general'),
                        Textarea::make('value')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
