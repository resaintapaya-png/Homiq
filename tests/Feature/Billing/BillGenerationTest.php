<?php

namespace Tests\Feature\Billing;

use App\Models\Bill;
use App\Models\Room;
use App\Models\Stay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillGenerationTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 4)->setTime(9, 0));
        $this->staff = User::factory()->staff()->create();
    }

    private function generate(string $period = '2026-12')
    {
        return $this->actingAs($this->staff)->post('/bills/generate', ['period' => $period]);
    }

    public function test_one_bill_per_current_stay_with_rent_from_the_snapshot(): void
    {
        $room = Room::factory()->create(['monthly_rate' => 4200]);
        $stay = Stay::factory()->for($room)->create(['monthly_rate' => 3500, 'move_in_date' => '2026-06-01']);
        Stay::factory()->create(['move_in_date' => '2026-09-15']);

        $this->generate()
            ->assertRedirect(route('bills.index', ['period' => '2026-12']))
            ->assertSessionHas('success', 'Created 2 bills for December 2026.');

        $bill = Bill::where('stay_id', $stay->id)->firstOrFail();
        $this->assertSame('3500.00', $bill->rent_amount); // the stay's rate, not the room's current rate
        $this->assertSame('3500.00', $bill->total_amount);
        $this->assertSame('2026-12-01', $bill->period->toDateString());
        $this->assertSame('2026-12-05', $bill->due_date->toDateString());
        $this->assertSame($stay->tenant_id, $bill->tenant_id);
        $this->assertSame($this->staff->id, $bill->created_by);
        $this->assertSame(sprintf('INV-%06d', $bill->id), $bill->number);
    }

    public function test_running_it_twice_creates_no_duplicates(): void
    {
        Stay::factory()->count(3)->create(['move_in_date' => '2026-06-01']);

        $this->generate()->assertSessionHas('success', 'Created 3 bills for December 2026.');
        $this->generate()->assertSessionHas('success', 'Every current tenant already has a December 2026 bill.');

        $this->assertSame(3, Bill::count());
    }

    public function test_reports_created_and_skipped_when_a_new_tenant_arrives(): void
    {
        Stay::factory()->count(2)->create(['move_in_date' => '2026-06-01']);
        $this->generate();
        Stay::factory()->create(['move_in_date' => '2026-12-02']);

        $this->generate()->assertSessionHas('success', 'Created 1 bill for December 2026. Skipped 2 that already had one.');
        $this->assertSame(3, Bill::count());
    }

    public function test_only_current_stays_that_had_started_are_billed(): void
    {
        $current = Stay::factory()->create(['move_in_date' => '2026-06-01']);
        Stay::factory()->ended()->create();
        $movedInLater = Stay::factory()->create(['move_in_date' => '2026-12-01']);

        $this->generate('2026-11')->assertSessionHas('success', 'Created 1 bill for November 2026.');

        $this->assertSame([$current->id], Bill::pluck('stay_id')->all());
        $this->assertFalse(Bill::where('stay_id', $movedInLater->id)->exists());
    }

    public function test_nothing_to_bill_is_reported_plainly(): void
    {
        $this->generate()->assertSessionHas('error', 'No one was staying with you in December 2026, so there was nothing to bill.');
    }

    public function test_months_beyond_next_month_are_refused(): void
    {
        Stay::factory()->create(['move_in_date' => '2026-06-01']);

        $this->generate('2027-02')->assertSessionHas('error', 'Bills can be generated up to January 2027.');
        $this->assertSame(0, Bill::count());
    }

    public function test_due_date_is_capped_at_the_end_of_short_months(): void
    {
        config(['homiq.bill_due_day' => 31]);
        Stay::factory()->create(['move_in_date' => '2026-01-01']);

        $this->generate('2026-11');

        $this->assertSame('2026-11-30', Bill::firstOrFail()->due_date->toDateString());
    }

    public function test_tenants_cannot_generate_or_view_billing(): void
    {
        $tenant = User::factory()->tenant()->create();

        $this->actingAs($tenant)->post('/bills/generate', ['period' => '2026-12'])->assertForbidden();
        $this->actingAs($tenant)->get('/bills')->assertForbidden();
        $this->actingAs($tenant)->get('/payments')->assertForbidden();
    }

    public function test_first_month_is_prorated_for_a_mid_month_move_in(): void
    {
        $stay = Stay::factory()->create(['monthly_rate' => 3100, 'move_in_date' => '2026-12-15']);

        $this->generate();

        $bill = Bill::where('stay_id', $stay->id)->sole();
        $this->assertSame('1700.00', $bill->rent_amount);   // 3,100 × 17 of 31 days
        $this->assertSame('1700.00', $bill->total_amount);
        $this->assertSame('First month prorated: moved in 15 December 2026, so rent covers 17 of 31 days at ₱3,100.00 a month.', $bill->notes);
    }

    public function test_full_rent_from_the_first_and_in_later_months(): void
    {
        $fromFirst = Stay::factory()->create(['monthly_rate' => 3500, 'move_in_date' => '2026-12-01']);
        $earlier = Stay::factory()->create(['monthly_rate' => 3500, 'move_in_date' => '2026-11-20']);

        $this->generate();

        $this->assertSame('3500.00', Bill::where('stay_id', $fromFirst->id)->sole()->rent_amount);
        $this->assertSame('3500.00', Bill::where('stay_id', $earlier->id)->sole()->rent_amount);
        $this->assertNull(Bill::where('stay_id', $earlier->id)->sole()->notes);
    }
}
