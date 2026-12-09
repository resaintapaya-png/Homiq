<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends PortalController
{
    public function __invoke(Request $request): View
    {
        $tenant = $request->user()->tenant;

        if (! $tenant) {
            return view('portal.home', ['tenant' => null]);
        }

        $stay = $tenant->currentStay()->with(['room' => fn ($q) => $q->withOccupancy()])->first();
        $outstanding = $tenant->outstandingBills();

        return view('portal.home', [
            'tenant' => $tenant,
            'stay' => $stay,
            'roommates' => $stay ? max(0, (int) $stay->room->occupied_beds - 1) : 0,
            'balanceCents' => $outstanding->sum(fn ($bill) => $bill->balanceCents()),
            'nextBill' => $outstanding->first(),
            'unpaidCount' => $outstanding->count(),
            'overdueCount' => $outstanding->filter(fn ($bill) => $bill->isOverdue())->count(),
            'hasBills' => $tenant->bills()->exists(),
            'latestBills' => $tenant->bills()->withPaid()->newestFirst()->limit(3)->get(),
            'openRequests' => $tenant->maintenanceRequests()->unresolved()->newestFirst()->limit(3)->get(),
        ]);
    }
}
