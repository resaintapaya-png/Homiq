<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rooms\RoomRateRequest;
use App\Models\Room;
use App\Services\RoomService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;

class RoomRateController extends Controller
{
    public function __invoke(RoomRateRequest $request, Room $room, RoomService $rooms): RedirectResponse
    {
        $rooms->changeRate($room, $request->validated('monthly_rate'));

        return redirect()->route('rooms.show', $room)->with(
            'success',
            "Room {$room->code} is now ".Money::format($room->monthly_rate).' per bed for new move-ins. Current tenants keep their rate.'
        );
    }
}
