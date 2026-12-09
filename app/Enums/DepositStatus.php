<?php

declare(strict_types=1);

namespace App\Enums;

enum DepositStatus: string
{
    case Held = 'held';
    case Refunded = 'refunded';
    case Applied = 'applied';
    case Transferred = 'transferred'; // carried over to the next stay on a room transfer

    public function label(): string
    {
        return match ($this) {
            self::Held => 'Held',
            self::Refunded => 'Refunded',
            self::Applied => 'Applied to balance',
            self::Transferred => 'Carried to next room',
        };
    }

    /**
     * Outcomes staff can choose when a tenant moves out.
     *
     * @return list<self>
     */
    public static function moveOutOptions(): array
    {
        return [self::Refunded, self::Applied, self::Held];
    }
}
