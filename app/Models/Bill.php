<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BillStatus;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Database\Factories\BillFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bill extends Model
{
    /** @use HasFactory<BillFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'number',
        'stay_id',
        'tenant_id',
        'period',
        'due_date',
        'rent_amount',
        'electricity_amount',
        'water_amount',
        'other_amount',
        'other_description',
        'total_amount',
        'notes',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period' => 'immutable_date',
            'due_date' => 'immutable_date',
            'rent_amount' => 'decimal:2',
            'electricity_amount' => 'decimal:2',
            'water_amount' => 'decimal:2',
            'other_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Stay, $this> */
    public function stay(): BelongsTo
    {
        return $this->belongsTo(Stay::class);
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // ---------------------------------------------------------------- scopes

    /**
     * Adds `paid_amount` (sum of payments) to each bill.
     *
     * @param  Builder<Bill>  $query
     */
    public function scopeWithPaid(Builder $query): void
    {
        $query->withSum('payments as paid_amount', 'amount');
    }

    /**
     * Bills for the months from one period to another (inclusive).
     *
     * @param  Builder<Bill>  $query
     */
    public function scopePeriodBetween(Builder $query, CarbonImmutable $from, CarbonImmutable $to): void
    {
        $query->whereDate('period', '>=', $from->startOfMonth()->toDateString())
            ->whereDate('period', '<=', $to->startOfMonth()->toDateString());
    }

    /** @param Builder<Bill> $query */
    public function scopeForPeriod(Builder $query, CarbonImmutable $period): void
    {
        $query->whereDate('period', $period->startOfMonth()->toDateString());
    }

    /**
     * Bills with something left to pay.
     *
     * @param  Builder<Bill>  $query
     */
    public function scopeOutstanding(Builder $query): void
    {
        $query->where('total_amount', '>', self::paidSum());
    }

    /** @param Builder<Bill> $query */
    public function scopePaid(Builder $query): void
    {
        $query->where('total_amount', '<=', self::paidSum());
    }

    /**
     * Outstanding with no payments at all.
     *
     * @param  Builder<Bill>  $query
     */
    public function scopeUnpaid(Builder $query): void
    {
        $query->outstanding()->whereDoesntHave('payments');
    }

    /**
     * Outstanding with at least one payment.
     *
     * @param  Builder<Bill>  $query
     */
    public function scopePartial(Builder $query): void
    {
        $query->outstanding()->whereHas('payments');
    }

    /** @param Builder<Bill> $query */
    public function scopeOverdue(Builder $query): void
    {
        $query->outstanding()->whereDate('due_date', '<', CarbonImmutable::today()->toDateString());
    }

    /** @param Builder<Bill> $query */
    public function scopeNewestFirst(Builder $query): void
    {
        $query->orderByDesc('period')->orderByDesc('id');
    }

    /**
     * Applies the billing list filters from the query string.
     *
     * @param  Builder<Bill>  $query
     * @param  array{period?: ?string, status?: ?string, search?: ?string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $period = $filters['period'] ?? null;

        if (is_string($period) && preg_match('/^\d{4}-\d{2}$/', $period)) {
            $query->forPeriod(CarbonImmutable::createFromFormat('!Y-m', $period));
        }

        match ($filters['status'] ?? null) {
            BillStatus::Unpaid->value => $query->unpaid(),
            BillStatus::Partial->value => $query->partial(),
            BillStatus::Paid->value => $query->paid(),
            BillStatus::Overdue->value => $query->overdue(),
            default => null,
        };

        $term = trim((string) ($filters['search'] ?? ''));

        if ($term !== '') {
            $query->where(function (Builder $query) use ($term) {
                $query->where('number', 'like', "%{$term}%")
                    ->orWhereHas('tenant', fn (Builder $q) => $q->where('full_name', 'like', "%{$term}%"));
            });
        }
    }

    /**
     * Correlated sum of a bill's payments, rounded to centavos.
     * Comparing a column with an aggregate needs a raw SUM; ROUND/COALESCE are
     * portable across MySQL and SQLite, and rounding avoids SQLite float drift.
     *
     * @return Builder<Payment>
     */
    protected static function paidSum(): Builder
    {
        return Payment::query()
            ->selectRaw('round(coalesce(sum(amount), 0), 2)')
            ->whereColumn('payments.bill_id', 'bills.id');
    }

    // ---------------------------------------------------------------- derived

    public function paidCents(): int
    {
        return Money::cents($this->paid_amount ?? $this->payments()->sum('amount'));
    }

    public function balanceCents(): int
    {
        return max(0, Money::cents($this->total_amount) - $this->paidCents());
    }

    /** Balance as a decimal string, e.g. "1250.00". */
    public function balance(): string
    {
        return number_format($this->balanceCents() / 100, 2, '.', '');
    }

    public function paidAmount(): string
    {
        return number_format($this->paidCents() / 100, 2, '.', '');
    }

    public function isOverdue(): bool
    {
        return $this->balanceCents() > 0 && $this->due_date->lt(CarbonImmutable::today());
    }

    /** Paid, partly paid or unpaid, from payments alone. */
    public function paymentStatus(): BillStatus
    {
        return match (true) {
            $this->balanceCents() === 0 => BillStatus::Paid,
            $this->paidCents() > 0 => BillStatus::Partial,
            default => BillStatus::Unpaid,
        };
    }

    /** What the badge shows: Overdue wins over Unpaid and Partly paid. */
    public function status(): BillStatus
    {
        return $this->isOverdue() ? BillStatus::Overdue : $this->paymentStatus();
    }

    /** A bill with any payment is locked so statements stay honest. */
    public function isLocked(): bool
    {
        return $this->paidCents() > 0 || ($this->payments_count ?? 0) > 0;
    }

    public function periodLabel(): string
    {
        return $this->period->isoFormat('MMMM YYYY');
    }
}
