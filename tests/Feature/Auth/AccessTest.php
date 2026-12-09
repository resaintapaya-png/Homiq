<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // A stand-in admin-only route, so the role middleware can be tested before M6 adds real ones.
        Route::middleware(['web', 'auth', 'active', 'role:admin'])
            ->get('/_test/admin-only', fn () => 'admin area');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function protectedPages(): array
    {
        return [
            'dashboard' => ['/dashboard'],
            'portal' => ['/portal'],
            'admin route' => ['/_test/admin-only'],
        ];
    }

    #[DataProvider('protectedPages')]
    public function test_guests_are_redirected_to_login(string $url): void
    {
        $this->get($url)->assertRedirect('/login');
    }

    public function test_root_sends_guests_to_login_and_users_home(): void
    {
        $this->get('/')->assertRedirect('/login');

        $this->actingAs(User::factory()->admin()->create())->get('/')->assertRedirect('/dashboard');
        $this->actingAs(User::factory()->tenant()->create())->get('/')->assertRedirect('/portal');
    }

    public function test_tenants_are_forbidden_from_staff_pages(): void
    {
        $this->actingAs(User::factory()->tenant()->create())
            ->get('/dashboard')
            ->assertForbidden();
    }

    public function test_staff_and_admin_are_forbidden_from_the_tenant_portal(): void
    {
        $this->actingAs(User::factory()->staff()->create())->get('/portal')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/portal')->assertForbidden();
    }

    public function test_staff_are_forbidden_from_admin_routes(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get('/_test/admin-only')
            ->assertForbidden();
    }

    public function test_admin_can_open_admin_routes(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/_test/admin-only')
            ->assertOk()
            ->assertSee('admin area');
    }

    public function test_staff_shell_shows_the_user_and_sign_out(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Marivic Santos']);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Marivic Santos')
            ->assertSee('Admin')
            ->assertSee('Sign out')
            ->assertSee(route('logout'), false);
    }

    public function test_portal_greets_the_tenant_by_first_name(): void
    {
        $tenant = User::factory()->tenant()->create(['name' => 'Andrea Villanueva']);

        $this->actingAs($tenant)
            ->get('/portal')
            ->assertOk()
            ->assertSee('Andrea')
            ->assertSee('Your account isn’t linked to a room yet');
    }

    public function test_deactivated_user_is_signed_out_on_their_next_request(): void
    {
        $user = User::factory()->staff()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk();

        $user->update(['is_active' => false]);

        $this->get('/dashboard')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_deactivated_tenant_is_signed_out_of_the_portal(): void
    {
        $tenant = User::factory()->tenant()->create();

        $this->actingAs($tenant)->get('/portal')->assertOk();

        $tenant->update(['is_active' => false]);

        $this->get('/portal')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_forbidden_page_uses_the_branded_error_view(): void
    {
        $this->actingAs(User::factory()->tenant()->create())
            ->get('/dashboard')
            ->assertForbidden()
            ->assertSee('This page isn’t open to your account')
            ->assertSee('Go to my home page');
    }
}
