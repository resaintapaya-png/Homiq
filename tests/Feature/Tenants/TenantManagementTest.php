<?php

namespace Tests\Feature\Tenants;

use App\Models\Room;
use App\Models\Stay;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->staff = User::factory()->staff()->create();
    }

    private function validTenant(array $overrides = []): array
    {
        return [
            'full_name' => 'Andrea Villanueva',
            'phone' => '0917 123 4567',
            'email' => 'andrea@example.com',
            'home_address' => '12 Rizal St., Brgy. San Isidro, Tacloban City',
            'emergency_contact_name' => 'Lorna Villanueva',
            'emergency_contact_phone' => '0918 765 4321',
            'school_or_work' => 'University of Santo Tomas',
            'notes' => '',
            ...$overrides,
        ];
    }

    public function test_staff_can_add_a_tenant(): void
    {
        $response = $this->actingAs($this->staff)->post('/tenants', $this->validTenant());

        $tenant = Tenant::firstOrFail();
        $response->assertRedirect(route('tenants.show', $tenant))->assertSessionHas('success', 'Andrea Villanueva was added.');
        $this->assertSame('0917 123 4567', $tenant->phone);
        $this->assertNull($tenant->notes);
        $this->assertNull($tenant->user_id);
    }

    public function test_required_tenant_details(): void
    {
        $this->actingAs($this->staff)->post('/tenants', [])->assertSessionHasErrors([
            'full_name' => 'Enter the tenant’s full name.',
            'phone' => 'Enter a mobile number, like 0917 123 4567.',
            'home_address' => 'Enter the tenant’s home address.',
            'emergency_contact_name' => 'Enter who to call in an emergency.',
            'emergency_contact_phone' => 'Enter the emergency contact’s number.',
        ]);
    }

    public function test_phone_and_email_formats_are_checked(): void
    {
        $this->actingAs($this->staff)
            ->post('/tenants', $this->validTenant(['phone' => 'call me', 'email' => 'not-an-email']))
            ->assertSessionHasErrors(['phone', 'email']);
    }

    public function test_a_tenant_cannot_be_given_a_login_through_the_form(): void
    {
        $other = User::factory()->tenant()->create();

        $this->actingAs($this->staff)->post('/tenants', $this->validTenant(['user_id' => $other->id]));

        $this->assertNull(Tenant::firstOrFail()->user_id);
    }

    public function test_staff_can_edit_a_tenant_and_the_login_name_follows(): void
    {
        $user = User::factory()->tenant()->create(['name' => 'Andrea Villanueva']);
        $tenant = Tenant::factory()->create(['full_name' => 'Andrea Villanueva', 'user_id' => $user->id]);

        $this->actingAs($this->staff)
            ->put("/tenants/{$tenant->id}", $this->validTenant(['full_name' => 'Andrea Mae Villanueva']))
            ->assertRedirect(route('tenants.show', $tenant));

        $this->assertSame('Andrea Mae Villanueva', $tenant->fresh()->full_name);
        $this->assertSame('Andrea Mae Villanueva', $user->fresh()->name);
    }

    public function test_search_by_name_or_phone(): void
    {
        Tenant::factory()->create(['full_name' => 'Andrea Villanueva', 'phone' => '09171234567']);
        Tenant::factory()->create(['full_name' => 'Paolo Ramirez', 'phone' => '0998 555 0000']);

        $this->actingAs($this->staff)->get('/tenants?search=andrea')->assertSee('Andrea Villanueva')->assertDontSee('Paolo Ramirez');
        $this->actingAs($this->staff)->get('/tenants?search=0998')->assertSee('Paolo Ramirez')->assertDontSee('Andrea Villanueva');
        $this->actingAs($this->staff)->get('/tenants?search=0917 123')->assertSee('Andrea Villanueva')->assertDontSee('Paolo Ramirez');
    }

    public function test_filter_current_former_and_not_moved_in(): void
    {
        $current = Tenant::factory()->create(['full_name' => 'Current Person']);
        Stay::factory()->for($current)->create();
        $former = Tenant::factory()->create(['full_name' => 'Former Person']);
        Stay::factory()->ended()->for($former)->create();
        Tenant::factory()->create(['full_name' => 'Waiting Person']);

        $this->actingAs($this->staff)->get('/tenants?status=current')
            ->assertSee('Current Person')->assertDontSee('Former Person')->assertDontSee('Waiting Person');
        $this->actingAs($this->staff)->get('/tenants?status=former')
            ->assertSee('Former Person')->assertDontSee('Current Person')->assertDontSee('Waiting Person');
        $this->actingAs($this->staff)->get('/tenants?status=not_moved_in')
            ->assertSee('Waiting Person')->assertDontSee('Current Person')->assertDontSee('Former Person');
        $this->actingAs($this->staff)->get('/tenants')
            ->assertSee('1 tenant is staying with you now.');
    }

    public function test_tenant_list_is_paginated_by_twenty(): void
    {
        foreach (range(1, 21) as $n) {
            Tenant::factory()->create(['full_name' => sprintf('Tenant %02d', $n)]);
        }

        $this->actingAs($this->staff)->get('/tenants')->assertSee('Tenant 20')->assertDontSee('Tenant 21');
        $this->actingAs($this->staff)->get('/tenants?page=2')->assertSee('Tenant 21');
    }

    public function test_detail_shows_current_room_and_stay_history(): void
    {
        $tenant = Tenant::factory()->create(['full_name' => 'Andrea Villanueva']);
        $old = Room::factory()->create(['code' => '105']);
        $now = Room::factory()->create(['code' => '204']);
        Stay::factory()->ended()->for($tenant)->for($old)->create();
        Stay::factory()->for($tenant)->for($now)->create(['monthly_rate' => 3800]);

        $this->actingAs($this->staff)->get("/tenants/{$tenant->id}")
            ->assertOk()
            ->assertSee('Room 204')
            ->assertSee('₱3,800.00')
            ->assertSee('Room 105')
            ->assertSee('Current');
    }

    public function test_an_admin_deletes_a_tenant_without_stays_with_their_login(): void
    {
        $user = User::factory()->tenant()->create();
        $tenant = Tenant::factory()->create(['full_name' => 'Added By Mistake', 'user_id' => $user->id]);

        $this->actingAs(User::factory()->admin()->create())->delete("/tenants/{$tenant->id}")
            ->assertRedirect(route('tenants.index'))
            ->assertSessionHas('success', 'Added By Mistake was deleted.');

        $this->assertModelMissing($tenant);
        $this->assertModelMissing($user);
    }

    public function test_staff_cannot_delete_tenants(): void
    {
        $tenant = Tenant::factory()->create();

        $this->actingAs($this->staff)->get("/tenants/{$tenant->id}")->assertOk()->assertDontSee('Delete tenant');
        $this->actingAs($this->staff)->delete("/tenants/{$tenant->id}")->assertForbidden();
        $this->assertModelExists($tenant);
    }

    public function test_a_tenant_with_stay_history_cannot_be_deleted(): void
    {
        $tenant = Tenant::factory()->create(['full_name' => 'Paolo Ramirez']);
        Stay::factory()->ended()->for($tenant)->create();

        $this->actingAs(User::factory()->admin()->create())->delete("/tenants/{$tenant->id}")
            ->assertSessionHas('error', 'Paolo Ramirez has stay history, so their record is kept for billing and statements.');

        $this->assertModelExists($tenant);
    }

    public function test_tenant_role_cannot_reach_tenant_management(): void
    {
        $user = User::factory()->tenant()->create();
        $tenant = Tenant::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get('/tenants')->assertForbidden();
        $this->actingAs($user)->get("/tenants/{$tenant->id}")->assertForbidden();
        $this->actingAs($user)->put("/tenants/{$tenant->id}", $this->validTenant())->assertForbidden();
    }
}
