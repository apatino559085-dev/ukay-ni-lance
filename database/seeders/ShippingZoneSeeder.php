<?php

namespace Database\Seeders;

use App\Models\ShippingZone;
use Illuminate\Database\Seeder;

class ShippingZoneSeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            [
                'name' => 'Metro Manila (NCR)',
                'region_code' => 'NCR',
                'base_rate' => 95.00,
                'cod_supported' => true,
                'estimated_days' => '1–3 business days',
                'is_active' => true,
            ],
            [
                'name' => 'Luzon (Outside NCR)',
                'region_code' => 'Luzon',
                'base_rate' => 120.00,
                'cod_supported' => true,
                'estimated_days' => '2–5 business days',
                'is_active' => true,
            ],
            [
                'name' => 'Visayas',
                'region_code' => 'Visayas',
                'base_rate' => 160.00,
                'cod_supported' => true,
                'estimated_days' => '4–7 business days',
                'is_active' => true,
            ],
            [
                'name' => 'Mindanao',
                'region_code' => 'Mindanao',
                'base_rate' => 180.00,
                'cod_supported' => true,
                'estimated_days' => '5–9 business days',
                'is_active' => true,
            ],
        ];

        foreach ($zones as $zone) {
            ShippingZone::query()->updateOrCreate(
                ['region_code' => $zone['region_code']],
                $zone
            );
        }
    }
}
