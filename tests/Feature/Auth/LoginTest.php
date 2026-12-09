<?php

namespace Tests\Feature\Auth;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_without_registration_or_reset_links(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign in')
            ->assertSee(config('app.name'))
            ->assertSee('A Smarter Way to Manage Living.')
            ->assertDontSee('Register')
            ->assertDontSee('/register')
            ->assertDontSee('/forgot-password');
    }

    public function test_registration_and_password_reset_routes_do_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function roleHomes(): array
    {
        return [
            'admin lands on the dashboard' => ['admin', '/dashboard'],
            'staff lands on the dashboard' => ['staff', '/dashboard'],
            'tenant lands on the portal' => ['tenant', '/portal'],
        ];
    }

    #[DataProvider('roleHomes')]
    public function test_each_role_lands_on_its_own_home_after_login(string $role, string $home): void
    {
        $user = User::factory()->{$role}()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect($home);

        $this->assertAuthenticatedAs($user);
        $this->get($home)->assertOk();
    }

    public function test_wrong_password_is_refused(): void
    {
        $user = User::factory()->create();

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'That email and password don’t match our records.']);

        $this->assertGuest();
    }

    public function test_unknown_email_is_refused(): void
    {
        $this->post('/login', ['email' => 'nobody@homiq.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_email_and_password_are_required(): void
    {
        $this->post('/login', [])
            ->assertSessionHasErrors([
                'email' => 'Enter your email address.',
                'password' => 'Enter your password.',
            ]);
    }

    public function test_inactive_user_cannot_sign_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'This account is no longer active. Please contact the office.']);

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_too_many_failed_attempts(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < LoginRequest::MAX_ATTEMPTS; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }

        // Even the right password is refused while locked out.
        $response = $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $response->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Too many sign-in attempts.', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_successful_login_clears_failed_attempts(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertSame(0, RateLimiter::attempts(strtolower($user->email).'|127.0.0.1'));
    }

    public function test_intended_url_inside_the_users_area_is_honoured(): void
    {
        $user = User::factory()->staff()->create();

        $this->get('/dashboard')->assertRedirect('/login');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/dashboard');
    }

    public function test_intended_url_outside_the_users_area_is_ignored(): void
    {
        $tenant = User::factory()->tenant()->create();

        $this->get('/dashboard')->assertRedirect('/login');

        $this->post('/login', ['email' => $tenant->email, 'password' => 'password'])
            ->assertRedirect('/portal');
    }

    public function test_signed_in_user_visiting_login_is_sent_home(): void
    {
        $this->actingAs(User::factory()->tenant()->create())
            ->get('/login')
            ->assertRedirect('/portal');

        $this->actingAs(User::factory()->staff()->create())
            ->get('/login')
            ->assertRedirect('/dashboard');
    }

    public function test_logout_ends_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login')
            ->assertSessionHas('status', 'You have signed out.');

        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_logout_requires_a_signed_in_user(): void
    {
        $this->post('/logout')->assertRedirect('/login');
    }
}
