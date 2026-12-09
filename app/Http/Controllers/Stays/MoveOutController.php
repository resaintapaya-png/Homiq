<?php

declare(strict_types=1);

namespace App\Http\Controllers\Stays;

use App\Enums\DepositStatus;
use App\Exceptions\StayException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Stays\MoveOutRequest;
use App\Models\Stay;
use App\Services\StayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MoveOutController extends Controller
{
    public function __construct(private readonly StayService $stays) {}

    public function create(Stay $stay): View|RedirectResponse
    {
        $this->authorize('moveOut', $stay);
        $stay->load(['tenant.user', 'room']);

        if (! $stay->isCurrent()) {
            return redirect()->route('tenants.show', $stay->tenant)
                ->with('error', "{$stay->tenant->full_name} already moved out of this room.");
        }

        return view('stays.move-out', [
            'stay' => $stay,
            'owed' => $this->stays->unpaidBalance($stay->tenant),
            'unpaidBills' => $stay->tenant->outstandingBills(),
            'outcomes' => DepositStatus::moveOutOptions(),
        ]);
    }

    public function store(MoveOutRequest $request, Stay $stay): RedirectResponse
    {
        try {
            $stay = $this->stays->moveOut($stay, $request->validated(), $request->user());
        } catch (StayException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('tenants.show', $stay->tenant)
            ->with('success', "{$stay->tenant->full_name} moved out of room {$stay->room->code}.");
    }
}
