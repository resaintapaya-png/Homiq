<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Models\Bill;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillController extends PortalController
{
    public function index(Request $request): View
    {
        $tenant = $this->tenant($request);

        return view('portal.bills.index', [
            'bills' => $tenant->bills()->with('stay.room')->withPaid()->newestFirst()->paginate(20),
        ]);
    }

    public function show(Bill $bill): View
    {
        $this->authorize('view', $bill);

        $bill->load(['stay.room', 'payments' => fn ($q) => $q->orderBy('paid_at')->orderBy('id')])
            ->loadSum('payments as paid_amount', 'amount');

        return view('portal.bills.show', ['bill' => $bill]);
    }

    public function print(Bill $bill): View
    {
        $this->authorize('view', $bill);

        $bill->load(['tenant', 'stay.room', 'payments' => fn ($q) => $q->orderBy('paid_at')->orderBy('id')])
            ->loadSum('payments as paid_amount', 'amount');

        return view('bills.print', ['bill' => $bill, 'backUrl' => route('portal.bills.show', $bill)]);
    }
}
