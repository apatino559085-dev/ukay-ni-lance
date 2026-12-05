<?php

namespace App\Filament\Resources\Orders\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Order Notes')
                    ->description('Order status, payment collection, and shipment tracking must be updated via the workflow actions on the Order view page.')
                    ->components([
                        TextInput::make('order_number')->disabled(),
                        Textarea::make('notes')
                            ->label('Customer Delivery Instructions')
                            ->rows(2)
                            ->disabled(),
                        Textarea::make('admin_notes')
                            ->label('Internal Admin Notes')
                            ->rows(4),
                    ]),
            ]);
    }
}
