<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Exceptions\PaymentException;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * @param  array{amount: mixed, method: PaymentMethod|string, paid_at: string, reference?: ?string, notes?: ?string}  $data
     *
     * @throws PaymentException
     */
    public function record(Bill $bill, array $data, User $by): Payment
    {
        return DB::transaction(function () use ($bill, $data, $by) {
            $bill = Bill::lockForUpdate()->findOrFail($bill->id);
            $amount = Money::cents($data['amount']);
            $balance = $bill->balanceCents();
            $paidAt = CarbonImmutable::parse($data['paid_at']);

            if ($amount <= 0) {
                throw new PaymentException('Enter an amount greater than ₱0.');
            }

            if ($balance === 0) {
                throw new PaymentException("{$bill->number} is already fully paid.");
            }

            if ($amount > $balance) {
                throw new PaymentException(sprintf(
                    'That is more than the %s balance on %s.',
                    Money::format($balance / 100), $bill->number,
                ));
            }

            if ($paidAt->gt(CarbonImmutable::today())) {
                throw new PaymentException('The payment date can’t be in the future.');
            }

            return $bill->payments()->create([
                'amount' => number_format($amount / 100, 2, '.', ''),
                'method' => $data['method'],
                'paid_at' => $paidAt->toDateString(),
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'received_by' => $by->id,
            ]);
        });
    }

    /**
     * Pays off every outstanding bill of the tenant from their deposit, oldest due first.
     * Called by move-out inside its transaction, after it has checked the deposit covers the total.
     *
     * @return int centavos applied
     */
    public function applyDeposit(Tenant $tenant, User $by, CarbonImmutable $date): int
    {
        $applied = 0;

        foreach ($tenant->outstandingBills() as $bill) {
            $balance = $bill->balanceCents();

            $bill->payments()->create([
                'amount' => number_format($balance / 100, 2, '.', ''),
                'method' => PaymentMethod::DepositApplied,
                'paid_at' => $date->toDateString(),
                'notes' => 'Paid from the deposit on move-out.',
                'received_by' => $by->id,
            ]);

            $applied += $balance;
        }

        return $applied;
    }
}
