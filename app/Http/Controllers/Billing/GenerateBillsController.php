<?php

declare(strict_types=1);

namespace App\Http\Controllers\Billing;

use App\Exceptions\BillingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\GenerateBillsRequest;
use App\Services\BillingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class GenerateBillsController extends Controller
{
    public function __invoke(GenerateBillsRequest $request, BillingService $billing): RedirectResponse
    {
        $month = CarbonImmutable::createFromFormat('!Y-m', $request->validated('period'));
        $label = $month->isoFormat('MMMM YYYY');
        $back = redirect()->route('bills.index', ['period' => $month->format('Y-m')]);

        try {
            ['created' => $created, 'skipped' => $skipped] = $billing->generateForMonth($month, $request->user());
        } catch (BillingException $e) {
            return $back->with('error', $e->getMessage());
        }

        if ($created === 0 && $skipped === 0) {
            return $back->with('error', "No one was staying with you in {$label}, so there was nothing to bill.");
        }

        $message = $created > 0
            ? sprintf('Created %d %s for %s.', $created, Str::plural('bill', $created), $label)
            : "Every current tenant already has a {$label} bill.";

        if ($created > 0 && $skipped > 0) {
            $message .= sprintf(' Skipped %d that already had one.', $skipped);
        }

        return $back->with('success', $message);
    }
}
