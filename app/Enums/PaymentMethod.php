<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case GCash = 'gcash';
    case BankTransfer = 'bank_transfer';
    case DepositApplied = 'deposit_applied'; // recorded by move-out, never chosen in the payment form

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::GCash => 'GCash',
            self::BankTransfer => 'Bank transfer',
            self::DepositApplied => 'Deposit applied',
        };
    }

    /**
     * Methods staff can pick when recording a payment.
     *
     * @return list<self>
     */
    public static function formOptions(): array
    {
        return [self::Cash, self::GCash, self::BankTransfer];
    }
}
