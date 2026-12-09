<?php

declare(strict_types=1);

namespace App\Enums;

enum MaintenanceStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In progress',
            self::Resolved => 'Resolved',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::InProgress => 'gold',
            self::Resolved => 'success',
        };
    }

    /** Status only moves forward: open → in progress → resolved (a quick fix may go straight to resolved). */
    public function canMoveTo(self $next): bool
    {
        return match ($this) {
            self::Open => $next !== self::Open,
            self::InProgress => $next === self::Resolved,
            self::Resolved => false,
        };
    }
}
