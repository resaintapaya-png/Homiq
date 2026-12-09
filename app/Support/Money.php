<?php

declare(strict_types=1);

namespace App\Support;

final class Money
{
    /**
     * Format an amount as Philippine pesos, e.g. ₱3,500.00.
     */
    public static function format(string|int|float|null $amount): string
    {
        $value = (float) ($amount ?? 0);
        $sign = $value < 0 ? '−' : '';

        return $sign.config('homiq.currency_symbol').number_format(abs($value), 2);
    }

    /**
     * Whole centavos, for exact comparisons and sums (decimal strings in, integer out).
     */
    public static function cents(string|int|float|null $amount): int
    {
        return (int) round((float) ($amount ?? 0) * 100);
    }
}
