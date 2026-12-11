<?php

namespace App\Enums;

enum UserRole: string
{
    case Administrator = 'administrator';
    case Customer = 'customer';

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Administrator => 'admin.dashboard',
            self::Customer => 'customer.dashboard',
        };
    }
}
