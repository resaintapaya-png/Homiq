<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmptyDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_with_no_data_shows_plain_empty_states(): void
    {
        $this->actingAs(User::factory()->staff()->create())->get('/dashboard')
            ->assertOk()
            ->assertSee('Add rooms to start tracking occupancy.')
            ->assertSee('No rooms yet')
            ->assertSee('Nothing outstanding')
            ->assertSee('Nothing overdue.')
            ->assertSee('No open requests.');
    }
}
