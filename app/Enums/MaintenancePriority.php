<?php

declare(strict_types=1);

namespace App\Enums;

enum MaintenancePriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case Urgent = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Normal => 'Normal',
            self::Urgent => 'Urgent',
        };
    }

    /** Short guidance shown next to each choice on the request form. */
    public function hint(): string
    {
        return match ($this) {
            self::Low => 'Can wait a few days, like a loose cabinet handle.',
            self::Normal => 'Needs fixing soon, like a light that won’t turn on.',
            self::Urgent => 'Needs attention today, like a leak, no water or a broken lock.',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Low => 'neutral',
            self::Normal => 'neutral',
            self::Urgent => 'danger',
        };
    }
}
