<?php

namespace App\Filament\Resources\AuditLogs\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('action')->badge()->searchable(),
                TextColumn::make('user.email')->label('Actor')->placeholder('System')->searchable(),
                TextColumn::make('auditable_type')->label('Entity')->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : '-'),
                TextColumn::make('auditable_id')->label('ID'),
                TextColumn::make('ip_address')->label('IP')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->dateTime('M d, Y h:i A')->sortable(),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
