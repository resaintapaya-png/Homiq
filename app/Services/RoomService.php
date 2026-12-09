<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\RoomStatus;
use App\Exceptions\RoomException;
use App\Models\Room;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoomService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Room
    {
        return Room::create([...$data, 'status' => RoomStatus::Open]);
    }

    /**
     * Updates the room's details. Rate and status have their own admin-only actions.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws RoomException
     */
    public function update(Room $room, array $data): Room
    {
        return DB::transaction(function () use ($room, $data) {
            $room = Room::lockForUpdate()->findOrFail($room->id);
            $occupied = $room->currentStays()->count();

            if (isset($data['capacity']) && (int) $data['capacity'] < $occupied) {
                throw new RoomException(sprintf(
                    'Room %s has %d %s, so it needs at least %d %s.',
                    $room->code, $occupied, Str::plural('tenant', $occupied), $occupied, Str::plural('bed', $occupied),
                ));
            }

            $room->update(collect($data)->except(['monthly_rate', 'status'])->all());

            return $room;
        });
    }

    /**
     * New rate per bed. Existing stays keep the rate they moved in with.
     */
    public function changeRate(Room $room, string|float $rate): Room
    {
        $room->update(['monthly_rate' => $rate]);

        return $room;
    }

    /**
     * @throws RoomException
     */
    public function close(Room $room): Room
    {
        return DB::transaction(function () use ($room) {
            $room = Room::lockForUpdate()->findOrFail($room->id);
            $occupied = $room->currentStays()->count();

            if ($occupied > 0) {
                throw new RoomException(sprintf(
                    'Room %s still has %d %s. Move them out or transfer them before closing the room.',
                    $room->code, $occupied, Str::plural('tenant', $occupied),
                ));
            }

            $room->update(['status' => RoomStatus::Closed]);

            return $room;
        });
    }

    public function reopen(Room $room): Room
    {
        $room->update(['status' => RoomStatus::Open]);

        return $room;
    }

    /**
     * @throws RoomException
     */
    public function delete(Room $room): void
    {
        DB::transaction(function () use ($room) {
            $room = Room::lockForUpdate()->findOrFail($room->id);

            if ($room->stays()->exists()) {
                throw new RoomException(
                    "Room {$room->code} has stay history, so it can’t be deleted. Close it instead to stop new move-ins."
                );
            }

            $room->delete();
        });
    }
}
