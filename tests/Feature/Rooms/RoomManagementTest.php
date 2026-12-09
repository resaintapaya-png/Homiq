<?php

namespace Tests\Feature\Rooms;

use App\Enums\RoomStatus;
use App\Models\Room;
use App\Models\Stay;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomManagementTest extends TestCase
{
    use RefreshDatabase;

    private function validRoom(array $overrides = []): array
    {
        return [
            'code' => '101',
            'name' => 'Garden Room',
            'floor' => 1,
            'capacity' => 2,
            'monthly_rate' => '3,500.00',
            'amenities' => 'Aircon, own CR',
            'notes' => '',
            ...$overrides,
        ];
    }

    public function test_staff_can_add_a_room_and_it_opens_straight_away(): void
    {
        $staff = User::factory()->staff()->create();

        $response = $this->actingAs($staff)->post('/rooms', $this->validRoom(['code' => '2b']));

        $room = Room::firstOrFail();
        $response->assertRedirect(route('rooms.show', $room))->assertSessionHas('success', 'Room 2B was added.');
        $this->assertSame('2B', $room->code);
        $this->assertSame('3500.00', $room->monthly_rate);
        $this->assertSame(RoomStatus::Open, $room->status);
    }

    public function test_room_requires_code_floor_beds_and_rate(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post('/rooms', [])
            ->assertSessionHasErrors([
                'code' => 'Enter a room code, like 101.',
                'floor' => 'Enter the floor number. Use 0 for the ground floor.',
                'capacity' => 'Enter how many beds the room has.',
                'monthly_rate' => 'Enter the monthly rate per bed.',
            ]);

        $this->assertSame(0, Room::count());
    }

    public function test_room_values_are_validated(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post('/rooms', $this->validRoom(['code' => '1 01!', 'capacity' => 0, 'monthly_rate' => '0', 'floor' => -1]))
            ->assertSessionHasErrors(['code', 'capacity', 'monthly_rate', 'floor']);
    }

    public function test_room_code_must_be_unique(): void
    {
        Room::factory()->create(['code' => '101']);

        $this->actingAs(User::factory()->staff()->create())
            ->post('/rooms', $this->validRoom(['code' => '101']))
            ->assertSessionHasErrors(['code' => 'Another room already uses this code.']);
    }

    public function test_a_room_can_keep_its_own_code_when_edited(): void
    {
        $room = Room::factory()->create(['code' => '101', 'capacity' => 2]);

        $this->actingAs(User::factory()->staff()->create())
            ->put("/rooms/{$room->id}", ['code' => '101', 'floor' => 1, 'capacity' => 4, 'name' => 'Corner Room'])
            ->assertRedirect(route('rooms.show', $room))
            ->assertSessionHasNoErrors();

        $this->assertSame(4, $room->fresh()->capacity);
        $this->assertSame('Corner Room', $room->fresh()->name);
    }

    public function test_editing_details_never_changes_rate_or_status(): void
    {
        $room = Room::factory()->create(['monthly_rate' => 3000]);

        $this->actingAs(User::factory()->admin()->create())
            ->put("/rooms/{$room->id}", ['code' => $room->code, 'floor' => 1, 'capacity' => 2, 'monthly_rate' => 9999, 'status' => 'closed']);

        $this->assertSame('3000.00', $room->fresh()->monthly_rate);
        $this->assertSame(RoomStatus::Open, $room->fresh()->status);
    }

    public function test_capacity_cannot_go_below_current_tenants(): void
    {
        $room = Room::factory()->capacity(4)->create(['code' => '204']);
        Stay::factory()->count(3)->for($room)->create();

        $this->actingAs(User::factory()->staff()->create())
            ->from(route('rooms.edit', $room))
            ->put("/rooms/{$room->id}", ['code' => '204', 'floor' => 2, 'capacity' => 2])
            ->assertRedirect(route('rooms.edit', $room))
            ->assertSessionHas('error', 'Room 204 has 3 tenants, so it needs at least 3 beds.');

        $this->assertSame(4, $room->fresh()->capacity);
    }

    public function test_capacity_can_drop_to_exactly_the_current_tenants(): void
    {
        $room = Room::factory()->capacity(4)->create();
        Stay::factory()->count(2)->for($room)->create();
        Stay::factory()->ended()->for($room)->create(); // past tenants don't count

        $this->actingAs(User::factory()->staff()->create())
            ->put("/rooms/{$room->id}", ['code' => $room->code, 'floor' => 1, 'capacity' => 2])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame(2, $room->fresh()->capacity);
    }

    public function test_admin_changes_the_rate_and_existing_stays_keep_theirs(): void
    {
        $room = Room::factory()->create(['monthly_rate' => 3500]);
        $stay = Stay::factory()->for($room)->create(['monthly_rate' => 3500]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch("/rooms/{$room->id}/rate", ['monthly_rate' => '4,000'])
            ->assertRedirect(route('rooms.show', $room))
            ->assertSessionHas('success');

        $this->assertSame('4000.00', $room->fresh()->monthly_rate);
        $this->assertSame('3500.00', $stay->fresh()->monthly_rate);
    }

    public function test_rate_change_is_validated(): void
    {
        $room = Room::factory()->create(['monthly_rate' => 3500]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch("/rooms/{$room->id}/rate", ['monthly_rate' => 'abc'])
            ->assertSessionHasErrors('monthly_rate');

        $this->assertSame('3500.00', $room->fresh()->monthly_rate);
    }

    public function test_staff_cannot_change_rates_close_reopen_or_delete(): void
    {
        $staff = User::factory()->staff()->create();
        $room = Room::factory()->create();

        $this->actingAs($staff)->patch("/rooms/{$room->id}/rate", ['monthly_rate' => 1])->assertForbidden();
        $this->actingAs($staff)->patch("/rooms/{$room->id}/close")->assertForbidden();
        $this->actingAs($staff)->patch("/rooms/{$room->id}/reopen")->assertForbidden();
        $this->actingAs($staff)->delete("/rooms/{$room->id}")->assertForbidden();

        $this->assertModelExists($room);
        $this->assertSame(RoomStatus::Open, $room->fresh()->status);
    }

    public function test_staff_do_not_see_admin_room_actions(): void
    {
        $room = Room::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->get("/rooms/{$room->id}")
            ->assertOk()
            ->assertDontSee('Change rate')
            ->assertDontSee('Close room');

        $this->actingAs(User::factory()->admin()->create())
            ->get("/rooms/{$room->id}")
            ->assertSee('Change rate')
            ->assertSee('Close room')
            ->assertSee('Delete room');
    }

    public function test_admin_closes_an_empty_room_and_reopens_it(): void
    {
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create();
        Stay::factory()->ended()->for($room)->create();

        $this->actingAs($admin)->patch("/rooms/{$room->id}/close")->assertSessionHas('success');
        $this->assertSame(RoomStatus::Closed, $room->fresh()->status);

        $this->actingAs($admin)->patch("/rooms/{$room->id}/reopen")->assertSessionHas('success');
        $this->assertSame(RoomStatus::Open, $room->fresh()->status);
    }

    public function test_a_room_with_tenants_cannot_be_closed(): void
    {
        $room = Room::factory()->create(['code' => '305']);
        Stay::factory()->for($room)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch("/rooms/{$room->id}/close")
            ->assertSessionHas('error', 'Room 305 still has 1 tenant. Move them out or transfer them before closing the room.');

        $this->assertSame(RoomStatus::Open, $room->fresh()->status);
    }

    public function test_admin_can_delete_a_room_without_history(): void
    {
        $room = Room::factory()->create(['code' => '999']);

        $this->actingAs(User::factory()->admin()->create())
            ->delete("/rooms/{$room->id}")
            ->assertRedirect(route('rooms.index'))
            ->assertSessionHas('success', 'Room 999 was deleted.');

        $this->assertModelMissing($room);
    }

    public function test_a_room_with_stay_history_cannot_be_deleted(): void
    {
        $room = Room::factory()->create(['code' => '102']);
        Stay::factory()->ended()->for($room)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete("/rooms/{$room->id}")
            ->assertSessionHas('error', 'Room 102 has stay history, so it can’t be deleted. Close it instead to stop new move-ins.');

        $this->assertModelExists($room);
    }

    public function test_tenants_cannot_reach_room_pages(): void
    {
        $tenant = User::factory()->tenant()->create();
        $room = Room::factory()->create();

        $this->actingAs($tenant)->get('/rooms')->assertForbidden();
        $this->actingAs($tenant)->get("/rooms/{$room->id}")->assertForbidden();
        $this->actingAs($tenant)->post('/rooms', $this->validRoom())->assertForbidden();
    }

    public function test_guests_are_redirected_from_room_pages(): void
    {
        $this->get('/rooms')->assertRedirect('/login');
        $this->get('/rooms/create')->assertRedirect('/login');
    }

    public function test_room_detail_shows_current_tenants_free_beds_and_history(): void
    {
        $room = Room::factory()->capacity(4)->create(['code' => '201']);
        $current = Tenant::factory()->create(['full_name' => 'Andrea Villanueva']);
        $former = Tenant::factory()->create(['full_name' => 'Paolo Ramirez']);
        Stay::factory()->for($room)->for($current)->create();
        Stay::factory()->ended()->for($room)->for($former)->create();

        $this->actingAs(User::factory()->staff()->create())
            ->get("/rooms/{$room->id}")
            ->assertOk()
            ->assertSee('Andrea Villanueva')
            ->assertSee('Paolo Ramirez')
            ->assertSee('1 of 4 beds taken')
            ->assertSee('Has vacancy');
    }
}
