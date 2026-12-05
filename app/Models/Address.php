<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'label',
        'recipient_name',
        'phone',
        'region',
        'province',
        'city_or_municipality',
        'barangay',
        'street_address',
        'postal_code',
        'address_notes',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function toSnapshot(): array
    {
        return [
            'recipient_name' => $this->recipient_name,
            'phone' => $this->phone,
            'region' => $this->region,
            'province' => $this->province,
            'city_or_municipality' => $this->city_or_municipality,
            'barangay' => $this->barangay,
            'street_address' => $this->street_address,
            'postal_code' => $this->postal_code,
            'address_notes' => $this->address_notes,
        ];
    }
}
