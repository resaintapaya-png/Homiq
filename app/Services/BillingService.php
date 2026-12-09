<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BillingException;
use App\Models\Bill;
use App\Models\Stay;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BillingService
{
    /** How far back and ahead the month picker reaches. */
    private const MONTHS_BACK = 11;

    private const MONTHS_AHEAD = 1;

    /**
     * Creates one bill per current stay that has no bill for the month yet.
     * Rent comes from the stay's snapshot rate. Safe to run twice.
     *
     * @return array{created: int, skipped: int}
     *
     * @throws BillingException
     */
    public function generateForMonth(CarbonImmutable $month, User $by): array
    {
        $period = $month->startOfMonth();
        $this->ensureBillableMonth($period);

        return DB::transaction(function () use ($period, $by) {
            // Current stays that had started by the end of the month.
            $stays = Stay::query()
                ->current()
                ->whereDate('move_in_date', '<=', $period->endOfMonth()->toDateString())
                ->withExists(['bills as already_billed' => fn ($q) => $q->whereDate('period', $period->toDateString())])
                ->lockForUpdate()
                ->get();

            $created = 0;

            foreach ($stays->reject->already_billed as $stay) {
                ['rent' => $rent, 'note' => $note] = $this->rentFor($stay, $period);

                $bill = Bill::create([
                    'stay_id' => $stay->id,
                    'tenant_id' => $stay->tenant_id,
                    'period' => $period->toDateString(),
                    'due_date' => $this->dueDate($period)->toDateString(),
                    'rent_amount' => $rent,
                    'total_amount' => $rent,
                    'notes' => $note,
                    'created_by' => $by->id,
                ]);
                $bill->update(['number' => self::numberFor($bill)]);
                $created++;
            }

            return ['created' => $created, 'skipped' => $stays->count() - $created];
        });
    }

    /**
     * Rent for one month of a stay: the locked-in rate, or, in the month the tenant moved in
     * after the 1st, only the days from the move-in date (rate × days stayed ÷ days in the month).
     *
     * @return array{rent: string, note: ?string}
     */
    public function rentFor(Stay $stay, CarbonImmutable $period): array
    {
        $moveIn = CarbonImmutable::parse($stay->move_in_date->toDateString());
        $rateCents = Money::cents($stay->monthly_rate);

        if (! $moveIn->isSameMonth($period) || $moveIn->day === 1) {
            return ['rent' => number_format($rateCents / 100, 2, '.', ''), 'note' => null];
        }

        $daysInMonth = $period->daysInMonth;
        $daysStayed = $daysInMonth - $moveIn->day + 1;
        $rentCents = (int) round($rateCents * $daysStayed / $daysInMonth);

        return [
            'rent' => number_format($rentCents / 100, 2, '.', ''),
            'note' => sprintf(
                'First month prorated: moved in %s, so rent covers %d of %d days at %s a month.',
                $moveIn->isoFormat('D MMMM YYYY'), $daysStayed, $daysInMonth, Money::format($rateCents / 100),
            ),
        ];
    }

    /**
     * Sets the utilities and other charges, and recalculates the total.
     * Refused once the bill has any payment.
     *
     * @param  array{electricity_amount?: mixed, water_amount?: mixed, other_amount?: mixed, other_description?: ?string, notes?: ?string}  $data
     *
     * @throws BillingException
     */
    public function updateCharges(Bill $bill, array $data): Bill
    {
        return DB::transaction(function () use ($bill, $data) {
            $bill = Bill::lockForUpdate()->findOrFail($bill->id);

            if ($bill->payments()->exists()) {
                throw new BillingException("{$bill->number} already has payments, so its charges can’t be changed.");
            }

            $charges = [
                'electricity_amount' => $data['electricity_amount'] ?? 0,
                'water_amount' => $data['water_amount'] ?? 0,
                'other_amount' => $data['other_amount'] ?? 0,
            ];

            $bill->update([
                ...$charges,
                'other_description' => Money::cents($charges['other_amount']) > 0 ? ($data['other_description'] ?? null) : null,
                'notes' => $data['notes'] ?? null,
                'total_amount' => self::total($bill->rent_amount, ...array_values($charges)),
            ]);

            return $bill;
        });
    }

    /**
     * Months the billing page offers, newest first: next month back to 11 months ago.
     *
     * @return Collection<int, CarbonImmutable>
     */
    public function months(): Collection
    {
        $current = CarbonImmutable::today()->startOfMonth();

        return collect(range(self::MONTHS_AHEAD, -self::MONTHS_BACK))
            ->map(fn (int $offset) => $current->addMonths($offset));
    }

    /**
     * Totals for one month's bills, plus how many current stays still need a bill.
     * Grouped in PHP: a month has at most a few dozen bills.
     *
     * @return array{count: int, billed: int, collected: int, outstanding: int, overdue: int, unbilled: int}
     */
    public function monthSummary(CarbonImmutable $month): array
    {
        $period = $month->startOfMonth();
        $bills = Bill::query()->forPeriod($period)->withPaid()->get();

        return [
            'count' => $bills->count(),
            'billed' => $bills->sum(fn (Bill $b) => Money::cents($b->total_amount)),
            'collected' => $bills->sum(fn (Bill $b) => $b->paidCents()),
            'outstanding' => $bills->sum(fn (Bill $b) => $b->balanceCents()),
            'overdue' => $bills->filter(fn (Bill $b) => $b->isOverdue())->count(),
            'unbilled' => Stay::query()->current()
                ->whereDate('move_in_date', '<=', $period->endOfMonth()->toDateString())
                ->whereDoesntHave('bills', fn ($q) => $q->whereDate('period', $period->toDateString()))
                ->count(),
        ];
    }

    public function dueDate(CarbonImmutable $period): CarbonImmutable
    {
        $day = min((int) config('homiq.bill_due_day'), $period->daysInMonth);

        return $period->startOfMonth()->day($day);
    }

    public static function numberFor(Bill $bill): string
    {
        return sprintf('INV-%06d', $bill->id);
    }

    /** Rent + electricity + water + other, exact to the centavo. */
    public static function total(mixed ...$amounts): string
    {
        $cents = array_sum(array_map(fn ($a) => Money::cents($a), $amounts));

        return number_format($cents / 100, 2, '.', '');
    }

    private function ensureBillableMonth(CarbonImmutable $period): void
    {
        $latest = CarbonImmutable::today()->startOfMonth()->addMonths(self::MONTHS_AHEAD);

        if ($period->gt($latest)) {
            throw new BillingException("Bills can be generated up to {$latest->isoFormat('MMMM YYYY')}.");
        }
    }
}
