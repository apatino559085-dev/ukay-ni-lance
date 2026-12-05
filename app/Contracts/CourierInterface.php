<?php

namespace App\Contracts;

interface CourierInterface
{
    public function name(): string;

    public function supportsCod(string $region, string $province): bool;

    public function calculateRate(string $region, float $subtotal): float;
}
