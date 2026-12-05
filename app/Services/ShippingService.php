<?php

namespace App\Services;

use App\Contracts\CourierInterface;
use App\Models\Setting;
use App\Models\ShippingZone;
use Illuminate\Database\Eloquent\Collection;

class ShippingService implements CourierInterface
{
    public function name(): string
    {
        return 'Standard Philippine Nationwide Courier';
    }

    public function activeZones(): Collection
    {
        return ShippingZone::query()->active()->orderBy('base_rate')->get();
    }

    public function freeShippingThreshold(): float
    {
        return (float) Setting::getValue(
            'free_shipping_threshold',
            config('ukay.shipping.free_shipping_threshold', 3500)
        );
    }

    public function supportsCod(string $region, string $province = ''): bool
    {
        $zone = ShippingZone::query()
            ->active()
            ->where('region_code', $region)
            ->first();

        return $zone ? $zone->cod_supported : true;
    }

    public function calculateRate(string $region, float $subtotal): float
    {
        return $this->calculateShipping($region, $subtotal)['shipping_fee'];
    }

    /**
     * Calculate shipping fee on the server using active zone rates and free-shipping threshold.
     *
     * @return array{shipping_fee: float, free_shipping_applied: bool, threshold: float, cod_supported: bool, estimated_days: string}
     */
    public function calculateShipping(string $regionCode, float $subtotal): array
    {
        $threshold = $this->freeShippingThreshold();
        $zone = ShippingZone::query()
            ->active()
            ->where('region_code', $regionCode)
            ->first();

        $baseRate = $zone
            ? (float) $zone->base_rate
            : (float) (config("ukay.shipping.zones.{$regionCode}") ?? config('ukay.shipping.default_rate', 120));

        $freeShippingApplied = $threshold > 0 && $subtotal >= $threshold;

        return [
            'shipping_fee' => $freeShippingApplied ? 0.0 : $baseRate,
            'free_shipping_applied' => $freeShippingApplied,
            'threshold' => $threshold,
            'cod_supported' => $zone ? $zone->cod_supported : true,
            'estimated_days' => $zone?->estimated_days ?? '3–7 business days',
        ];
    }
}
