<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A room's derived state on the room board. Never stored.
 */
enum Occupancy: string
{
    case Vacancy = 'vacancy';
    case Full = 'full';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Vacancy => 'Has vacancy',
            self::Full => 'Full',
            self::Closed => 'Closed',
        };
    }

    /** Tone for <x-status-badge>. */
    public function tone(): string
    {
        return match ($this) {
            self::Vacancy => 'success',
            self::Full => 'gold',
            self::Closed => 'neutral',
        };
    }
}
