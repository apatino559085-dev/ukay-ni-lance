<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentOrdersWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Recent Orders';

    public static function canView(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Order::query()->latest('created_at')->limit(8))
            ->columns([
                TextColumn::make('order_number')
                    ->label('Order #')
                    ->url(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
                    ->weight('semibold'),
                TextColumn::make('customer_name')->label('Customer'),
                TextColumn::make('grand_total')->label('Total')->money('PHP'),
                TextColumn::make('payment_method')->label('Method')->formatStateUsing(fn (string $state): string => strtoupper($state)),
                TextColumn::make('payment_status')->label('Payment')->badge(),
                TextColumn::make('order_status')->label('Status')->badge(),
                TextColumn::make('created_at')->label('Placed')->since(),
            ])
            ->paginated(false);
    }
}
