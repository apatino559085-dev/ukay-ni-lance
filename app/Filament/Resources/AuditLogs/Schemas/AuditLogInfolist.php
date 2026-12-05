<?php

namespace App\Filament\Resources\AuditLogs\Schemas;

use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AuditLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Audit Event')
                    ->columns(3)
                    ->components([
                        TextEntry::make('action')->badge(),
                        TextEntry::make('user.email')->label('Admin / User')->placeholder('System'),
                        TextEntry::make('ip_address')->label('IP Address')->placeholder('-'),
                        TextEntry::make('auditable_type')->label('Model')->placeholder('-'),
                        TextEntry::make('auditable_id')->label('Record ID')->placeholder('-'),
                        TextEntry::make('created_at')->dateTime('M d, Y h:i:s A'),
                    ]),
                Section::make('Recorded Changes')
                    ->columns(2)
                    ->components([
                        KeyValueEntry::make('old_values')->label('Previous Values'),
                        KeyValueEntry::make('new_values')->label('New Values'),
                    ]),
            ]);
    }
}
