<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShipmentStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label('Edit Notes'),
            Action::make('confirm')
                ->label('Confirm Order')
                ->color('info')
                ->requiresConfirmation()
                ->visible(fn (Order $record): bool => $record->order_status->canTransitionTo(OrderStatus::Confirmed))
                ->action(function (Order $record): void {
                    app(OrderService::class)->transitionStatus($record, OrderStatus::Confirmed, 'Confirmed by admin');
                    Notification::make()->title('Order confirmed')->success()->send();
                    $this->refreshFormData(['order_status', 'payment_status']);
                }),
            Action::make('process')
                ->label('Mark Processing')
                ->color('info')
                ->visible(fn (Order $record): bool => $record->order_status->canTransitionTo(OrderStatus::Processing))
                ->action(function (Order $record): void {
                    app(OrderService::class)->transitionStatus($record, OrderStatus::Processing, 'Marked as processing');
                    Notification::make()->title('Order marked processing')->success()->send();
                }),
            Action::make('ship')
                ->label('Ship Order')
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
                    TextInput::make('tracking_number')->required()->maxLength(120),
                    Textarea::make('notes')->rows(2),
                ])
                ->action(function (Order $record, array $data): void {
                    app(OrderService::class)->recordShipmentAndShip(
                        $record,
                        $data['courier_name'],
                        $data['tracking_number'],
                        $data['notes'] ?? null,
                    );
                    Notification::make()->title('Order shipped')->success()->send();
                }),
            Action::make('deliver')
                ->label('Mark Delivered')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (Order $record): bool => $record->order_status->canTransitionTo(OrderStatus::Delivered))
                ->action(function (Order $record): void {
                    app(OrderService::class)->transitionStatus($record, OrderStatus::Delivered, 'Delivered to customer');
                    Notification::make()->title('Order marked delivered')->success()->send();
                }),
            Action::make('updateShipmentStatus')
                ->label('Update Shipment')
                ->color('primary')
                ->visible(fn (Order $record): bool => $record->shipment !== null && $record->shipment->shipment_status->allowedTransitions() !== [])
                ->form(fn (Order $record): array => [
                    Select::make('shipment_status')
                        ->label('New Shipment Status')
                        ->options(collect($record->shipment?->shipment_status->allowedTransitions() ?? [])->mapWithKeys(fn (ShipmentStatus $s) => [$s->value => $s->label()])->all())
                        ->required(),
                    Textarea::make('notes')->label('Delivery Update Notes')->rows(2),
                ])
                ->action(function (Order $record, array $data): void {
                    app(OrderService::class)->updateShipmentStatus(
                        $record,
                        ShipmentStatus::from($data['shipment_status']),
                        $data['notes'] ?? null,
                    );
                    Notification::make()->title('Shipment status updated')->success()->send();
                }),
            Action::make('failDelivery')
                ->label('Failed Delivery')
                ->color('danger')
                ->visible(fn (Order $record): bool => $record->order_status->canTransitionTo(OrderStatus::FailedDelivery))
                ->form([
                    Textarea::make('notes')->label('Failure Reason')->required()->rows(2),
                ])
                ->action(function (Order $record, array $data): void {
                    app(OrderService::class)->transitionStatus($record, OrderStatus::FailedDelivery, $data['notes']);
                    Notification::make()->title('Failed delivery recorded')->warning()->send();
                }),
            Action::make('markReturned')
                ->label('Mark Returned')
                ->color('gray')
                ->requiresConfirmation()
                ->visible(fn (Order $record): bool => $record->order_status->canTransitionTo(OrderStatus::Returned))
                ->form([
                    Textarea::make('notes')->label('Return Reason')->required()->rows(2),
                ])
                ->action(function (Order $record, array $data): void {
                    app(OrderService::class)->transitionStatus($record, OrderStatus::Returned, $data['notes']);
                    Notification::make()->title('Return recorded and stock restored')->warning()->send();
                }),
            Action::make('collectCod')
                ->label('Mark COD Collected')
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
                    Textarea::make('notes')->label('Collection / Remittance Reference')->rows(2),
                ])
                ->action(function (Order $record, array $data): void {
                    app(OrderService::class)->markCodCollected(
                        $record,
                        $data['notes'] ?? null,
                        null,
                        isset($data['amount_tendered']) ? (float) $data['amount_tendered'] : null,
                    );
                    Notification::make()->title('COD collection confirmed')->success()->send();
                }),
            Action::make('verifyManualPayment')
                ->label('Verify GCash / Bank Payment')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (Order $record): bool => in_array($record->payment_method, ['gcash', 'bank_transfer'], true) && $record->payment_status->canTransitionTo(PaymentStatus::Paid))
                ->form(fn (Order $record): array => [
                    TextInput::make('gateway_reference')
                        ->label('Reference Number')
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
            Action::make('overrideShipping')
                ->label('Override Shipping')
                ->color('gray')
                ->visible(fn (Order $record): bool => ! in_array($record->order_status, [OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Cancelled, OrderStatus::Returned], true))
                ->form([
                    TextInput::make('shipping_fee')
                        ->numeric()
                        ->prefix('₱')
                        ->minValue(0)
                        ->required(),
                    Textarea::make('reason')->required()->rows(2),
                ])
                ->action(function (Order $record, array $data): void {
                    app(OrderService::class)->overrideShippingFee($record, (float) $data['shipping_fee'], $data['reason']);
                    Notification::make()->title('Shipping fee updated')->success()->send();
                }),
            Action::make('cancel')
                ->label('Cancel Order')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (Order $record): bool => $record->order_status->canTransitionTo(OrderStatus::Cancelled))
                ->form([
                    Textarea::make('notes')->label('Cancellation Reason')->required()->rows(2),
                ])
                ->action(function (Order $record, array $data): void {
                    app(OrderService::class)->transitionStatus($record, OrderStatus::Cancelled, $data['notes']);
                    Notification::make()->title('Order cancelled')->warning()->send();
                }),
        ];
    }
}
