<?php

namespace Tests\Feature\Billing;

use App\Enums\DepositStatus;
use App\Enums\PaymentMethod;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\Stay;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(9, 0));
        $this->staff = User::factory()->staff()->create();
    }

    private function bill(): Bill
    {
        return Bill::factory()->for(Stay::factory()->state(['monthly_rate' => 3500]))->forPeriod(now())->create();
    }

    private function pay(Bill $bill, array $overrides = [])
    {
        return $this->actingAs($this->staff)->post("/bills/{$bill->id}/payments", [
            'amount' => '1,500',
            'method' => 'gcash',
            'paid_at' => today()->toDateString(),
            'reference' => 'GC-1029384',
            'notes' => '',
            ...$overrides,
        ]);
    }

    public function test_staff_record_a_payment(): void
    {
        $bill = $this->bill();

        $this->pay($bill)
            ->assertRedirect(route('bills.show', $bill))
            ->assertSessionHas('success', "₱1,500.00 received for {$bill->number}.");

        $payment = $bill->payments()->firstOrFail();
        $this->assertSame('1500.00', $payment->amount);
        $this->assertSame(PaymentMethod::GCash, $payment->method);
        $this->assertSame('GC-1029384', $payment->reference);
        $this->assertSame($this->staff->id, $payment->received_by);
        $this->assertSame('2000.00', $bill->fresh()->balance());
    }

    public function test_paying_the_exact_balance_settles_the_bill(): void
    {
        $bill = $this->bill();

        $this->pay($bill, ['amount' => '3500.00'])->assertSessionHas('success');

        $this->assertSame(0, $bill->fresh()->balanceCents());
        $this->actingAs($this->staff)->get("/bills/{$bill->id}")->assertSee('Paid in full')->assertDontSee('Record payment');
    }

    public function test_more_than_the_balance_is_refused(): void
    {
        $bill = $this->bill();
        $this->pay($bill, ['amount' => '3000']);

        $this->pay($bill, ['amount' => '500.01'])
            ->assertSessionHas('error', "That is more than the ₱500.00 balance on {$bill->number}.");

        $this->assertSame(1, $bill->payments()->count());
    }

    public function test_a_fully_paid_bill_takes_no_more_payments(): void
    {
        $bill = $this->bill();
        $this->pay($bill, ['amount' => '3500']);

        $this->pay($bill, ['amount' => '1'])->assertSessionHas('error', "{$bill->number} is already fully paid.");
    }

    public function test_payment_is_validated(): void
    {
        $bill = $this->bill();

        $this->actingAs($this->staff)->post("/bills/{$bill->id}/payments", ['amount' => '0', 'method' => 'deposit_applied'])
            ->assertSessionHasErrors([
                'amount' => 'Enter an amount greater than ₱0.',
                'method' => 'Choose how it was paid.',
                'paid_at' => 'Enter the date it was paid.',
            ]);
    }

    public function test_payment_date_cannot_be_in_the_future(): void
    {
        $bill = $this->bill();

        $this->pay($bill, ['paid_at' => today()->addDay()->toDateString()])
            ->assertSessionHas('error', 'The payment date can’t be in the future.');
    }

    public function test_tenants_cannot_record_payments(): void
    {
        $bill = $this->bill();

        $this->actingAs(User::factory()->tenant()->create())
            ->post("/bills/{$bill->id}/payments", ['amount' => '100', 'method' => 'cash', 'paid_at' => today()->toDateString()])
            ->assertForbidden();
    }

    public function test_payments_page_filters_by_date_and_method_with_a_total(): void
    {
        $bill = $this->bill();
        Payment::factory()->for($bill)->create(['amount' => 1000, 'method' => PaymentMethod::Cash, 'paid_at' => '2026-12-02', 'reference' => 'CASH-A']);
        Payment::factory()->for($bill)->create(['amount' => 700, 'method' => PaymentMethod::GCash, 'paid_at' => '2026-12-08', 'reference' => 'GC-B']);
        Payment::factory()->for($bill)->create(['amount' => 300, 'method' => PaymentMethod::GCash, 'paid_at' => '2026-11-20', 'reference' => 'GC-C']);

        $this->actingAs($this->staff)->get('/payments')
            ->assertOk()->assertSeeInOrder(['GC-B', 'CASH-A', 'GC-C'])->assertSee('₱2,000.00');

        $this->actingAs($this->staff)->get('/payments?method=gcash&from=2026-12-01&to=2026-12-31')
            ->assertSee('GC-B')->assertDontSee('CASH-A')->assertDontSee('GC-C')->assertSee('₱700.00');
    }

    // ---------------------------------------------------------------- move-out with bills (M3 rule, now wired)

    private function tenantOwing(string $deposit, array $balances): Stay
    {
        $tenant = Tenant::factory()->create(['full_name' => 'Andrea Villanueva']);
        $stay = Stay::factory()->for($tenant)->create([
            'move_in_date' => now()->subMonths(6), 'monthly_rate' => 3500, 'deposit_amount' => $deposit,
        ]);

        foreach ($balances as $monthsAgo => $amount) {
            Bill::factory()->for($stay)->for($tenant)->forPeriod(now()->subMonths($monthsAgo))
                ->create(['rent_amount' => $amount, 'total_amount' => $amount]);
        }

        return $stay;
    }

    public function test_move_out_is_refused_while_bills_are_unpaid(): void
    {
        $stay = $this->tenantOwing('3500', [1 => '1200', 0 => '3500']);

        $this->actingAs($this->staff)->post("/stays/{$stay->id}/move-out", [
            'move_out_date' => today()->toDateString(), 'deposit_status' => 'refunded',
        ])->assertSessionHas('error', 'Andrea Villanueva still owes ₱4,700.00. Collect it first, or apply the deposit to the balance.');

        $this->assertTrue($stay->fresh()->isCurrent());
    }

    public function test_move_out_with_the_deposit_applied_pays_the_bills(): void
    {
        $user = User::factory()->tenant()->create();
        $stay = $this->tenantOwing('5000', [1 => '1200', 0 => '3500']);
        $stay->tenant->update(['user_id' => $user->id]);

        $this->actingAs($this->staff)->post("/stays/{$stay->id}/move-out", [
            'move_out_date' => today()->toDateString(), 'deposit_status' => 'applied',
        ])->assertSessionHas('success');

        $stay->refresh();
        $this->assertFalse($stay->isCurrent());
        $this->assertSame(DepositStatus::Applied, $stay->deposit_status);
        $this->assertSame(0, $stay->tenant->outstandingCents());
        $this->assertSame(2, Payment::where('method', PaymentMethod::DepositApplied)->count());
        $this->assertSame('4700.00', number_format((float) Payment::sum('amount'), 2, '.', ''));
        $this->assertStringContainsString('₱4,700.00 of the deposit paid the remaining bills. ₱300.00 is to be returned to the tenant.', $stay->notes);
        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_deposit_that_does_not_cover_the_balance_is_refused(): void
    {
        $stay = $this->tenantOwing('3500', [1 => '1200', 0 => '3500']);

        $this->actingAs($this->staff)->post("/stays/{$stay->id}/move-out", [
            'move_out_date' => today()->toDateString(), 'deposit_status' => 'applied',
        ])->assertSessionHas('error', 'Andrea Villanueva owes ₱4,700.00, which is more than the ₱3,500.00 deposit. Collect the difference first.');

        $this->assertTrue($stay->fresh()->isCurrent());
        $this->assertSame(0, Payment::count());
    }

    public function test_move_out_form_lists_unpaid_bills_and_allows_applying_the_deposit(): void
    {
        $stay = $this->tenantOwing('5000', [0 => '3500']);
        $bill = Bill::firstOrFail();

        $this->actingAs($this->staff)->get("/stays/{$stay->id}/move-out")
            ->assertSee('still owes')
            ->assertSee($bill->number)
            ->assertDontSee('Nothing is owed right now');
    }
}
