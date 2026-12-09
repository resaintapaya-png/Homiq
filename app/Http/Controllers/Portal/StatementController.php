<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Services\StatementService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatementController extends PortalController
{
    public function __invoke(Request $request, StatementService $statements): View
    {
        $tenant = $this->tenant($request);

        return view('statements.print', [
            'tenant' => $tenant->load('currentStay.room'),
            'statement' => $statements->forTenant($tenant),
            'backUrl' => route('portal.home'),
        ]);
    }
}
