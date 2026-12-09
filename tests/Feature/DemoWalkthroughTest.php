<?php

namespace Tests\Feature;

use App\Enums\MaintenanceStatus;
use App\Models\Bill;
use App\Models\MaintenanceRequest;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Walks through DEMO.md on the seeded demo, so the guide's expected results stay true.
 */
class DemoWalkthroughTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@homiq.test')->sole();
    }

    private function tenant(string $name): Tenant
    {
        return Tenant::where('full_name', $name)->sole();
    }

    public function test_dashboard_and_room_board(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('23 of 25 beds')
            ->assertSee('Kevin Navarro');

        $vacancies = Room::query()->withOccupancy()->get()->filter(fn (Room $r) => $r->isOpen() && $r->occupied_beds < $r->capacity);
        $this->assertSame(['202', '301'], $vacancies->pluck('code')->sort()->values()->all());
        $this->assertTrue(Room::where('code', '304')->sole()->status->value === 'closed');
    }

    public function test_locked_in_rate_and_transfer(): void
    {
        $this->assertSame('5800.00', Room::where('code', '101')->sole()->monthly_rate);
        $this->assertSame('5500.00', $this->tenant('Patricia Gomez')->currentStay->monthly_rate);

        $lovely = $this->tenant('Lovely Garcia');
        $this->assertSame('204', $lovely->currentStay->room->code);
        $this->assertSame('4200.00', $lovely->currentStay->monthly_rate);
        $this->assertSame('3300.00', $lovely->currentStay->deposit_amount);
    }

    public function test_move_in_move_out_and_generation(): void
    {
        $trisha = $this->tenant('Trisha Valdez');
        $room202 = Room::where('code', '202')->sole();

        $this->actingAs($this->admin)->get("/stays/create?tenant={$trisha->id}")
            ->assertOk()->assertDontSee('Room 303');

        $this->post('/stays', [
            'tenant_id' => $trisha->id, 'room_id' => $room202->id,
            'move_in_date' => today()->toDateString(), 'deposit_amount' => '3300',
        ])->assertSessionHasNoErrors();
        $this->assertNotNull($trisha->fresh()->currentStay);

        $kevinStay = $this->tenant('Kevin Navarro')->currentStay;
        foreach (['refunded', 'applied'] as $outcome) {
            $this->post("/stays/{$kevinStay->id}/move-out", ['move_out_date' => today()->toDateString(), 'deposit_status' => $outcome])
                ->assertSessionHas('error');
        }
        $this->assertNull($kevinStay->fresh()->move_out_date);

        $next = today()->startOfMonth()->addMonth();
        $this->post('/bills/generate', ['period' => $next->format('Y-m')])
            ->assertSessionHas('success', 'Created 24 bills for '.$next->isoFormat('MMMM YYYY').'.');
        $this->post('/bills/generate', ['period' => $next->format('Y-m')])
            ->assertSessionHas('success', 'Every current tenant already has a '.$next->isoFormat('MMMM YYYY').' bill.');
    }

    public function test_payment_on_andreas_overdue_bill(): void
    {
        $bill = $this->tenant('Andrea Villanueva')->bills()->overdue()->withPaid()->sole();
        $this->assertSame(200000, $bill->paidCents());

        $this->actingAs($this->admin)->get('/bills?period=all&status=overdue')->assertSee($bill->number);
        $this->get("/bills/{$bill->id}")->assertSee('Locked because this bill has payments.');

        $balance = $bill->balance();
        $this->post("/bills/{$bill->id}/payments", ['amount' => $balance + 1, 'method' => 'cash', 'paid_at' => today()->toDateString()])
            ->assertSessionHas('error');
        $this->post("/bills/{$bill->id}/payments", ['amount' => $balance, 'method' => 'cash', 'paid_at' => today()->toDateString()])
            ->assertSessionHasNoErrors();
        $this->assertSame('paid', Bill::query()->withPaid()->find($bill->id)->paymentStatus()->value);
    }

    public function test_resolving_needs_a_note(): void
    {
        $request = MaintenanceRequest::where('title', 'Water heater trips the breaker')->sole();
        $this->assertSame(MaintenanceStatus::InProgress, $request->status);

        $this->actingAs($this->admin)->put("/maintenance/{$request->id}/status", ['status' => 'resolved'])
            ->assertSessionHasErrors('resolution_note');
        $this->put("/maintenance/{$request->id}/status", ['status' => 'resolved', 'resolution_note' => 'Replaced the heater’s thermostat.'])
            ->assertSessionHasNoErrors();
        $this->assertSame(MaintenanceStatus::Resolved, $request->fresh()->status);
    }

    public function test_reports_and_staff_limits(): void
    {
        $this->actingAs($this->admin)->get('/reports/balances')
            ->assertSee('Kevin Navarro')->assertSee('Kristine Lim')->assertSee('Andrea Villanueva');

        $staff = User::where('email', 'staff@homiq.test')->sole();
        $this->actingAs($staff)->get('/staff')->assertForbidden();
        $this->actingAs($staff)->get('/rooms/'.Room::where('code', '101')->value('id'))
            ->assertOk()->assertDontSee('Change rate')->assertDontSee('Close room');
    }

    public function test_tenant_portal_and_privacy(): void
    {
        $andrea = User::where('email', 'tenant@homiq.test')->sole();
        $kevinBill = $this->tenant('Kevin Navarro')->bills()->oldest('id')->first();

        $this->actingAs($andrea)->get('/portal')
            ->assertOk()->assertSee('Andrea')->assertSee('Room 203')->assertSee('Bathroom faucet keeps dripping');
        $this->get("/portal/bills/{$kevinBill->id}")->assertForbidden();
        $this->get('/dashboard')->assertForbidden();
    }
}
