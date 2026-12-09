<?php

declare(strict_types=1);

namespace App\Queries;

use App\Models\Bill;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Stay;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Every number on the dashboard, computed from the data (never constants).
 *
 * Month buckets are grouped in PHP collections rather than SQL date functions:
 * a boarding house has at most a few thousand rows a year, and this keeps the
 * queries plain Eloquent that run the same on MySQL and SQLite.
 * Amounts are integer centavos; the view formats them.
 */
class DashboardMetrics
{
    private CarbonImmutable $today;

    public function __construct(?CarbonImmutable $today = null)
    {
        $this->today = $today ?? CarbonImmutable::today();
    }

    /**
     * @return array{occupancy_rate: float|null, occupied_beds: int, open_beds: int, vacant_beds: int, current_tenants: int,
     *     billed_this_month: int, collected_this_month: int, outstanding: int, overdue_bills: int, open_requests: int}
     */
    public function kpis(): array
    {
        $openRooms = Room::query()->open()->withOccupancy()->get();
        $openBeds = (int) $openRooms->sum('capacity');
        $occupied = (int) $openRooms->sum('occupied_beds');
        $month = $this->today->startOfMonth();

        $outstanding = Bill::query()->outstanding()->withPaid()->get();

        return [
            'occupancy_rate' => $openBeds > 0 ? round($occupied / $openBeds * 100, 1) : null,
            'occupied_beds' => $occupied,
            'open_beds' => $openBeds,
            'vacant_beds' => max(0, $openBeds - $occupied),
            'current_tenants' => Stay::query()->current()->count(),
            'billed_this_month' => $this->cents(Bill::query()->forPeriod($month)->sum('total_amount')),
            'collected_this_month' => $this->cents(Payment::query()->received()->paidBetween($month, $this->today)->sum('amount')),
            'outstanding' => $outstanding->sum(fn (Bill $bill) => $bill->balanceCents()),
            'overdue_bills' => $outstanding->filter(fn (Bill $bill) => $bill->isOverdue())->count(),
            'open_requests' => MaintenanceRequest::query()->unresolved()->count(),
        ];
    }

    /**
     * Payments received per month, oldest month first.
     *
     * @return list<array{month: string, label: string, collected: int}>
     */
    public function collectionsByMonth(int $months = 12): array
    {
        $collected = $this->paymentsByMonth($months);

        return $this->months($months)->map(fn (CarbonImmutable $m) => [
            'month' => $m->format('Y-m'),
            'label' => $m->isoFormat('MMM YYYY'),
            'collected' => $collected[$m->format('Y-m')] ?? 0,
        ])->all();
    }

    /**
     * What was billed for each month next to what was received in that month.
     *
     * @return list<array{month: string, label: string, billed: int, collected: int}>
     */
    public function billedVsCollected(int $months = 6): array
    {
        $from = $this->today->startOfMonth()->subMonths($months - 1);
        $billed = Bill::query()->periodBetween($from, $this->today)->get(['period', 'total_amount'])
            ->groupBy(fn (Bill $bill) => $bill->period->format('Y-m'))
            ->map(fn (Collection $bills) => $bills->sum(fn (Bill $bill) => Money::cents($bill->total_amount)));
        $collected = $this->paymentsByMonth($months);

        return $this->months($months)->map(fn (CarbonImmutable $m) => [
            'month' => $m->format('Y-m'),
            'label' => $m->isoFormat('MMM YYYY'),
            'billed' => $billed[$m->format('Y-m')] ?? 0,
            'collected' => $collected[$m->format('Y-m')] ?? 0,
        ])->all();
    }

    /**
     * Occupancy rate per month, from stays: beds taken at the end of each month
     * (today for the current month) over the beds in rooms open today.
     * Room capacity history isn't kept, so past months use today's open beds.
     *
     * @return list<array{month: string, label: string, rate: float|null, occupied: int}>
     */
    public function occupancyByMonth(int $months = 12): array
    {
        $from = $this->today->startOfMonth()->subMonths($months - 1);
        $stays = Stay::query()->overlapping($from, $this->today)->get(['move_in_date', 'move_out_date']);
        $beds = (int) Room::query()->open()->sum('capacity');

        return $this->months($months)->map(function (CarbonImmutable $m) use ($stays, $beds) {
            $on = $m->endOfMonth()->startOfDay()->min($this->today);
            $occupied = $stays->filter(fn (Stay $stay) => $stay->move_in_date->lte($on)
                && ($stay->move_out_date === null || $stay->move_out_date->gt($on)))->count();

            return [
                'month' => $m->format('Y-m'),
                'label' => $m->isoFormat('MMM YYYY'),
                'rate' => $beds > 0 ? round(min($occupied, $beds) / $beds * 100, 1) : null,
                'occupied' => $occupied,
            ];
        })->all();
    }

