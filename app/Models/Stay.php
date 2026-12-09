<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DepositStatus;
use Carbon\CarbonInterface;
use Database\Factories\StayFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stay extends Model
{
    /** @use HasFactory<StayFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'tenant_id',
        'room_id',
        'move_in_date',
        'move_out_date',
        'monthly_rate',
        'deposit_amount',
        'deposit_status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'move_in_date' => 'date',
            'move_out_date' => 'date',
            'monthly_rate' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'deposit_status' => DepositStatus::class,
        ];
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** @return HasMany<Bill, $this> */
    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    /** @param Builder<Stay> $query */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereNull('move_out_date');
    }

    /** @param Builder<Stay> $query */
    public function scopeEnded(Builder $query): void
    {
        $query->whereNotNull('move_out_date');
    }

    /**
     * Stays that were under way at some point between two dates (inclusive).
     *
     * @param  Builder<Stay>  $query
     */
    public function scopeOverlapping(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->whereDate('move_in_date', '<=', $to->toDateString())
            ->where(fn (Builder $q) => $q->whereNull('move_out_date')
                ->orWhereDate('move_out_date', '>=', $from->toDateString()));
    }

    /**
     * Most recent first: current stays, then by move-in date.
     *
     * @param  Builder<Stay>  $query
     */
    public function scopeNewestFirst(Builder $query): void
    {
        $query->orderByDesc('move_in_date')->orderByDesc('id');
    }

    public function isCurrent(): bool
    {
        return $this->move_out_date === null;
    }
}
