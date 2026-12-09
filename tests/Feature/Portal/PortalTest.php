<?php

namespace Tests\Feature\Portal;

use App\Enums\PaymentMethod;
use App\Models\Bill;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Stay;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(9, 0));
    }

    /**
     * A tenant with a login and a current stay in a 3-bed room.
     *
     * @return array{0: User, 1: Tenant, 2: Stay}
     */
    private function resident(string $name = 'Andrea Villanueva', string $roomCode = '204'): array
    {
        $user = User::factory()->tenant()->create(['name' => $name]);
        $tenant = Tenant::factory()->create(['full_name' => $name, 'user_id' => $user->id]);
        $stay = Stay::factory()->for($tenant)->for(Room::factory()->create(['code' => $roomCode, 'capacity' => 3]))
            ->create(['monthly_rate' => 3500, 'move_in_date' => '2026-06-01']);

        return [$user, $tenant, $stay];
    }

    private function bill(Stay $stay, int $monthsAgo, string $total = '3500'): Bill
    {
        return Bill::factory()->for($stay)->for($stay->tenant)->forPeriod(now()->subMonths($monthsAgo))
            ->create(['rent_amount' => $total, 'total_amount' => $total]);
    }

    public function test_home_shows_balance_due_date_room_and_latest_bills(): void
    {
        [$user, $tenant, $stay] = $this->resident();
        Stay::factory()->for($stay->room)->create(); // a roommate
        $paid = $this->bill($stay, 2);
        Payment::factory()->for($paid)->create();
        $overdue = $this->bill($stay, 1, '3800');
        Payment::factory()->for($overdue)->create(['amount' => 800]);
        $this->bill($stay, 0, '4100');

        $this->actingAs($user)->get('/portal')
            ->assertOk()
            ->assertSee('Good morning, Andrea')
            ->assertSee('Bills')
            ->assertSee('₱7,100.00')               // 3,000 left on November + 4,100 on December
            ->assertSee('2 bills past due')        // both were due by 10 December
            ->assertSee('Was due')
            ->assertSee('5 Nov')
            ->assertSee('Room 204')
            ->assertSee('You share it with 1 roommate.')
            ->assertSee('December 2026')
            ->assertSee('Report a problem');
    }

    public function test_home_for_a_tenant_with_nothing_owed(): void
    {
        [$user, , $stay] = $this->resident();
        $bill = $this->bill($stay, 0);
        Payment::factory()->for($bill)->create();

        $this->actingAs($user)->get('/portal')->assertSee('All paid up.')->assertSee('Nothing due')
            ->assertSee('Bills are due on the 5th of each month.');
    }

    public function test_login_not_linked_to_a_tenant_sees_a_plain_message(): void
    {
        $user = User::factory()->tenant()->create();

        $this->actingAs($user)->get('/portal')->assertOk()->assertSee('Your account isn’t linked to a room yet');
        $this->actingAs($user)->get('/portal/bills')->assertNotFound();
        $this->actingAs($user)->get('/portal/requests/create')->assertNotFound();
    }

    public function test_bills_payments_and_statement_show_only_the_tenants_own_records(): void
    {
        [$user, , $stay] = $this->resident();
        $mine = $this->bill($stay, 1);
        Payment::factory()->for($mine)->create(['amount' => 1500, 'reference' => 'MINE-001', 'method' => PaymentMethod::GCash]);

        [, , $otherStay] = $this->resident('Carlo Reyes', '305');
        $theirs = $this->bill($otherStay, 1, '4321');
        Payment::factory()->for($theirs)->create(['amount' => 999, 'reference' => 'THEIRS-001']);

        $this->actingAs($user)->get('/portal/bills')->assertOk()->assertSee($mine->number)->assertDontSee($theirs->number);
        $this->actingAs($user)->get('/portal/payments')->assertOk()->assertSee('MINE-001')->assertDontSee('THEIRS-001');
        $this->actingAs($user)->get('/portal/statement')->assertOk()
            ->assertSee($mine->number)->assertDontSee($theirs->number)->assertDontSee('Carlo Reyes');
    }

    public function test_a_tenant_cannot_open_another_tenants_bill_or_request(): void
    {
        [$user] = $this->resident();
        [, $other, $otherStay] = $this->resident('Carlo Reyes', '305');
        $theirBill = $this->bill($otherStay, 0);
        $theirRequest = MaintenanceRequest::factory()->for($other)->for($otherStay->room)->create();

        $this->actingAs($user)->get("/portal/bills/{$theirBill->id}")->assertForbidden();
        $this->actingAs($user)->get("/portal/bills/{$theirBill->id}/print")->assertForbidden();
        $this->actingAs($user)->get("/portal/requests/{$theirRequest->id}")->assertForbidden();
    }

    public function test_a_tenant_can_open_and_print_their_own_bill(): void
    {
        [$user, , $stay] = $this->resident();
        $bill = $this->bill($stay, 0);
        Payment::factory()->for($bill)->create(['amount' => 500]);

        $this->actingAs($user)->get("/portal/bills/{$bill->id}")->assertOk()->assertSee('Left to pay')->assertSee('₱3,000.00');
        $this->actingAs($user)->get("/portal/bills/{$bill->id}/print")->assertOk()->assertSee('Balance due')
            ->assertSee(route('portal.bills.show', $bill));
    }

    public function test_statement_has_a_running_balance(): void
    {
        [$user, , $stay] = $this->resident();
        $oct = $this->bill($stay, 2, '3500');
        Payment::factory()->for($oct)->create(['amount' => 3500, 'paid_at' => '2026-10-04']);
        $nov = $this->bill($stay, 1, '3800');
        Payment::factory()->for($nov)->create(['amount' => 1000, 'paid_at' => '2026-11-06']);

        $this->actingAs($user)->get('/portal/statement')
            ->assertOk()
            // Running balance after each line: 3,500 → 0 → 3,800 → 2,800.
            ->assertSeeInOrder(['October 2026 bill', '₱3,500.00', 'Payment', '₱0.00', 'November 2026 bill', '₱3,800.00', 'Payment', '₱2,800.00'])
            ->assertSee('Totals');
    }

    public function test_staff_can_print_a_tenants_statement_and_tenants_cannot_use_the_staff_route(): void
    {
        [$user, $tenant, $stay] = $this->resident();
        $this->bill($stay, 0);

        $this->actingAs(User::factory()->staff()->create())->get(route('tenants.statement', $tenant))
            ->assertOk()->assertSee('Statement of account')->assertSee('Andrea Villanueva');

        $this->actingAs($user)->get(route('tenants.statement', $tenant))->assertForbidden();
    }

    public function test_staff_and_admin_cannot_use_the_portal(): void
    {
        foreach ([User::factory()->staff()->create(), User::factory()->admin()->create()] as $staff) {
            foreach (['/portal/bills', '/portal/payments', '/portal/statement', '/portal/requests'] as $url) {
                $this->actingAs($staff)->get($url)->assertForbidden();
            }
        }
    }

    public function test_a_former_tenant_cannot_sign_in(): void
    {
        [$user, , $stay] = $this->resident();
        $user->update(['email' => 'andrea@example.com']);

        $this->actingAs(User::factory()->staff()->create())->post("/stays/{$stay->id}/move-out", [
            'move_out_date' => today()->toDateString(), 'deposit_status' => 'refunded',
        ])->assertSessionHas('success');
        $this->post('/logout');

        $this->post('/login', ['email' => 'andrea@example.com', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'This account is no longer active. Please contact the office.']);
        $this->assertGuest();
    }
}
