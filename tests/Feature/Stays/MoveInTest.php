<?php

namespace Tests\Feature\Stays;

use App\Enums\DepositStatus;
use App\Models\Room;
use App\Models\Stay;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoveInTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->staff = User::factory()->staff()->create();
    }

    private function moveIn(Tenant $tenant, Room $room, array $overrides = [])
    {
        return $this->actingAs($this->staff)->post('/stays', [
            'tenant_id' => $tenant->id,
            'room_id' => $room->id,
            'move_in_date' => today()->toDateString(),
            'deposit_amount' => '3,500',
            'notes' => '',
            ...$overrides,
        ]);
    }

    public function test_tenant_moves_into_a_room_with_a_free_bed(): void
    {
        $tenant = Tenant::factory()->create(['full_name' => 'Andrea Villanueva']);
        $room = Room::factory()->capacity(2)->create(['code' => '101', 'monthly_rate' => 3500]);

        $this->moveIn($tenant, $room)
            ->assertRedirect(route('tenants.show', $tenant))
            ->assertSessionHas('success', 'Andrea Villanueva moved into room 101.');

        $stay = $tenant->currentStay()->firstOrFail();
        $this->assertSame($room->id, $stay->room_id);
        $this->assertSame(today()->toDateString(), $stay->move_in_date->toDateString());
        $this->assertSame('3500.00', $stay->deposit_amount);
        $this->assertSame(DepositStatus::Held, $stay->deposit_status);
    }

    public function test_the_rooms_rate_is_snapshotted_on_the_stay(): void
    {
        $tenant = Tenant::factory()->create();
        $room = Room::factory()->create(['monthly_rate' => 3500]);

        $this->moveIn($tenant, $room);
        $room->update(['monthly_rate' => 4200]);

        $this->assertSame('3500.00', $tenant->currentStay()->firstOrFail()->monthly_rate);
    }

    public function test_the_last_bed_can_be_taken_and_then_the_room_is_full(): void
    {
        $room = Room::factory()->capacity(2)->create(['code' => '204']);
        Stay::factory()->for($room)->create();
        $first = Tenant::factory()->create();
        $second = Tenant::factory()->create();

        $this->moveIn($first, $room)->assertSessionHas('success');
        $this->assertSame(0, $room->fresh()->vacantBeds());

        $this->moveIn($second, $room)->assertSessionHas('error', 'Room 204 is full. Choose a room with a free bed.');
        $this->assertNull($second->currentStay()->first());
    }

    public function test_a_closed_room_is_refused(): void
    {
        $room = Room::factory()->closed()->create(['code' => '303']);
        $tenant = Tenant::factory()->create();

        $this->moveIn($tenant, $room)->assertSessionHas('error', 'Room 303 is closed. Choose an open room.');
        $this->assertSame(0, Stay::count());
    }

    public function test_a_tenant_can_only_have_one_current_stay(): void
    {
        $tenant = Tenant::factory()->create(['full_name' => 'Andrea Villanueva']);
        Stay::factory()->for($tenant)->for(Room::factory()->create(['code' => '101']))->create();
        $other = Room::factory()->create();

        $this->moveIn($tenant, $other)
            ->assertSessionHas('error', 'Andrea Villanueva is already staying in room 101. Use Transfer room to move them.');

        $this->assertSame(1, $tenant->stays()->count());
    }

    public function test_move_in_date_cannot_be_in_the_future(): void
    {
        $this->moveIn(Tenant::factory()->create(), Room::factory()->create(), ['move_in_date' => today()->addDay()->toDateString()])
            ->assertSessionHas('error', 'The move-in date can’t be in the future. Record it on the day it happens.');

        $this->assertSame(0, Stay::count());
    }

    public function test_returning_tenant_cannot_move_in_before_their_last_move_out(): void
    {
        $tenant = Tenant::factory()->create();
        Stay::factory()->for($tenant)->create(['move_in_date' => today()->subMonths(6), 'move_out_date' => today()->subDays(10)]);

        $this->moveIn($tenant, Room::factory()->create(), ['move_in_date' => today()->subDays(20)->toDateString()])
            ->assertSessionHas('error');

        $this->moveIn($tenant, Room::factory()->create(), ['move_in_date' => today()->subDays(10)->toDateString()])
            ->assertSessionHas('success');
    }

    public function test_returning_tenant_gets_their_login_back(): void
    {
        $user = User::factory()->tenant()->inactive()->create();
        $tenant = Tenant::factory()->create(['user_id' => $user->id]);
        Stay::factory()->ended()->for($tenant)->create();

        $this->moveIn($tenant, Room::factory()->create())->assertSessionHas('success');

        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_move_in_is_validated(): void
    {
        $this->actingAs($this->staff)->post('/stays', ['deposit_amount' => '-5'])
            ->assertSessionHasErrors([
                'tenant_id' => 'Choose the tenant who is moving in.',
                'room_id' => 'Choose a room with a free bed.',
                'move_in_date' => 'Enter the move-in date.',
                'deposit_amount' => 'The deposit can’t be negative.',
            ]);
    }

    public function test_form_offers_only_tenants_without_a_room_and_rooms_with_a_free_bed(): void
    {
        $housed = Tenant::factory()->create(['full_name' => 'Housed Person']);
        $full = Room::factory()->capacity(1)->create(['code' => 'FULL1']);
        Stay::factory()->for($housed)->for($full)->create();
        Tenant::factory()->create(['full_name' => 'Waiting Person']);
        Room::factory()->capacity(2)->create(['code' => 'OPEN1']);
        Room::factory()->closed()->create(['code' => 'SHUT1']);

        $this->actingAs($this->staff)->get('/stays/create')
            ->assertOk()
            ->assertSee('Waiting Person')
            ->assertDontSee('Housed Person')
            ->assertSee('Room OPEN1')
            ->assertDontSee('Room FULL1')
            ->assertDontSee('Room SHUT1');
    }

    public function test_tenants_cannot_move_anyone_in(): void
    {
        $user = User::factory()->tenant()->create();

        $this->actingAs($user)->get('/stays/create')->assertForbidden();
        $this->actingAs($user)->post('/stays', [])->assertForbidden();
    }
}
