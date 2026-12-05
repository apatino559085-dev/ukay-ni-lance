<?php

namespace App\Filament\Resources\Settings\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SettingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('group')
            ->columns([
                TextColumn::make('group')->badge()->color('gray')->sortable(),
                TextColumn::make('key')->searchable()->sortable()->weight('semibold'),
                TextColumn::make('value')->limit(60)->wrap(),
                TextColumn::make('updated_at')->dateTime('M d, Y h:i A')->sortable(),
            ])
            ->filters([
                SelectFilter::make('group')->options([
                    'store' => 'Storefront Branding',
                    'shipping' => 'Shipping Rules',
                    'contact' => 'Contact Details',
                    'social' => 'Social Media',
                    'policy' => 'Store Policies',
                    'general' => 'General',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
