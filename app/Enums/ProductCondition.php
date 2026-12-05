<?php

namespace App\Enums;

enum ProductCondition: string
{
    case Excellent = 'excellent';
    case Good = 'good';
    case Fair = 'fair';

    public function label(): string
    {
        return match ($this) {
            self::Excellent => 'Excellent (Like New)',
            self::Good => 'Good (Minimal Wear)',
            self::Fair => 'Fair (Visible Wear)',
        };
    }
}
