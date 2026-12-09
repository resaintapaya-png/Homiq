<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Staff = 'staff';
    case Tenant = 'tenant';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Staff => 'Staff',
            self::Tenant => 'Tenant',
        };
    }

    /**
     * The named route each role lands on after signing in.
     */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin, self::Staff => 'dashboard',
            self::Tenant => 'portal.home',
        };
    }

    /**
     * The URL path prefix that belongs to this role's area.
     */
    public function areaPrefix(): string
    {
        return match ($this) {
            self::Admin, self::Staff => '/dashboard',
            self::Tenant => '/portal',
        };
    }
}
