<?php

namespace Tests\Feature\Billing;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\Stay;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillChargesAndStatusTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(9, 0));
        $this->staff = User::factory()->staff()->create();
    }

    private function bill(array $attributes = []): Bill
    {
        $stay = Stay::factory()->create(['monthly_rate' => 3500]);

        return Bill::factory()->for($stay)->forPeriod(now())->create($attributes);
    }

    public function test_utilities_and_other_charges_update_the_total(): void
    {
        $bill = $this->bill();

        $this->actingAs($this->staff)->put("/bills/{$bill->id}/charges", [
            'electricity_amount' => '1,245.50',
            'water_amount' => '180',
            'other_amount' => '150.25',
            'other_description' => 'Laundry',
            'notes' => 'Meter read on 30 Nov.',
        ])->assertRedirect(route('bills.show', $bill))->assertSessionHas('success');

        $bill->refresh();
        $this->assertSame('1245.50', $bill->electricity_amount);
        $this->assertSame('180.00', $bill->water_amount);
        $this->assertSame('150.25', $bill->other_amount);
        $this->assertSame('Laundry', $bill->other_description);
        $this->assertSame('5075.75', $bill->total_amount); // 3500 + 1245.50 + 180 + 150.25
    }

    public function test_blank_charges_count_as_zero(): void
    {
        $bill = $this->bill();

        $this->actingAs($this->staff)->put("/bills/{$bill->id}/charges", ['electricity_amount' => '', 'water_amount' => '200'])
            ->assertSessionHasNoErrors();

        $this->assertSame('3700.00', $bill->fresh()->total_amount);
    }

    public function test_other_charge_needs_a_description_and_amounts_are_validated(): void
    {
        $bill = $this->bill();

        $this->actingAs($this->staff)->put("/bills/{$bill->id}/charges", ['other_amount' => '100', 'water_amount' => '-5'])
            ->assertSessionHasErrors([
                'other_description' => 'Say what the other charge is for, like “Laundry” or “Extra key”.',
                'water_amount' => 'Enter an amount like 850 or 850.50, or leave it blank.',
            ]);

        $this->assertSame('3500.00', $bill->fresh()->total_amount);
    }

    public function test_a_bill_with_payments_can_no_longer_be_edited(): void
    {
        $bill = $this->bill();
        Payment::factory()->for($bill)->create(['amount' => 1000]);

        $this->actingAs($this->staff)->put("/bills/{$bill->id}/charges", ['electricity_amount' => '999'])
            ->assertSessionHas('error', "{$bill->number} already has payments, so its charges can’t be changed.");

        $this->assertSame('0.00', $bill->fresh()->electricity_amount);
        $this->actingAs($this->staff)->get("/bills/{$bill->id}")->assertDontSee('Save charges')->assertSee('Locked because this bill has payments.');
    }

    public function test_status_is_derived_from_payments(): void
    {
        $bill = $this->bill(); // due 5 Dec, today is 10 Dec
        $this->assertSame(BillStatus::Unpaid, $bill->paymentStatus());
        $this->assertTrue($bill->isOverdue());
        $this->assertSame(BillStatus::Overdue, $bill->status());

        Payment::factory()->for($bill)->create(['amount' => 1500]);
        $bill = Bill::withPaid()->find($bill->id);
        $this->assertSame(BillStatus::Partial, $bill->paymentStatus());
        $this->assertSame('2000.00', $bill->balance());
        $this->assertSame(BillStatus::Overdue, $bill->status());

        Payment::factory()->for($bill)->create(['amount' => 2000]);
        $bill = Bill::withPaid()->find($bill->id);
        $this->assertSame(BillStatus::Paid, $bill->status());
        $this->assertFalse($bill->isOverdue());
    }

    public function test_not_overdue_before_or_on_the_due_date(): void
    {
        $bill = Bill::factory()->for(Stay::factory())->forPeriod(now()->addMonth())->create();
        $this->assertFalse($bill->isOverdue());
        $this->assertSame(BillStatus::Unpaid, $bill->status());

        $this->travelTo(now()->setDate(2027, 1, 5));
        $this->assertFalse($bill->fresh()->isOverdue());
        $this->travelTo(now()->setDate(2027, 1, 6));
        $this->assertTrue($bill->fresh()->isOverdue());
    }

    public function test_status_scopes_match_the_derived_status(): void
    {
        $unpaid = $this->bill();
        $partial = $this->bill();
        Payment::factory()->for($partial)->create(['amount' => 100]);
        $paid = $this->bill(['total_amount' => '0.30', 'rent_amount' => '0.30']);
        // 0.10 + 0.20 must count as fully paid (no float drift).
        Payment::factory()->for($paid)->create(['amount' => '0.10']);
        Payment::factory()->for($paid)->create(['amount' => '0.20']);
        $notDue = Bill::factory()->for(Stay::factory())->forPeriod(now()->addMonth())->create();

        $this->assertEqualsCanonicalizing([$unpaid->id, $notDue->id], Bill::unpaid()->pluck('id')->all());
        $this->assertEquals([$partial->id], Bill::partial()->pluck('id')->all());
        $this->assertEquals([$paid->id], Bill::paid()->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$unpaid->id, $partial->id], Bill::overdue()->pluck('id')->all());
    }

    public function test_billing_page_filters_by_status_and_month(): void
    {
        $overdue = $this->bill();
        $paid = $this->bill();
        Payment::factory()->for($paid)->create();
        $older = Bill::factory()->for(Stay::factory())->forPeriod(now()->subMonths(2))->create();

        $this->actingAs($this->staff)->get('/bills')
            ->assertOk()
            ->assertSee($overdue->number)->assertSee($paid->number)->assertDontSee($older->number);

        $this->actingAs($this->staff)->get('/bills?status=overdue')
            ->assertSee($overdue->number)->assertDontSee($paid->number);

        $this->actingAs($this->staff)->get('/bills?period=all&status=overdue')
            ->assertSee($overdue->number)->assertSee($older->number)->assertDontSee($paid->number);

        $this->actingAs($this->staff)->get('/bills?status=paid')
            ->assertSee($paid->number)->assertDontSee($overdue->number);
    }

    public function test_billing_page_summarises_the_month(): void
    {
        $bill = $this->bill();
        Payment::factory()->for($bill)->create(['amount' => 1000]);
        $this->bill();
        Stay::factory()->create(['move_in_date' => now()->subMonth()]); // current, not billed yet

        $this->actingAs($this->staff)->get('/bills')
            ->assertSee('₱7,000.00') // billed
            ->assertSee('₱1,000.00') // collected
            ->assertSee('₱6,000.00') // still to collect
            ->assertSee('1 current tenant not billed yet');
    }

    public function test_bill_page_shows_charges_payments_and_print_link(): void
    {
        $bill = $this->bill();
        Payment::factory()->for($bill)->create(['amount' => 500, 'reference' => 'GC-778812']);

        $this->actingAs($this->staff)->get("/bills/{$bill->id}")
            ->assertOk()
            ->assertSee('₱3,000.00')
            ->assertSee('GC-778812')
            ->assertSee(route('bills.print', $bill));

        $this->actingAs($this->staff)->get("/bills/{$bill->id}/print")
            ->assertOk()
            ->assertSee($bill->number)
            ->assertSee('Balance due')
            ->assertSee('₱3,000.00');
    }

    public function test_tenant_page_shows_the_real_balance(): void
    {
        $tenant = Tenant::factory()->create();
        $stay = Stay::factory()->for($tenant)->create(['monthly_rate' => 3500]);
        $bill = Bill::factory()->for($stay)->for($tenant)->forPeriod(now())->create();
        Payment::factory()->for($bill)->create(['amount' => 500]);

        $this->actingAs($this->staff)->get(route('tenants.show', $tenant))
            ->assertSee('₱3,000.00')
            ->assertSee('1 unpaid bill, 1 overdue')
            ->assertSee($bill->number);
    }
}
