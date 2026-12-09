<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use App\Exceptions\MaintenanceException;
use App\Models\MaintenanceRequest;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class MaintenanceService
{
    /**
     * A tenant reports a problem in the room they live in now.
     *
     * @param  array{title: string, description?: ?string, priority: string}  $data
     *
     * @throws MaintenanceException
     */
    public function reportByTenant(Tenant $tenant, array $data, User $by): MaintenanceRequest
    {
        $stay = $tenant->currentStay()->first();

        if (! $stay) {
            throw new MaintenanceException('You can only report problems while you are staying in a room.');
        }

        return $this->create($stay->room_id, $tenant->id, $data, $by);
    }

    /**
     * Staff log a request for any room, optionally on behalf of a tenant living there.
     *
     * @param  array{room_id: int|string, tenant_id?: int|string|null, title: string, description?: ?string, priority: string}  $data
     *
     * @throws MaintenanceException
     */
    public function reportByStaff(array $data, User $by): MaintenanceRequest
    {
        $room = Room::findOrFail($data['room_id']);
        $tenantId = filled($data['tenant_id'] ?? null) ? (int) $data['tenant_id'] : null;

        if ($tenantId !== null && ! $room->currentStays()->where('tenant_id', $tenantId)->exists()) {
            throw new MaintenanceException("That tenant doesn’t live in room {$room->code}. Choose one of its current tenants, or leave the tenant blank.");
        }

        return $this->create($room->id, $tenantId, $data, $by);
    }

    /**
     * Move a request forward: open → in progress → resolved. Resolving needs a note.
     *
     * @throws MaintenanceException
     */
    public function changeStatus(MaintenanceRequest $request, MaintenanceStatus $to, ?string $note, User $by): MaintenanceRequest
    {
        return DB::transaction(function () use ($request, $to, $note, $by) {
            $request = MaintenanceRequest::lockForUpdate()->findOrFail($request->id);

            if (! $request->status->canMoveTo($to)) {
                throw new MaintenanceException(match ($request->status) {
                    MaintenanceStatus::Resolved => 'This request is already resolved.',
                    default => "This request is already {$request->status->label()}.",
                });
            }

            $note = trim((string) $note);
            $now = CarbonImmutable::now();

            if ($to === MaintenanceStatus::Resolved) {
                if ($note === '') {
                    throw new MaintenanceException('Say what was done before marking it resolved.');
                }

                $request->fill([
                    'resolution_note' => $note,
                    'resolved_at' => $now,
                    'resolved_by' => $by->id,
                    'started_at' => $request->started_at ?? $now,
                ]);
            } else {
                $request->started_at = $now;
            }

            $request->status = $to;
            $request->save();

            return $request;
        });
    }

    /**
     * @param  array{title: string, description?: ?string, priority: string}  $data
     */
    private function create(int $roomId, ?int $tenantId, array $data, User $by): MaintenanceRequest
    {
        return MaintenanceRequest::create([
            'room_id' => $roomId,
            'tenant_id' => $tenantId,
            'title' => trim($data['title']),
            'description' => filled($data['description'] ?? null) ? trim($data['description']) : null,
            'priority' => MaintenancePriority::from($data['priority']),
            'status' => MaintenanceStatus::Open,
            'created_by' => $by->id,
        ]);
    }
}
