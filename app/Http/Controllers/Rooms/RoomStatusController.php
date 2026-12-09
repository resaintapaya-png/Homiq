<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms;

use App\Exceptions\RoomException;
use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Services\RoomService;
use Illuminate\Http\RedirectResponse;

class RoomStatusController extends Controller
{
    public function __construct(private readonly RoomService $rooms) {}

    public function close(Room $room): RedirectResponse
    {
        $this->authorize('changeStatus', $room);

        try {
            $this->rooms->close($room);
        } catch (RoomException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('rooms.show', $room)->with('success', "Room {$room->code} is closed. No one can move in until it is reopened.");
    }

    public function reopen(Room $room): RedirectResponse
    {
        $this->authorize('changeStatus', $room);

        $this->rooms->reopen($room);

        return redirect()->route('rooms.show', $room)->with('success', "Room {$room->code} is open again.");
    }
}
