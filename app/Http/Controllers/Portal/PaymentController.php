<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends PortalController
{
    public function __invoke(Request $request): View
    {
        $tenant = $this->tenant($request);

        return view('portal.payments', [
            'payments' => $tenant->payments()->with('bill')->newestFirst()->paginate(20),
            'total' => $tenant->payments()->sum('payments.amount'),
        ]);
    }
}
