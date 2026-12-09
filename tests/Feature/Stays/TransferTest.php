<?php

namespace Tests\Feature\Stays;

use App\Enums\DepositStatus;
use App\Models\Room;
use App\Models\Stay;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Stay $stay;

    protected function setUp(): void
    {
        parent::setUp();
        $this->staff = User::factory()->staff()->create();
        $this->stay = Stay::factory()
            ->for(Tenant::factory()->create(['full_name' => 'Andrea Villanueva']))
            ->for(Room::factory()->capacity(2)->create(['code' => '101', 'monthly_rate' => 3500]))
            ->create(['move_in_date' => today()->subMonths(3), 'monthly_rate' => 3500, 'deposit_amount' => 3500]);
    }

    private function transfer(Room $room, array $overrides = [])
    {
        return $this->actingAs($this->staff)->post("/stays/{$this->stay->id}/transfer", [
            'room_id' => $room->id,
            'transfer_date' => today()->toDateString(),
            ...$overrides,
        ]);
    }

    public function test_transfer_ends_the_old_stay_and_starts_a_new_one_on_the_same_date(): void
    {
        $to = Room::factory()->capacity(1)->create(['code' => '204', 'monthly_rate' => 5200]);

        $this->transfer($to)
            ->assertRedirect(route('tenants.show', $this->stay->tenant))
            ->assertSessionHas('success', 'Andrea Villanueva moved to room 204.');

        $old = $this->stay->fresh();
        $new = $this->stay->tenant->currentStay()->firstOrFail();

        $this->assertSame(today()->toDateString(), $old->move_out_date->toDateString());
        $this->assertSame(DepositStatus::Transferred, $old->deposit_status);
        $this->assertSame('3500.00', $old->monthly_rate);

        $this->assertSame($to->id, $new->room_id);
        $this->assertSame(today()->toDateString(), $new->move_in_date->toDateString());
        $this->assertSame('5200.00', $new->monthly_rate); // the new room's rate is snapshotted
        $this->assertSame('3500.00', $new->deposit_amount); // the deposit carries over
        $this->assertSame(DepositStatus::Held, $new->deposit_status);

        $this->assertSame(1, $this->stay->tenant->stays()->whereNull('move_out_date')->count());
        $this->assertSame(2, $this->stay->room->vacantBeds());
    }

    public function test_transfer_to_a_full_room_is_refused_and_nothing_changes(): void
    {
        $full = Room::factory()->capacity(1)->create(['code' => '204']);
        Stay::factory()->for($full)->create();

        $this->transfer($full)->assertSessionHas('error', 'Room 204 is full. Choose a room with a free bed.');

        $this->assertTrue($this->stay->fresh()->isCurrent());
        $this->assertSame(1, $this->stay->tenant->stays()->count());
    }

    public function test_transfer_to_a_closed_room_is_refused(): void
    {
        $this->transfer(Room::factory()->closed()->create(['code' => '303']))
            ->assertSessionHas('error', 'Room 303 is closed. Choose an open room.');

        $this->assertTrue($this->stay->fresh()->isCurrent());
    }

    public function test_transfer_to_the_same_room_is_refused(): void
    {
        $this->transfer($this->stay->room)
            ->assertSessionHas('error', 'Andrea Villanueva is already in room 101. Choose a different room.');
    }

    public function test_transfer_date_cannot_be_before_move_in(): void
    {
        $this->transfer(Room::factory()->create(), ['transfer_date' => today()->subMonths(4)->toDateString()])
            ->assertSessionHas('error');

        $this->assertTrue($this->stay->fresh()->isCurrent());
    }

    public function test_portal_login_stays_active_after_a_transfer(): void
    {
        $user = User::factory()->tenant()->create();
        $this->stay->tenant->update(['user_id' => $user->id]);

        $this->transfer(Room::factory()->create())->assertSessionHas('success');

        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_transfer_form_lists_only_other_rooms_with_free_beds(): void
    {
        Room::factory()->create(['code' => 'OPEN2']);
        $full = Room::factory()->capacity(1)->create(['code' => 'FULL2']);
        Stay::factory()->for($full)->create();

        $this->actingAs($this->staff)->get("/stays/{$this->stay->id}/transfer")
            ->assertOk()
            ->assertSee('Room OPEN2')
            ->assertDontSee('Room FULL2')
            ->assertDontSee('Room 101:');
    }

    public function test_pages_offer_the_right_stay_actions(): void
    {
        $this->actingAs($this->staff)->get(route('tenants.show', $this->stay->tenant))
            ->assertSee(route('stays.transfer', $this->stay))
            ->assertSee(route('stays.move-out', $this->stay))
            ->assertDontSee(route('stays.create', ['tenant' => $this->stay->tenant_id]));

        $waiting = Tenant::factory()->create();
        $this->actingAs($this->staff)->get(route('tenants.show', $waiting))
            ->assertSee(route('stays.create', ['tenant' => $waiting->id]), false);

        // Room 101 has a free bed, so it offers a move-in; a full room does not.
        $this->actingAs($this->staff)->get(route('rooms.show', $this->stay->room))->assertSee('Move a tenant in');
        $full = Room::factory()->capacity(1)->create();
        Stay::factory()->for($full)->create();
        $this->actingAs($this->staff)->get(route('rooms.show', $full))->assertDontSee('Move a tenant in');
    }

    public function test_tenants_cannot_transfer_rooms(): void
    {
        $user = User::factory()->tenant()->create();

        $this->actingAs($user)->post("/stays/{$this->stay->id}/transfer", [])->assertForbidden();
    }
}
