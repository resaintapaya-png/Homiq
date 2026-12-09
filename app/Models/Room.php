<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Occupancy;
use App\Enums\RoomStatus;
use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'code',
        'name',
        'floor',
        'capacity',
        'monthly_rate',
        'status',
        'amenities',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'floor' => 'integer',
            'capacity' => 'integer',
            'monthly_rate' => 'decimal:2',
            'status' => RoomStatus::class,
        ];
    }

    /** @return HasMany<Stay, $this> */
    public function stays(): HasMany
    {
        return $this->hasMany(Stay::class);
    }

    /** @return HasMany<Stay, $this> */
    public function currentStays(): HasMany
    {
        return $this->stays()->whereNull('move_out_date');
    }

    /** @return HasMany<MaintenanceRequest, $this> */
    public function maintenanceRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class);
    }

    // ---------------------------------------------------------------- scopes

    /** @param Builder<Room> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('floor')->orderBy('code');
    }

    /**
     * Adds `occupied_beds` (number of current stays) to each room.
     *
     * @param  Builder<Room>  $query
     */
    public function scopeWithOccupancy(Builder $query): void
    {
        $query->withCount(['currentStays as occupied_beds']);
    }

    /** @param Builder<Room> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', RoomStatus::Open);
    }

    /** @param Builder<Room> $query */
    public function scopeClosed(Builder $query): void
    {
        $query->where('status', RoomStatus::Closed);
    }

    /**
     * Open rooms with at least one free bed.
     *
     * @param  Builder<Room>  $query
     */
    public function scopeWithVacancy(Builder $query): void
    {
        $query->open()->where('capacity', '>', self::currentStayCount());
    }

    /**
     * Open rooms with every bed taken.
     *
     * @param  Builder<Room>  $query
     */
    public function scopeFull(Builder $query): void
    {
        $query->open()->where('capacity', '<=', self::currentStayCount());
    }

    /** @param Builder<Room> $query */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term) {
            $query->where('code', 'like', "%{$term}%")
                ->orWhere('name', 'like', "%{$term}%");
        });
    }

    /**
     * Applies the room list filters from the query string.
     *
     * @param  Builder<Room>  $query
     * @param  array{search?: ?string, floor?: mixed, status?: ?string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query->search($filters['search'] ?? null);

        if (is_numeric($filters['floor'] ?? null)) {
            $query->where('floor', (int) $filters['floor']);
        }

        match ($filters['status'] ?? null) {
            'vacancy' => $query->withVacancy(),
            'full' => $query->full(),
            'closed' => $query->closed(),
            default => null,
        };
    }

    /**
     * Correlated count of a room's current stays, for comparing against `capacity`.
     * Eloquent cannot compare a column with an aggregate without a raw COUNT(*);
     * the SQL is portable across MySQL and SQLite.
     *
     * @return Builder<Stay>
     */
    protected static function currentStayCount(): Builder
    {
        return Stay::query()
            ->selectRaw('count(*)')
            ->whereColumn('stays.room_id', 'rooms.id')
            ->whereNull('stays.move_out_date');
    }

    // ---------------------------------------------------------------- summaries

    /**
     * Floors that have rooms, for the floor filter.
     *
     * @return Collection<int, int>
     */
    public static function floors(): Collection
    {
        return self::query()->distinct()->orderBy('floor')->pluck('floor');
    }

    /**
     * Beds across open rooms and how many are taken.
     *
     * @return array{rooms: int, beds: int, occupied: int}
     */
    public static function occupancySummary(): array
    {
        $open = self::query()->open()->withOccupancy()->get(['id', 'capacity']);

        return [
            'rooms' => self::query()->count(),
            'beds' => (int) $open->sum('capacity'),
            'occupied' => (int) $open->sum('occupied_beds'),
        ];
    }

    // ---------------------------------------------------------------- derived

    public function occupiedBeds(): int
    {
        return (int) ($this->occupied_beds ?? $this->currentStays()->count());
    }

    public function vacantBeds(): int
    {
        return max(0, $this->capacity - $this->occupiedBeds());
    }

    public function isOpen(): bool
    {
        return $this->status === RoomStatus::Open;
    }

    public function occupancy(): Occupancy
    {
        return match (true) {
            ! $this->isOpen() => Occupancy::Closed,
            $this->vacantBeds() === 0 => Occupancy::Full,
            default => Occupancy::Vacancy,
        };
    }

    /** "Room 101" or "Room 101, Garden Room". */
    public function label(): string
    {
        return 'Room '.$this->code.($this->name ? ', '.$this->name : '');
    }

    public function floorLabel(): string
    {
        return $this->floor === 0 ? 'Ground floor' : 'Floor '.$this->floor;
    }
}
