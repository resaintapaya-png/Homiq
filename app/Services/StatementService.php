<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Bill;
use App\Models\Payment;
use App\Models\Tenant;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Statement of account: every bill (a charge) and payment (a credit) for one tenant,
 * oldest first, with a running balance. Used by the tenant portal and the staff reports.
 */
class StatementService
{
    /**
     * @return array{lines: Collection<int, array{date: CarbonImmutable, kind: string, reference: string, description: string, charge: int, credit: int, balance: int}>, charges: int, credits: int, balance: int}
     */
    public function forTenant(Tenant $tenant): array
    {
        $bills = $tenant->bills()->with('stay.room')->get();
        $payments = $tenant->payments()->with('bill')->get();

        $entries = $bills->map(fn (Bill $bill) => [
            'date' => $bill->period,
            'order' => 0,
            'id' => $bill->id,
            'kind' => 'bill',
            'reference' => $bill->number,
            'description' => $bill->periodLabel().' bill, room '.$bill->stay->room->code,
            'charge' => Money::cents($bill->total_amount),
            'credit' => 0,
        ])->concat($payments->map(fn (Payment $payment) => [
            'date' => $payment->paid_at,
            'order' => 1,
            'id' => $payment->id,
            'kind' => 'payment',
            'reference' => $payment->bill->number,
            'description' => 'Payment, '.$payment->method->label().($payment->reference ? ' ('.$payment->reference.')' : ''),
            'charge' => 0,
            'credit' => Money::cents($payment->amount),
        ]))->sortBy([
            fn ($a, $b) => $a['date']->toDateString() <=> $b['date']->toDateString(),
            fn ($a, $b) => $a['order'] <=> $b['order'],
            fn ($a, $b) => $a['id'] <=> $b['id'],
        ])->values();

        $running = 0;
        $lines = $entries->map(function (array $entry) use (&$running) {
            $running += $entry['charge'] - $entry['credit'];
            unset($entry['order'], $entry['id']);

            return $entry + ['balance' => $running];
        });

        return [
            'lines' => $lines,
            'charges' => $lines->sum('charge'),
            'credits' => $lines->sum('credit'),
            'balance' => $running,
        ];
    }
}
