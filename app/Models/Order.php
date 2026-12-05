<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'tracking_token',
        'user_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'shipping_address_snapshot',
        'subtotal',
        'shipping_fee',
        'discount_total',
        'grand_total',
        'payment_method',
        'payment_status',
        'order_status',
        'idempotency_key',
        'notes',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'shipping_address_snapshot' => 'array',
            'subtotal' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'payment_status' => PaymentStatus::class,
            'order_status' => OrderStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class)->latestOfMany();
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(InventoryReservation::class);
    }

    public function formattedShippingAddress(): string
    {
        $addr = $this->shipping_address_snapshot ?? [];

        return collect([
            $addr['street_address'] ?? null,
            isset($addr['barangay']) ? 'Brgy. '.$addr['barangay'] : null,
            $addr['city_or_municipality'] ?? null,
            $addr['province'] ?? null,
            $addr['region'] ?? null,
            $addr['postal_code'] ?? null,
        ])->filter()->implode(', ');
    }

    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'cod' => 'Cash on Delivery (Cash)',
            'gcash' => 'GCash',
            'bank_transfer' => 'Bank Transfer',
            'maya' => 'Maya Online Checkout',
            default => strtoupper($this->payment_method),
        };
    }
}
