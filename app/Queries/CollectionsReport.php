<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Money received in a date range, grouped by day and by method, with totals.
 * Deposits applied at move-out aren't money received; they're totalled separately.
 * Grouped in PHP: a range is capped at a year, a few hundred payments at most.
 */
class CollectionsReport
{
    /**
     * @return array{days: Collection<int, array{date: CarbonImmutable, methods: array<string, int>, total: int, count: int}>,
     *     methods: list<PaymentMethod>, totals: array<string, int>, total: int, count: int, deposits_applied: int}
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $payments = Payment::query()->received()->paidBetween($from, $to)->get(['id', 'paid_at', 'method', 'amount']);
        $depositsApplied = Money::cents(Payment::query()->paidBetween($from, $to)
            ->where('method', PaymentMethod::DepositApplied->value)->sum('amount'));

        // Only methods that appear in the range get a column.
        $methods = collect(PaymentMethod::cases())
            ->filter(fn (PaymentMethod $m) => $payments->contains(fn (Payment $p) => $p->method === $m))
            ->values()->all();

        $days = $payments->groupBy(fn (Payment $p) => $p->paid_at->toDateString())
            ->sortKeys()
            ->map(function (Collection $dayPayments, string $date) use ($methods) {
                $byMethod = [];
                foreach ($methods as $method) {
                    $byMethod[$method->value] = $dayPayments->filter(fn (Payment $p) => $p->method === $method)
                        ->sum(fn (Payment $p) => Money::cents($p->amount));
                }

                return [
                    'date' => CarbonImmutable::parse($date),
                    'methods' => $byMethod,
                    'total' => array_sum($byMethod),
                    'count' => $dayPayments->count(),
                ];
            })->values();

        $totals = [];
        foreach ($methods as $method) {
            $totals[$method->value] = $days->sum(fn (array $day) => $day['methods'][$method->value]);
        }

        return [
            'days' => $days,
            'methods' => $methods,
            'totals' => $totals,
            'total' => array_sum($totals),
            'count' => $payments->count(),
            'deposits_applied' => $depositsApplied,
        ];
    }
}
