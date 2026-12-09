<?php

declare(strict_types=1);

namespace App\Http\Controllers\Stays;

use App\Exceptions\StayException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Stays\TransferRequest;
use App\Models\Room;
use App\Models\Stay;
use App\Services\StayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TransferController extends Controller
{
    public function __construct(private readonly StayService $stays) {}

    public function create(Stay $stay): View|RedirectResponse
    {
        $this->authorize('transfer', $stay);
        $stay->load(['tenant', 'room']);

        if (! $stay->isCurrent()) {
            return redirect()->route('tenants.show', $stay->tenant)
                ->with('error', "{$stay->tenant->full_name} already moved out of this room.");
        }

        return view('stays.transfer', [
            'stay' => $stay,
            'rooms' => Room::query()->withVacancy()->whereKeyNot($stay->room_id)->withOccupancy()->ordered()->get(),
        ]);
    }

    public function store(TransferRequest $request, Stay $stay): RedirectResponse
    {
        try {
            $newStay = $this->stays->transfer($stay, Room::findOrFail($request->validated('room_id')), $request->validated());
        } catch (StayException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $newStay->load(['tenant', 'room']);

        return redirect()->route('tenants.show', $newStay->tenant)
            ->with('success', "{$newStay->tenant->full_name} moved to room {$newStay->room->code}.");
    }
}
