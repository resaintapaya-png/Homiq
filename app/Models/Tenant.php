<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TenancyStatus;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'full_name',
        'phone',
        'email',
        'home_address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'school_or_work',
        'notes',
        'user_id',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Stay, $this> */
    public function stays(): HasMany
    {
        return $this->hasMany(Stay::class);
    }

    /** @return HasMany<Bill, $this> */
    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    /** @return HasManyThrough<Payment, Bill, $this> */
    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, Bill::class);
    }

    /** @return HasMany<MaintenanceRequest, $this> */
    public function maintenanceRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class);
    }

    /** @return HasOne<Stay, $this> */
    public function currentStay(): HasOne
    {
        return $this->hasOne(Stay::class)->whereNull('move_out_date');
    }

    // ---------------------------------------------------------------- scopes

    /** @param Builder<Tenant> $query */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereHas('currentStay');
    }

    /**
     * Tenants with at least one bill not fully paid.
     *
     * @param  Builder<Tenant>  $query
     */
    public function scopeOwing(Builder $query): void
    {
        $query->whereHas('bills', fn (Builder $q) => $q->outstanding());
    }

    /**
     * Tenants who can move in: anyone without a current stay.
     *
     * @param  Builder<Tenant>  $query
     */
    public function scopeWithoutCurrentStay(Builder $query): void
    {
        $query->whereDoesntHave('currentStay');
    }

    /** @param Builder<Tenant> $query */
    public function scopeFormer(Builder $query): void
    {
        $query->whereHas('stays')->whereDoesntHave('currentStay');
    }

    /** @param Builder<Tenant> $query */
    public function scopeNotMovedIn(Builder $query): void
    {
        $query->whereDoesntHave('stays');
    }

    /** @param Builder<Tenant> $query */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $digits = preg_replace('/\D+/', '', $term);

        $query->where(function (Builder $query) use ($term, $digits) {
            $query->where('full_name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%");

            if (strlen($digits) >= 3) {
                $query->orWhere('phone', 'like', "%{$digits}%");
            }
        });
    }

    /**
     * Applies the tenant list filters from the query string.
     *
     * @param  Builder<Tenant>  $query
     * @param  array{search?: ?string, status?: ?string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query->search($filters['search'] ?? null);

        match ($filters['status'] ?? null) {
            TenancyStatus::Current->value => $query->current(),
            TenancyStatus::Former->value => $query->former(),
            TenancyStatus::NotMovedIn->value => $query->notMovedIn(),
            default => null,
        };
    }

    /**
     * Eager loads what the tenant list and detail need to show status and room.
     *
     * @param  Builder<Tenant>  $query
     */
    public function scopeWithTenancy(Builder $query): void
    {
        $query->with(['currentStay.room', 'user'])->withExists('stays as has_stays');
    }

    // ---------------------------------------------------------------- derived

    public function hasStays(): bool
    {
        return (bool) ($this->has_stays ?? $this->stays()->exists());
    }

    public function tenancyStatus(): TenancyStatus
    {
        return match (true) {
            $this->currentStay !== null => TenancyStatus::Current,
            $this->hasStays() => TenancyStatus::Former,
            default => TenancyStatus::NotMovedIn,
        };
    }

    /**
     * Bills with something left to pay, oldest due first, with their paid amounts.
     *
     * @return Collection<int, Bill>
     */
    public function outstandingBills(): Collection
    {
        return $this->bills()->outstanding()->withPaid()->orderBy('due_date')->orderBy('id')->get();
    }

    /** Total still owed across all bills, in centavos. */
    public function outstandingCents(): int
    {
        return $this->outstandingBills()->sum(fn (Bill $bill) => $bill->balanceCents());
    }

    public function firstName(): string
    {
        return explode(' ', trim($this->full_name))[0];
    }
}
