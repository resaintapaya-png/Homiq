<?php

declare(strict_types=1);

namespace App\Http\Controllers\Billing;

use App\Enums\PaymentMethod;
use App\Exceptions\PaymentException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\PaymentRequest;
use App\Models\Bill;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Payment::class);

        $filters = $request->only(['from', 'to', 'method']);

        return view('payments.index', [
            'filters' => $filters,
            'methods' => PaymentMethod::cases(),
            'payments' => Payment::query()->with(['bill.tenant', 'receiver'])->filter($filters)
                ->newestFirst()->paginate(20)->withQueryString(),
            'total' => Payment::query()->filter($filters)->sum('amount'),
        ]);
    }

    public function store(PaymentRequest $request, Bill $bill, PaymentService $payments): RedirectResponse
    {
        try {
            $payment = $payments->record($bill, $request->validated(), $request->user());
        } catch (PaymentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('bills.show', $bill)
            ->with('success', Money::format($payment->amount).' received for '.$bill->number.'.');
    }
}
