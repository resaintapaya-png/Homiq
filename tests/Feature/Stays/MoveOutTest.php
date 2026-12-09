<?php

namespace Tests\Feature\Stays;

use App\Enums\DepositStatus;
use App\Models\Room;
use App\Models\Stay;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoveOutTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->staff = User::factory()->staff()->create();
    }

    private function currentStay(array $tenantAttributes = []): Stay
    {
        return Stay::factory()
            ->for(Tenant::factory()->create(['full_name' => 'Andrea Villanueva', ...$tenantAttributes]))
            ->for(Room::factory()->capacity(1)->create(['code' => '101']))
            ->create(['move_in_date' => today()->subMonths(3), 'deposit_amount' => 3500]);
    }

    private function moveOut(Stay $stay, array $overrides = [])
    {
        return $this->actingAs($this->staff)->post("/stays/{$stay->id}/move-out", [
            'move_out_date' => today()->toDateString(),
            'deposit_status' => 'refunded',
            'notes' => 'Room left clean.',
            ...$overrides,
        ]);
    }

    public function test_tenant_moves_out_with_the_deposit_refunded_and_the_bed_is_freed(): void
    {
        $stay = $this->currentStay();

        $this->moveOut($stay)
            ->assertRedirect(route('tenants.show', $stay->tenant))
            ->assertSessionHas('success', 'Andrea Villanueva moved out of room 101.');

        $stay->refresh();
        $this->assertSame(today()->toDateString(), $stay->move_out_date->toDateString());
        $this->assertSame(DepositStatus::Refunded, $stay->deposit_status);
        $this->assertSame('Room left clean.', $stay->notes);
        $this->assertSame(1, $stay->room->vacantBeds());
    }

    public function test_deposit_can_stay_held(): void
    {
        $stay = $this->currentStay();

        $this->moveOut($stay, ['deposit_status' => 'held'])->assertSessionHas('success');

        $this->assertSame(DepositStatus::Held, $stay->fresh()->deposit_status);
    }

    public function test_deposit_cannot_be_applied_when_nothing_is_owed(): void
    {
        $stay = $this->currentStay();

        $this->moveOut($stay, ['deposit_status' => 'applied'])
            ->assertSessionHas('error', 'Nothing is owed, so there is nothing to apply the deposit to. Choose Refunded or Still held.');

        $this->assertTrue($stay->fresh()->isCurrent());
    }

    public function test_moving_out_turns_off_the_portal_login(): void
    {
        $user = User::factory()->tenant()->create();
        $stay = $this->currentStay(['user_id' => $user->id]);

        $this->moveOut($stay)->assertSessionHas('success');

        $this->assertFalse($user->fresh()->is_active);

        // A former tenant cannot sign in.
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'This account is no longer active. Please contact the office.']);
    }

    public function test_move_out_date_cannot_be_before_move_in(): void
    {
        $stay = $this->currentStay();

        $this->moveOut($stay, ['move_out_date' => today()->subMonths(4)->toDateString()])
            ->assertSessionHas('error');

        $this->assertTrue($stay->fresh()->isCurrent());
    }

    public function test_move_out_on_the_move_in_day_is_allowed(): void
    {
        $stay = $this->currentStay();

        $this->moveOut($stay, ['move_out_date' => $stay->move_in_date->toDateString()])->assertSessionHas('success');
    }

    public function test_move_out_date_cannot_be_in_the_future(): void
    {
        $stay = $this->currentStay();

        $this->moveOut($stay, ['move_out_date' => today()->addDay()->toDateString()])->assertSessionHas('error');
        $this->assertTrue($stay->fresh()->isCurrent());
    }

    public function test_a_stay_cannot_be_moved_out_twice(): void
    {
        $stay = Stay::factory()->ended()->for(Tenant::factory()->create(['full_name' => 'Paolo Ramirez']))->create();

        $this->moveOut($stay)->assertSessionHas('error', 'Paolo Ramirez already moved out of this room.');
        $this->actingAs($this->staff)->get("/stays/{$stay->id}/move-out")->assertRedirect(route('tenants.show', $stay->tenant));
    }

    public function test_move_out_is_validated(): void
    {
        $stay = $this->currentStay();

        $this->actingAs($this->staff)->post("/stays/{$stay->id}/move-out", ['deposit_status' => 'transferred'])
            ->assertSessionHasErrors([
                'move_out_date' => 'Enter the move-out date.',
                'deposit_status' => 'Choose what happens to the deposit.',
            ]);
    }

    public function test_move_out_form_shows_the_deposit_and_balance(): void
    {
        $stay = $this->currentStay();

        $this->actingAs($this->staff)->get("/stays/{$stay->id}/move-out")
            ->assertOk()
            ->assertSee('Deposit of')
            ->assertSee('₱3,500.00')
            ->assertSee('No unpaid bills.');
    }

    public function test_tenants_cannot_move_anyone_out(): void
    {
        $user = User::factory()->tenant()->create();
        $stay = $this->currentStay(['user_id' => $user->id]);

        $this->actingAs($user)->get("/stays/{$stay->id}/move-out")->assertForbidden();
        $this->actingAs($user)->post("/stays/{$stay->id}/move-out", [])->assertForbidden();
        $this->assertTrue($stay->fresh()->isCurrent());
    }
}
