<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\CollectionsReportRequest;
use App\Models\Bill;
use App\Models\Tenant;
use App\Queries\CollectionsReport;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Bill::class);

        $search = trim((string) $request->query('search', ''));

        return view('reports.index', [
            'search' => $search,
            'tenants' => Tenant::query()->whereHas('stays')->search($search)->with('currentStay.room')
                ->orderBy('full_name')->paginate(20)->withQueryString(),
        ]);
    }

    public function collections(CollectionsReportRequest $request, CollectionsReport $report): View
    {
        $from = $request->from();
        $to = $request->to();

        return view('reports.collections', [
            'from' => $from,
            'to' => $to,
            'report' => $report->between($from, $to),
        ]);
    }

    public function balances(): View
    {
        $this->authorize('viewAny', Bill::class);

        $outstanding = Bill::query()->outstanding()->withPaid()->get(['id', 'tenant_id', 'due_date', 'total_amount']);

        return view('reports.balances', [
            'tenants' => Tenant::query()->owing()
                ->with(['currentStay.room', 'bills' => fn ($q) => $q->outstanding()->withPaid()->orderBy('due_date')])
                ->orderBy('full_name')->paginate(20),
            'total' => $outstanding->sum(fn (Bill $b) => $b->balanceCents()),
            'overdueTotal' => $outstanding->filter(fn (Bill $b) => $b->isOverdue())->sum(fn (Bill $b) => $b->balanceCents()),
            'tenantCount' => $outstanding->pluck('tenant_id')->unique()->count(),
        ]);
    }
}
