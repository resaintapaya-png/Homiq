<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A tenant's derived standing, from their stays. Never stored.
 */
enum TenancyStatus: string
{
    case Current = 'current';
    case Former = 'former';
    case NotMovedIn = 'not_moved_in';

    public function label(): string
    {
        return match ($this) {
            self::Current => 'Current',
            self::Former => 'Former',
            self::NotMovedIn => 'Not moved in',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Current => 'success',
            self::Former => 'neutral',
            self::NotMovedIn => 'gold',
        };
    }
}
