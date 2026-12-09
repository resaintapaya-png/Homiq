<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenants;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\StatementService;
use Illuminate\View\View;

class TenantStatementController extends Controller
{
    public function __invoke(Tenant $tenant, StatementService $statements): View
    {
        $this->authorize('view', $tenant);

        return view('statements.print', [
            'tenant' => $tenant->load('currentStay.room'),
            'statement' => $statements->forTenant($tenant),
            'backUrl' => route('tenants.show', $tenant),
        ]);
    }
}
