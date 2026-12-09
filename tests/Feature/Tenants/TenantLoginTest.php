<?php

namespace Tests\Feature\Tenants;

use App\Enums\UserRole;
use App\Models\Stay;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantLoginTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->staff = User::factory()->staff()->create();
    }

    public function test_staff_create_a_portal_login_and_see_the_password_once(): void
    {
        $tenant = Tenant::factory()->create(['full_name' => 'Andrea Villanueva']);
        Stay::factory()->for($tenant)->create();

        $response = $this->actingAs($this->staff)
            ->post("/tenants/{$tenant->id}/login", ['login_email' => ' Andrea@Example.com ']);

        $response->assertRedirect(route('tenants.show', $tenant))->assertSessionHas('success', 'Portal login created.');
        $password = session('portal_credentials')['password'];

        $user = $tenant->fresh()->user;
        $this->assertSame('andrea@example.com', $user->email);
        $this->assertSame(UserRole::Tenant, $user->role);
        $this->assertSame('Andrea Villanueva', $user->name);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertSame(10, strlen($password));

        // Shown on the next page, then gone.
        $this->get(route('tenants.show', $tenant))->assertSee($password);
        $this->get(route('tenants.show', $tenant))->assertDontSee($password);

        // The tenant can now sign in to the portal.
        $this->post('/logout');
        $this->post('/login', ['email' => 'andrea@example.com', 'password' => $password])->assertRedirect('/portal');
    }

    public function test_login_email_must_be_unused(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $tenant = Tenant::factory()->create();

        $this->actingAs($this->staff)
            ->post("/tenants/{$tenant->id}/login", ['login_email' => 'taken@example.com'])
            ->assertSessionHasErrors(['login_email' => 'This email is already used by another login.']);

        $this->assertNull($tenant->fresh()->user_id);
    }

    public function test_a_second_login_cannot_be_created(): void
    {
        $user = User::factory()->tenant()->create();
        $tenant = Tenant::factory()->create(['user_id' => $user->id, 'full_name' => 'Andrea Villanueva']);

        $this->actingAs($this->staff)
            ->post("/tenants/{$tenant->id}/login", ['login_email' => 'new@example.com'])
            ->assertSessionHas('error', 'Andrea Villanueva already has a portal login. Reset the password instead.');

        $this->assertSame(2, User::count());
    }

    public function test_former_tenants_cannot_get_a_login(): void
    {
        $tenant = Tenant::factory()->create(['full_name' => 'Paolo Ramirez']);
        Stay::factory()->ended()->for($tenant)->create();

        $this->actingAs($this->staff)
            ->post("/tenants/{$tenant->id}/login", ['login_email' => 'paolo@example.com'])
            ->assertSessionHas('error', 'Paolo Ramirez has moved out, so they no longer have portal access.');

        $this->assertNull($tenant->fresh()->user_id);
    }

    public function test_reset_sets_a_new_password_shown_once(): void
    {
        $user = User::factory()->tenant()->create();
        $tenant = Tenant::factory()->create(['user_id' => $user->id]);
        Stay::factory()->for($tenant)->create();

        $this->actingAs($this->staff)->put("/tenants/{$tenant->id}/login")
            ->assertSessionHas('success', 'Password reset.');

        $password = session('portal_credentials')['password'];
        $this->assertTrue(Hash::check($password, $user->fresh()->password));
        $this->assertFalse(Hash::check('password', $user->fresh()->password));
    }

    public function test_reset_needs_an_existing_login(): void
    {
        $tenant = Tenant::factory()->create(['full_name' => 'Andrea Villanueva']);

        $this->actingAs($this->staff)->put("/tenants/{$tenant->id}/login")
            ->assertSessionHas('error', 'Andrea Villanueva doesn’t have a portal login yet. Create one first.');
    }

    public function test_tenants_cannot_create_or_reset_logins(): void
    {
        $user = User::factory()->tenant()->create();
        $tenant = Tenant::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->put("/tenants/{$tenant->id}/login")->assertForbidden();
        $this->actingAs($user)->post("/tenants/{$tenant->id}/login", ['login_email' => 'x@example.com'])->assertForbidden();
    }
}
