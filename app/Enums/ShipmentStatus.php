<?php

namespace App\Enums;

enum ShipmentStatus: string
{
    case AwaitingShipment = 'awaiting_shipment';
    case ReadyForPickup = 'ready_for_pickup';
    case PickedUp = 'picked_up';
    case InTransit = 'in_transit';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case DeliveryFailed = 'delivery_failed';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingShipment => 'Awaiting Shipment',
            self::ReadyForPickup => 'Ready for Pickup',
            self::PickedUp => 'Picked Up',
            self::InTransit => 'In Transit',
            self::OutForDelivery => 'Out for Delivery',
            self::Delivered => 'Delivered',
            self::DeliveryFailed => 'Delivery Failed',
            self::Returned => 'Returned',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::AwaitingShipment => [self::ReadyForPickup, self::PickedUp],
            self::ReadyForPickup => [self::PickedUp, self::InTransit],
            self::PickedUp => [self::InTransit, self::OutForDelivery],
            self::InTransit => [self::OutForDelivery, self::Delivered, self::DeliveryFailed],
            self::OutForDelivery => [self::Delivered, self::DeliveryFailed],
            self::DeliveryFailed => [self::OutForDelivery, self::Returned],
            self::Delivered => [self::Returned],
            self::Returned => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
