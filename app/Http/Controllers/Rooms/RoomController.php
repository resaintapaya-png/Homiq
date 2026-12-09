<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms;

use App\Exceptions\RoomException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Rooms\RoomRequest;
use App\Models\Room;
use App\Services\RoomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function __construct(private readonly RoomService $rooms) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Room::class);

        $filters = $request->only(['search', 'floor', 'status']);
        $view = $request->query('view') === 'board' ? 'board' : 'list';
        $query = Room::query()->withOccupancy()->filter($filters)->ordered();

        return view('rooms.index', [
            'view' => $view,
            'filters' => $filters,
            // The board shows every room at once, grouped by floor; the list is paginated.
            'rooms' => $view === 'board'
                ? $query->get()->groupBy('floor')
                : $query->paginate(20)->withQueryString(),
            'floors' => Room::floors(),
            'summary' => Room::occupancySummary(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Room::class);

        return view('rooms.create', ['room' => new Room(['capacity' => 2, 'floor' => 1])]);
    }

    public function store(RoomRequest $request): RedirectResponse
    {
        $room = $this->rooms->create($request->validated());

        return redirect()->route('rooms.show', $room)->with('success', "Room {$room->code} was added.");
    }

    public function show(Request $request, Room $room): View
    {
        $this->authorize('view', $room);

        $room->loadCount(['currentStays as occupied_beds', 'stays']);

        return view('rooms.show', [
            'room' => $room,
            'currentStays' => $room->currentStays()->with('tenant')->orderBy('move_in_date')->get(),
            'history' => $room->stays()->ended()->with('tenant')->newestFirst()
                ->paginate(20, pageName: 'history')->withQueryString(),
        ]);
    }

    public function edit(Room $room): View
    {
        $this->authorize('update', $room);

        return view('rooms.edit', ['room' => $room]);
    }

    public function update(RoomRequest $request, Room $room): RedirectResponse
    {
        try {
            $this->rooms->update($room, $request->validated());
        } catch (RoomException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('rooms.show', $room)->with('success', 'Your changes were saved.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        $this->authorize('delete', $room);

        try {
            $this->rooms->delete($room);
        } catch (RoomException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('rooms.index')->with('success', "Room {$room->code} was deleted.");
    }
}
