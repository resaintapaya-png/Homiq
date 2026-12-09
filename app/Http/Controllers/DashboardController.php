<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Queries\DashboardMetrics;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardMetrics $metrics): View
    {
        return view('staff.dashboard', [
            'kpis' => $metrics->kpis(),
            'collections' => $metrics->collectionsByMonth(12),
            'billedVsCollected' => $metrics->billedVsCollected(6),
            'occupancy' => $metrics->occupancyByMonth(12),
            'ageing' => $metrics->outstandingByAge(),
            'rooms' => $metrics->roomBoard(),
            'overdueBills' => $metrics->overdueBills(),
            'recentMoves' => $metrics->recentMoves(),
            'openRequests' => $metrics->openRequests(),
        ]);
    }
}
