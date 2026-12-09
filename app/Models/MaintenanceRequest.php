<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use Database\Factories\MaintenanceRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceRequest extends Model
{
    /** @use HasFactory<MaintenanceRequestFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'tenant_id',
        'room_id',
        'title',
        'description',
        'priority',
        'status',
        'started_at',
        'resolved_at',
        'resolution_note',
        'created_by',
        'resolved_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => MaintenancePriority::class,
            'status' => MaintenanceStatus::class,
            'started_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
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

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    // ---------------------------------------------------------------- scopes

    /**
     * Open or in progress.
     *
     * @param  Builder<MaintenanceRequest>  $query
     */
    public function scopeUnresolved(Builder $query): void
    {
        $query->where('status', '!=', MaintenanceStatus::Resolved->value);
    }

    /** @param Builder<MaintenanceRequest> $query */
    public function scopeWithStatus(Builder $query, MaintenanceStatus $status): void
    {
        $query->where('status', $status->value);
    }

    /**
     * Urgent first, then normal, then low; oldest first within each.
     * Ordering by a fixed list of enum values needs a CASE expression, which Eloquent
     * cannot build on its own; plain CASE is portable across MySQL and SQLite.
     *
     * @param  Builder<MaintenanceRequest>  $query
     */
    public function scopeUrgentFirst(Builder $query): void
    {
        $query->orderByRaw("case priority when 'urgent' then 0 when 'normal' then 1 else 2 end")
            ->oldest()->orderBy('id');
    }

    /** @param Builder<MaintenanceRequest> $query */
    public function scopeNewestFirst(Builder $query): void
    {
        $query->latest()->orderByDesc('id');
    }

    /** @param Builder<MaintenanceRequest> $query */
    public function scopeRecentlyResolvedFirst(Builder $query): void
    {
        $query->orderByDesc('resolved_at')->orderByDesc('id');
    }

    /**
     * @param  Builder<MaintenanceRequest>  $query
     * @param  array{priority?: ?string, search?: ?string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        if ($priority = MaintenancePriority::tryFrom((string) ($filters['priority'] ?? ''))) {
            $query->where('priority', $priority->value);
        }

        $term = trim((string) ($filters['search'] ?? ''));

        if ($term !== '') {
            $query->where(function (Builder $query) use ($term) {
                $query->where('title', 'like', "%{$term}%")
                    ->orWhereHas('room', fn (Builder $q) => $q->where('code', 'like', "%{$term}%"))
                    ->orWhereHas('tenant', fn (Builder $q) => $q->where('full_name', 'like', "%{$term}%"));
            });
        }
    }

    public function isResolved(): bool
    {
        return $this->status === MaintenanceStatus::Resolved;
    }

    /** Who reported it, in plain words. */
    public function reporterName(): string
    {
        return $this->tenant?->full_name ?? $this->creator?->name ?? 'Staff';
    }
}
