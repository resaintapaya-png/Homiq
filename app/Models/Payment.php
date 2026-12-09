<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentMethod;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'bill_id',
        'amount',
        'method',
        'paid_at',
        'reference',
        'received_by',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'method' => PaymentMethod::class,
            'paid_at' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<Bill, $this> */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    /** @return BelongsTo<User, $this> */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * Payments received between two dates (inclusive).
     *
     * @param  Builder<Payment>  $query
     */
    public function scopePaidBetween(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->whereDate('paid_at', '>=', $from->toDateString())
            ->whereDate('paid_at', '<=', $to->toDateString());
    }

    /**
     * Money actually received (cash, GCash, bank). Excludes deposits applied at move-out,
     * which settle bills without new money coming in.
     *
     * @param  Builder<Payment>  $query
     */
    public function scopeReceived(Builder $query): void
    {
        $query->where('method', '!=', PaymentMethod::DepositApplied->value);
    }

    /** @param Builder<Payment> $query */
    public function scopeNewestFirst(Builder $query): void
    {
        // Qualified, so it also works through Tenant::payments() (joined with bills).
        $query->orderByDesc($query->qualifyColumn('paid_at'))->orderByDesc($query->qualifyColumn('id'));
    }

    /**
     * Applies the payments list filters from the query string.
     *
     * @param  Builder<Payment>  $query
     * @param  array{from?: ?string, to?: ?string, method?: ?string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
            $value = $filters[$key] ?? null;

            if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                $query->whereDate('paid_at', $operator, CarbonImmutable::parse($value)->toDateString());
            }
        }

        if ($method = PaymentMethod::tryFrom((string) ($filters['method'] ?? ''))) {
            $query->where('method', $method);
        }
    }
}
