<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'payment_gateway',
        'payment_method',
        'gateway_reference',
        'amount',
        'amount_tendered',
        'change_amount',
        'currency',
        'status',
        'paid_at',
        'gateway_metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'amount_tendered' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'status' => PaymentStatus::class,
            'paid_at' => 'datetime',
            'gateway_metadata' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function methodLabel(): string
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