    /**
     * Unpaid balances by how late they are.
     *
     * @return list<array{key: string, label: string, amount: int, bills: int}>
     */
    public function outstandingByAge(): array
    {
        $buckets = [
            'current' => ['label' => 'Not yet due', 'amount' => 0, 'bills' => 0],
            '1_30' => ['label' => '1–30 days overdue', 'amount' => 0, 'bills' => 0],
            '31_60' => ['label' => '31–60 days overdue', 'amount' => 0, 'bills' => 0],
            '60_plus' => ['label' => 'Over 60 days overdue', 'amount' => 0, 'bills' => 0],
        ];

        foreach (Bill::query()->outstanding()->withPaid()->get(['id', 'due_date', 'total_amount']) as $bill) {
            $late = (int) $bill->due_date->diffInDays($this->today, false);
            $key = match (true) {
                $late <= 0 => 'current',
                $late <= 30 => '1_30',
                $late <= 60 => '31_60',
                default => '60_plus',
            };
            $buckets[$key]['amount'] += $bill->balanceCents();
            $buckets[$key]['bills']++;
        }

        return collect($buckets)->map(fn (array $b, string $key) => ['key' => $key] + $b)->values()->all();
    }

    /** @return Collection<int, Bill> */
    public function overdueBills(int $limit = 6): Collection
    {
        return Bill::query()->overdue()->withPaid()->with(['tenant', 'stay.room'])
            ->orderBy('due_date')->orderBy('id')->limit($limit)->get();
    }

    /**
     * Move-ins and move-outs in the last few weeks, newest first.
     *
     * @return Collection<int, array{type: string, date: CarbonImmutable, stay: Stay}>
     */
    public function recentMoves(int $days = 30, int $limit = 8): Collection
    {
        $since = $this->today->subDays($days);
        $stays = Stay::query()->with(['tenant', 'room'])
            ->where(fn ($q) => $q->whereDate('move_in_date', '>=', $since->toDateString())
                ->orWhereDate('move_out_date', '>=', $since->toDateString()))
            ->get();

        return $stays->flatMap(function (Stay $stay) use ($since) {
            $events = [];
            if ($stay->move_in_date->gte($since)) {
                $events[] = ['type' => 'in', 'date' => $stay->move_in_date->toImmutable(), 'stay' => $stay];
            }
            if ($stay->move_out_date?->gte($since)) {
                $events[] = ['type' => 'out', 'date' => $stay->move_out_date->toImmutable(), 'stay' => $stay];
            }

            return $events;
        })->sortByDesc(fn (array $e) => $e['date']->toDateString().($e['type'] === 'out' ? '1' : '0'))
            ->take($limit)->values();
    }

    /** @return Collection<int, MaintenanceRequest> */
    public function openRequests(int $limit = 5): Collection
    {
        return MaintenanceRequest::query()->unresolved()->with(['room', 'tenant', 'creator'])
            ->urgentFirst()->limit($limit)->get();
    }

    /** @return Collection<int, Room> */
    public function roomBoard(): Collection
    {
        return Room::query()->ordered()->withOccupancy()->get();
    }

    /** @return array<string, int> centavos received per Y-m over the last N months (deposits applied excluded) */
    private function paymentsByMonth(int $months): array
    {
        $from = $this->today->startOfMonth()->subMonths($months - 1);

        return Payment::query()->received()->paidBetween($from, $this->today)->get(['paid_at', 'amount'])
            ->groupBy(fn (Payment $p) => $p->paid_at->format('Y-m'))
            ->map(fn (Collection $payments) => $payments->sum(fn (Payment $p) => Money::cents($p->amount)))
            ->all();
    }

    /** @return Collection<int, CarbonImmutable> the last N months, oldest first */
    private function months(int $count): Collection
    {
        $current = $this->today->startOfMonth();

        return collect(range($count - 1, 0))->map(fn (int $back) => $current->subMonths($back));
    }

    private function cents(mixed $amount): int
    {
        return Money::cents($amount ?? 0);
    }
}
