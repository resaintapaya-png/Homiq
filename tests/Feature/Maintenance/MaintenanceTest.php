<?php

namespace Tests\Feature\Maintenance;

use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use App\Models\MaintenanceRequest;
use App\Models\Room;
use App\Models\Stay;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->staff = User::factory()->staff()->create();
    }

    /** @return array{0: User, 1: Tenant, 2: Room} */
    private function resident(): array
    {
        $user = User::factory()->tenant()->create();
        $tenant = Tenant::factory()->create(['user_id' => $user->id]);
        $room = Room::factory()->create(['code' => '204']);
        Stay::factory()->for($tenant)->for($room)->create();

        return [$user, $tenant, $room];
    }

    // ---------------------------------------------------------------- tenants

    public function test_a_tenant_reports_a_problem_for_their_own_room(): void
    {
        [$user, $tenant, $room] = $this->resident();
        $otherRoom = Room::factory()->create();

        $this->actingAs($user)->post('/portal/requests', [
            'title' => 'Bathroom faucet is leaking',
            'description' => 'Dripping since last night.',
            'priority' => 'urgent',
            'room_id' => $otherRoom->id, // ignored: always their current room
        ])->assertSessionHas('success');

        $request = MaintenanceRequest::sole();
        $this->assertSame($room->id, $request->room_id);
        $this->assertSame($tenant->id, $request->tenant_id);
        $this->assertSame(MaintenancePriority::Urgent, $request->priority);
        $this->assertSame(MaintenanceStatus::Open, $request->status);
        $this->assertSame($user->id, $request->created_by);
    }

    public function test_a_tenant_without_a_current_stay_cannot_report(): void
    {
        $user = User::factory()->tenant()->create();
        $tenant = Tenant::factory()->create(['user_id' => $user->id]);
        Stay::factory()->for($tenant)->ended()->create();

        $this->actingAs($user)->get('/portal/requests/create')->assertForbidden();
        $this->actingAs($user)->post('/portal/requests', ['title' => 'Leak', 'priority' => 'normal'])->assertForbidden();
        $this->assertSame(0, MaintenanceRequest::count());
    }

    public function test_request_form_is_validated(): void
    {
        [$user] = $this->resident();

        $this->actingAs($user)->post('/portal/requests', ['title' => '', 'priority' => 'whenever'])
            ->assertSessionHasErrors([
                'title' => 'Say in a few words what the problem is.',
                'priority' => 'Choose how urgent it is.',
            ]);
    }

    public function test_a_tenant_sees_their_own_requests_and_cannot_change_them(): void
    {
        [$user, $tenant, $room] = $this->resident();
        $mine = MaintenanceRequest::factory()->for($tenant)->for($room)->create(['title' => 'Light is out']);
        $other = MaintenanceRequest::factory()->for(Tenant::factory())->create(['title' => 'Someone else’s sink']);

        $this->actingAs($user)->get('/portal/requests')->assertOk()->assertSee('Light is out')->assertDontSee('Someone else’s sink');
        $this->actingAs($user)->get("/portal/requests/{$mine->id}")->assertOk()->assertSee('Light is out')->assertDontSee('Mark resolved');
        $this->actingAs($user)->get("/portal/requests/{$other->id}")->assertForbidden();

        $this->actingAs($user)->put("/maintenance/{$mine->id}/status", ['status' => 'resolved', 'resolution_note' => 'Fixed it myself'])
            ->assertForbidden();
        $this->actingAs($user)->get('/maintenance')->assertForbidden();
        $this->assertSame(MaintenanceStatus::Open, $mine->fresh()->status);
    }

    public function test_a_tenant_sees_the_resolution_note(): void
    {
        [$user, $tenant, $room] = $this->resident();
        $request = MaintenanceRequest::factory()->for($tenant)->for($room)->resolved()
            ->create(['resolution_note' => 'Replaced the washer on the faucet.']);

        $this->actingAs($user)->get("/portal/requests/{$request->id}")
            ->assertSee('What the office did')->assertSee('Replaced the washer on the faucet.');
    }

    // ---------------------------------------------------------------- staff

    public function test_staff_log_a_request_for_any_room(): void
    {
        $room = Room::factory()->create();

        $this->actingAs($this->staff)->post('/maintenance', [
            'room_id' => $room->id, 'title' => 'Hallway light is out', 'priority' => 'low',
        ])->assertSessionHas('success', 'Request logged.');

        $request = MaintenanceRequest::sole();
        $this->assertSame($room->id, $request->room_id);
        $this->assertNull($request->tenant_id);
        $this->assertSame($this->staff->name, $request->reporterName());
    }

    public function test_staff_can_log_on_behalf_of_a_tenant_living_in_that_room_only(): void
    {
        [, $tenant, $room] = $this->resident();
        $elsewhere = Room::factory()->create(['code' => '305']);

        $this->actingAs($this->staff)->post('/maintenance', [
            'room_id' => $elsewhere->id, 'tenant_id' => $tenant->id, 'title' => 'Leak', 'priority' => 'normal',
        ])->assertSessionHas('error', 'That tenant doesn’t live in room 305. Choose one of its current tenants, or leave the tenant blank.');
        $this->assertSame(0, MaintenanceRequest::count());

        $this->actingAs($this->staff)->post('/maintenance', [
            'room_id' => $room->id, 'tenant_id' => $tenant->id, 'title' => 'Leak', 'priority' => 'normal',
        ])->assertSessionHas('success');
        $this->assertSame($tenant->id, MaintenanceRequest::sole()->tenant_id);
    }

    public function test_status_flow_open_in_progress_resolved(): void
    {
        $request = MaintenanceRequest::factory()->create();

        $this->actingAs($this->staff)->put("/maintenance/{$request->id}/status", ['status' => 'in_progress'])
            ->assertSessionHas('success', 'Marked in progress.');
        $request->refresh();
        $this->assertSame(MaintenanceStatus::InProgress, $request->status);
        $this->assertNotNull($request->started_at);

        $this->actingAs($this->staff)->put("/maintenance/{$request->id}/status", ['status' => 'resolved', 'resolution_note' => 'Tightened the fan mount.'])
            ->assertSessionHas('success');
        $request->refresh();
        $this->assertSame(MaintenanceStatus::Resolved, $request->status);
        $this->assertSame('Tightened the fan mount.', $request->resolution_note);
        $this->assertSame($this->staff->id, $request->resolved_by);
        $this->assertNotNull($request->resolved_at);
    }

    public function test_resolving_needs_a_note(): void
    {
        $request = MaintenanceRequest::factory()->inProgress()->create();

        $this->actingAs($this->staff)->put("/maintenance/{$request->id}/status", ['status' => 'resolved', 'resolution_note' => ''])
            ->assertSessionHasErrors(['resolution_note' => 'Say what was done before marking it resolved.']);

        $this->assertSame(MaintenanceStatus::InProgress, $request->fresh()->status);
    }

    public function test_status_only_moves_forward(): void
    {
        $inProgress = MaintenanceRequest::factory()->inProgress()->create();
        $resolved = MaintenanceRequest::factory()->resolved()->create();

        $this->actingAs($this->staff)->put("/maintenance/{$inProgress->id}/status", ['status' => 'in_progress'])
            ->assertSessionHas('error', 'This request is already In progress.');
        $this->actingAs($this->staff)->put("/maintenance/{$resolved->id}/status", ['status' => 'resolved', 'resolution_note' => 'Again'])
            ->assertSessionHas('error', 'This request is already resolved.');
        $this->actingAs($this->staff)->put("/maintenance/{$inProgress->id}/status", ['status' => 'open'])
            ->assertSessionHasErrors('status');
    }

    public function test_a_quick_fix_can_go_straight_to_resolved(): void
    {
        $request = MaintenanceRequest::factory()->create();

        $this->actingAs($this->staff)->put("/maintenance/{$request->id}/status", ['status' => 'resolved', 'resolution_note' => 'Reset the breaker.']);

        $request->refresh();
        $this->assertSame(MaintenanceStatus::Resolved, $request->status);
        $this->assertNotNull($request->started_at);
    }

    public function test_board_groups_by_status_with_urgent_first(): void
    {
        MaintenanceRequest::factory()->create(['title' => 'Normal one', 'created_at' => now()->subDays(3)]);
        MaintenanceRequest::factory()->urgent()->create(['title' => 'Urgent one', 'created_at' => now()->subDay()]);
        MaintenanceRequest::factory()->create(['title' => 'Low one', 'priority' => MaintenancePriority::Low, 'created_at' => now()->subDays(5)]);
        MaintenanceRequest::factory()->inProgress()->create(['title' => 'Being fixed']);
        MaintenanceRequest::factory()->resolved()->create(['title' => 'All done']);

        $this->actingAs($this->staff)->get('/maintenance')
            ->assertOk()
            ->assertSeeInOrder(['Urgent one', 'Normal one', 'Low one', 'Being fixed', 'All done']);
    }

    public function test_status_list_filters_and_paginates(): void
    {
        MaintenanceRequest::factory()->count(22)->create();
        MaintenanceRequest::factory()->urgent()->create(['title' => 'Water heater is broken']);

        $this->actingAs($this->staff)->get('/maintenance')->assertSee('See all 23');
        $this->actingAs($this->staff)->get('/maintenance?status=open')->assertOk()->assertSee('Open requests')->assertSee('Next');
        $this->actingAs($this->staff)->get('/maintenance?status=open&priority=urgent')
            ->assertSee('Water heater is broken')->assertDontSee('Next');
        $this->actingAs($this->staff)->get('/maintenance?search=heater')->assertSee('Water heater is broken');
    }

    public function test_staff_pages_render(): void
    {
        $request = MaintenanceRequest::factory()->create();

        $this->actingAs($this->staff)->get('/maintenance/create')->assertOk()->assertSee('Log a request');
        $this->actingAs($this->staff)->get("/maintenance/{$request->id}")->assertOk()->assertSee('Start work')->assertSee('Mark resolved');
    }
}
