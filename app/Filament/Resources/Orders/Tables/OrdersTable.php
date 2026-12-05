<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order_number')
                    ->label('Order #')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->copyable(),
                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customer_phone')
                    ->label('Phone')
                    ->searchable(),
                TextColumn::make('grand_total')
                    ->label('Total')
                    ->money('PHP')
                    ->sortable(),
                TextColumn::make('payment_method')
                    ->label('Mode of Payment')
                    ->formatStateUsing(fn (Order $record): string => $record->paymentMethodLabel())
                    ->badge()
                    ->color('gray'),
                TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge()
                    ->color(fn (PaymentStatus $state): string => match ($state) {
                        PaymentStatus::Paid, PaymentStatus::CodCollected => 'success',
                        PaymentStatus::Pending, PaymentStatus::CodCollectionPending => 'warning',
                        PaymentStatus::Failed, PaymentStatus::Cancelled, PaymentStatus::Refunded => 'danger',
                    }),
                TextColumn::make('order_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (OrderStatus $state): string => match ($state) {
                        OrderStatus::Pending => 'warning',
                        OrderStatus::Confirmed, OrderStatus::Processing => 'info',
                        OrderStatus::Shipped => 'primary',
                        OrderStatus::Delivered => 'success',
                        OrderStatus::Cancelled, OrderStatus::FailedDelivery, OrderStatus::Returned => 'danger',
                    }),
                TextColumn::make('shipment.tracking_number')
                    ->label('Tracking #')
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->label('Order Date')
                    ->dateTime('M d, Y h:i A')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('order_status')
                    ->label('Order Status')
                    ->options(OrderStatus::class),
                SelectFilter::make('payment_status')
                    ->label('Payment Status')
                    ->options(PaymentStatus::class),
                SelectFilter::make('payment_method')
                    ->label('Mode of Payment')
                    ->options([
                        'cod' => 'Cash on Delivery (Cash)',
                        'gcash' => 'GCash',
                        'bank_transfer' => 'Bank Transfer',
                        'maya' => 'Maya Online Checkout',
                    ]),
                Filter::make('created_at')
                    ->form([
                        DatePicker::make('from')->label('From Date'),
                        DatePicker::make('until')->label('Until Date'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('confirm')
                    ->label('Confirm')
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn (Order $record): bool => $record->order_status->canTransitionTo(OrderStatus::Confirmed))
                    ->action(function (Order $record): void {
                        app(OrderService::class)->transitionStatus($record, OrderStatus::Confirmed, 'Confirmed by admin');
                        Notification::make()->title('Order confirmed')->success()->send();
                    }),
                Action::make('process')
                    ->label('Process')
                    ->color('info')
                    ->visible(fn (Order $record): bool => $record->order_status->canTransitionTo(OrderStatus::Processing))
                    ->action(function (Order $record): void {
                        app(OrderService::class)->transitionStatus($record, OrderStatus::Processing, 'Marked as processing');
                        Notification::make()->title('Order marked processing')->success()->send();
                    }),
                Action::make('ship')
                    ->label('Ship')
                    ->color('primary')
                    ->visible(fn (Order $record): bool => $record->order_status->canTransitionTo(OrderStatus::Shipped))
                    ->form([
                        Select::make('courier_name')
                            ->options([
                                'J&T Express' => 'J&T Express',
                                'LBC Express' => 'LBC Express',
                                'Flash Express' => 'Flash Express',
                                'Ninja Van' => 'Ninja Van',
                                'Lalamove' => 'Lalamove (Same-Day NCR)',
                                'Other' => 'Other Courier',
                            ])
                            ->required(),
                        TextInput::make('tracking_number')
                            ->required()
                            ->maxLength(120),
                        Textarea::make('notes')->rows(2),
                    ])
                    ->action(function (Order $record, array $data): void {
                        app(OrderService::class)->recordShipmentAndShip(
                            $record,
                            $data['courier_name'],
                            $data['tracking_number'],
                            $data['notes'] ?? null,
                        );
                        Notification::make()->title('Order shipped with tracking number')->success()->send();
                    }),
                Action::make('deliver')
                    ->label('Delivered')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Order $record): bool => $record->order_status->canTransitionTo(OrderStatus::Delivered))
                    ->action(function (Order $record): void {
                        app(OrderService::class)->transitionStatus($record, OrderStatus::Delivered, 'Marked delivered');
                        Notification::make()->title('Order marked delivered')->success()->send();
                    }),
                Action::make('collectCod')
                    ->label('COD Collected')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Order $record): bool => $record->payment_method === 'cod' && $record->payment_status->canTransitionTo(PaymentStatus::CodCollected))
                    ->form(fn (Order $record): array => [
                        TextInput::make('amount_tendered')
                            ->label('Cash Amount Tendered')
                            ->numeric()
                            ->prefix('₱')
                            ->default((float) $record->grand_total)
                            ->minValue((float) $record->grand_total)
                            ->required(),
                        Textarea::make('notes')->label('Remittance / Collection Reference')->rows(2),
                    ])
                    ->action(function (Order $record, array $data): void {
                        app(OrderService::class)->markCodCollected(
                            $record,
                            $data['notes'] ?? null,
                            null,
                            isset($data['amount_tendered']) ? (float) $data['amount_tendered'] : null,
                        );
                        Notification::make()->title('COD collection and change recorded')->success()->send();
                    }),
                Action::make('verifyManualPayment')
                    ->label('Verify Payment')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Order $record): bool => in_array($record->payment_method, ['gcash', 'bank_transfer'], true) && $record->payment_status->canTransitionTo(PaymentStatus::Paid))
                    ->form(fn (Order $record): array => [
                        TextInput::make('gateway_reference')
                            ->label('Payment Reference #')
                            ->default($record->latestPayment?->gateway_reference)
                            ->required()
                            ->maxLength(120),
                        TextInput::make('amount_tendered')
                            ->label('Amount Received')
                            ->numeric()
                            ->prefix('₱')
                            ->default((float) $record->grand_total)
                            ->minValue((float) $record->grand_total)
                            ->required(),
                        Textarea::make('notes')->label('Verification Notes')->rows(2),
                    ])
                    ->action(function (Order $record, array $data): void {
                        app(OrderService::class)->verifyManualPayment(
                            $record,
                            $data['gateway_reference'],
                            isset($data['amount_tendered']) ? (float) $data['amount_tendered'] : null,
                            $data['notes'] ?? null,
                        );
                        Notification::make()->title('Payment verified and order confirmed')->success()->send();
                    }),
                Action::make('cancel')
                    ->label('Cancel')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Order $record): bool => $record->order_status->canTransitionTo(OrderStatus::Cancelled))
                    ->form([
                        Textarea::make('notes')->label('Cancellation Reason')->required()->rows(2),
                    ])
                    ->action(function (Order $record, array $data): void {
                        app(OrderService::class)->transitionStatus($record, OrderStatus::Cancelled, $data['notes']);
                        Notification::make()->title('Order cancelled and stock released')->warning()->send();
                    }),
            ]);
    }
}
