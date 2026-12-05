<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Staff = 'staff';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Staff => 'Store Staff',
            self::Customer => 'Customer',
        };
    }

    public function canAccessAdmin(): bool
    {
        return in_array($this, [self::Admin, self::Staff], true);
    }
}
