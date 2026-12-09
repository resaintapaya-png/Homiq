<?php

declare(strict_types=1);

namespace App\Http\Controllers\Billing;

use App\Enums\BillStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\BillingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\BillChargesRequest;
use App\Models\Bill;
use App\Services\BillingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillController extends Controller
{
    public function __construct(private readonly BillingService $billing) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Bill::class);

        $months = $this->billing->months();
        $current = CarbonImmutable::today()->startOfMonth();

        // Defaults to this month; "all" shows every month.
        $period = (string) $request->query('period', $current->format('Y-m'));
        $month = preg_match('/^\d{4}-\d{2}$/', $period) ? CarbonImmutable::createFromFormat('!Y-m', $period) : null;
        $filters = ['period' => $month?->format('Y-m'), 'status' => $request->query('status'), 'search' => $request->query('search')];

        return view('bills.index', [
            'months' => $months,
            'month' => $month,
            'filters' => $filters,
            'statuses' => BillStatus::cases(),
            'bills' => Bill::query()->with(['tenant', 'stay.room'])->withPaid()
                ->filter($filters)->newestFirst()->paginate(20)->withQueryString(),
            'summary' => $month ? $this->billing->monthSummary($month) : null,
        ]);
    }

    public function show(Bill $bill): View
    {
        $this->authorize('view', $bill);

        $bill->load(['tenant', 'stay.room', 'creator', 'payments' => fn ($q) => $q->newestFirst()->with('receiver')])
            ->loadSum('payments as paid_amount', 'amount');

        return view('bills.show', [
            'bill' => $bill,
            'methods' => PaymentMethod::formOptions(),
        ]);
    }

    public function update(BillChargesRequest $request, Bill $bill): RedirectResponse
    {
        try {
            $this->billing->updateCharges($bill, $request->validated());
        } catch (BillingException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('bills.show', $bill)->with('success', "Charges on {$bill->number} were updated.");
    }

    public function print(Bill $bill): View
    {
        $this->authorize('view', $bill);

        $bill->load(['tenant', 'stay.room', 'payments' => fn ($q) => $q->orderBy('paid_at')->orderBy('id')])
            ->loadSum('payments as paid_amount', 'amount');

        return view('bills.print', ['bill' => $bill]);
    }
}
