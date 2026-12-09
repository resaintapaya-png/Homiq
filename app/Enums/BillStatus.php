<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Derived from payments, never stored. Overdue = not fully paid and past the due date.
 */
enum BillStatus: string
{
    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';
    case Overdue = 'overdue';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Unpaid',
            self::Partial => 'Partly paid',
            self::Paid => 'Paid',
            self::Overdue => 'Overdue',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Unpaid => 'neutral',
            self::Partial => 'warning',
            self::Paid => 'success',
            self::Overdue => 'danger',
        };
    }
}
