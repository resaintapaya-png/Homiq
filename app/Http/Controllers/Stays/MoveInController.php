<?php

declare(strict_types=1);

namespace App\Http\Controllers\Stays;

use App\Exceptions\StayException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Stays\MoveInRequest;
use App\Models\Room;
use App\Models\Stay;
use App\Models\Tenant;
use App\Services\StayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MoveInController extends Controller
{
    public function __construct(private readonly StayService $stays) {}

    public function create(Request $request): View
    {
        $this->authorize('create', Stay::class);

        return view('stays.move-in', [
            'tenants' => Tenant::query()->withoutCurrentStay()->orderBy('full_name')->get(['id', 'full_name', 'phone']),
            'rooms' => Room::query()->withVacancy()->withOccupancy()->ordered()->get(),
            'selectedTenant' => $request->integer('tenant') ?: null,
            'selectedRoom' => $request->integer('room') ?: null,
        ]);
    }

    public function store(MoveInRequest $request): RedirectResponse
    {
        $tenant = Tenant::findOrFail($request->validated('tenant_id'));
        $room = Room::findOrFail($request->validated('room_id'));

        try {
            $this->stays->moveIn($tenant, $room, $request->validated());
        } catch (StayException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('tenants.show', $tenant)
            ->with('success', "{$tenant->full_name} moved into room {$room->code}.");
    }
}
