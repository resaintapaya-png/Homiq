<?php

namespace Tests\Feature\Rooms;

use App\Models\Room;
use App\Models\Stay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomListTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->staff = User::factory()->staff()->create();
    }

    public function test_list_shows_rooms_with_derived_status(): void
    {
        $full = Room::factory()->capacity(1)->create(['code' => '101', 'floor' => 1]);
        Stay::factory()->for($full)->create();
        Room::factory()->capacity(2)->create(['code' => '102', 'floor' => 1]);
        Room::factory()->closed()->create(['code' => '103', 'floor' => 1]);

        $this->actingAs($this->staff)->get('/rooms')
            ->assertOk()
            ->assertSeeInOrder(['101', 'Full', '102', 'Has vacancy', '103', 'Closed'])
            ->assertSee('1 of 3 beds taken in open rooms');
    }

    public function test_board_groups_rooms_by_floor(): void
    {
        Room::factory()->create(['code' => '101', 'floor' => 1]);
        Room::factory()->create(['code' => '201', 'floor' => 2]);

        $this->actingAs($this->staff)->get('/rooms?view=board')
            ->assertOk()
            ->assertSeeInOrder(['Floor 1', '101', 'Floor 2', '201']);
    }

    public function test_status_filters(): void
    {
        $full = Room::factory()->capacity(1)->create(['code' => 'F1']);
        Stay::factory()->for($full)->create();
        Room::factory()->capacity(2)->create(['code' => 'V1']);
        Room::factory()->closed()->create(['code' => 'C1']);

        $this->actingAs($this->staff)->get('/rooms?status=vacancy')
            ->assertSee('>V1<', false)->assertDontSee('>F1<', false)->assertDontSee('>C1<', false);
        $this->actingAs($this->staff)->get('/rooms?status=full')
            ->assertSee('>F1<', false)->assertDontSee('>V1<', false)->assertDontSee('>C1<', false);
        $this->actingAs($this->staff)->get('/rooms?status=closed')
            ->assertSee('>C1<', false)->assertDontSee('>V1<', false)->assertDontSee('>F1<', false);
    }

    public function test_search_and_floor_filter(): void
    {
        Room::factory()->create(['code' => '101', 'name' => 'Garden Room', 'floor' => 1]);
        Room::factory()->create(['code' => '305', 'name' => 'Loft', 'floor' => 3]);

        $this->actingAs($this->staff)->get('/rooms?search=garden')->assertSee('Garden Room')->assertDontSee('Loft');
        $this->actingAs($this->staff)->get('/rooms?floor=3')->assertSee('Loft')->assertDontSee('Garden Room');
    }

    public function test_list_is_paginated_by_twenty(): void
    {
        foreach (range(1, 21) as $n) {
            Room::factory()->create(['code' => sprintf('R%02d', $n), 'floor' => 1]);
        }

        $this->actingAs($this->staff)->get('/rooms')->assertSee('R20')->assertDontSee('R21')->assertSee('1–20 of 21');
        $this->actingAs($this->staff)->get('/rooms?page=2')->assertSee('R21');
    }

    public function test_empty_state_invites_adding_a_room(): void
    {
        $this->actingAs($this->staff)->get('/rooms')->assertSee('No rooms yet')->assertSee('Add room');
    }

    public function test_vacancy_scopes(): void
    {
        $open = Room::factory()->capacity(2)->create();
        Stay::factory()->for($open)->create();
        $full = Room::factory()->capacity(1)->create();
        Stay::factory()->for($full)->create();
        Room::factory()->closed()->create();

        $this->assertEquals([$open->id], Room::withVacancy()->pluck('id')->all());
        $this->assertEquals([$full->id], Room::full()->pluck('id')->all());
    }
}
