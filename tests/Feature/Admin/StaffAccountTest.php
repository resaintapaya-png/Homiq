<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Exceptions\StaffAccountException;
use App\Models\User;
use App\Services\StaffAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create(['name' => 'Marivic Santos']);
    }

    public function test_admin_sees_staff_and_admins_but_not_tenant_logins(): void
    {
        User::factory()->staff()->create(['name' => 'Jomar Dela Cruz']);
        User::factory()->tenant()->create(['name' => 'Andrea Villanueva']);

        $this->actingAs($this->admin)->get('/staff')
            ->assertOk()->assertSee('Marivic Santos')->assertSee('Jomar Dela Cruz')->assertDontSee('Andrea Villanueva');
    }

    public function test_staff_and_tenants_cannot_manage_accounts(): void
    {
        $staff = User::factory()->staff()->create();
        $other = User::factory()->staff()->create();

        foreach ([$staff, User::factory()->tenant()->create()] as $user) {
            $this->actingAs($user)->get('/staff')->assertForbidden();
            $this->actingAs($user)->patch("/staff/{$other->id}/deactivate")->assertForbidden();
        }

        $this->actingAs($this->admin)->get('/dashboard')->assertSee('Staff accounts');
        $this->actingAs($staff)->get('/dashboard')->assertDontSee('Staff accounts');
    }

    public function test_admin_creates_an_account(): void
    {
        $this->actingAs($this->admin)->post('/staff', [
            'name' => 'Lorna Bautista',
            'email' => ' Lorna@Homiq.test ',
            'role' => 'staff',
            'password' => 'front-desk-2026',
            'password_confirmation' => 'front-desk-2026',
        ])->assertRedirect('/staff')->assertSessionHas('success');

        $user = User::where('email', 'lorna@homiq.test')->sole();
        $this->assertSame(UserRole::Staff, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('front-desk-2026', $user->password));
    }

    public function test_account_form_is_validated_and_cannot_create_tenant_logins(): void
    {
        User::factory()->staff()->create(['email' => 'taken@homiq.test']);

        $this->actingAs($this->admin)->post('/staff', [
            'name' => '', 'email' => 'taken@homiq.test', 'role' => 'tenant', 'password' => 'short', 'password_confirmation' => 'other',
        ])->assertSessionHasErrors([
            'name' => 'Enter their name.',
            'email' => 'Another account already uses this email address.',
            'role' => 'Choose Admin or Staff.',
        ]);
        $this->assertSame(2, User::count());
    }

    public function test_admin_edits_role_and_sets_a_password(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($this->admin)->put("/staff/{$staff->id}", ['name' => 'New Name', 'email' => $staff->email, 'role' => 'admin'])
            ->assertSessionHas('success');
        $this->assertSame(UserRole::Admin, $staff->fresh()->role);

        $this->actingAs($this->admin)->put("/staff/{$staff->id}/password", ['password' => 'a-new-pass-1', 'password_confirmation' => 'a-new-pass-1'])
            ->assertSessionHas('success');
        $this->assertTrue(Hash::check('a-new-pass-1', $staff->fresh()->password));
    }

    public function test_admin_cannot_deactivate_or_demote_themselves(): void
    {
        User::factory()->admin()->create(); // another admin exists, so only the self rule applies

        $this->actingAs($this->admin)->patch("/staff/{$this->admin->id}/deactivate")
            ->assertSessionHas('error', 'You can’t deactivate your own account.');
        $this->actingAs($this->admin)->put("/staff/{$this->admin->id}", ['name' => 'Marivic Santos', 'email' => $this->admin->email, 'role' => 'staff'])
            ->assertSessionHas('error', 'You can’t change your own role. Ask another admin.');

        $this->admin->refresh();
        $this->assertTrue($this->admin->is_active);
        $this->assertSame(UserRole::Admin, $this->admin->role);
    }

    public function test_one_of_two_active_admins_can_be_deactivated_or_demoted(): void
    {
        $second = User::factory()->admin()->create();
        $third = User::factory()->admin()->create();

        $this->actingAs($this->admin)->patch("/staff/{$second->id}/deactivate")->assertSessionHas('success');
        $this->actingAs($this->admin)->put("/staff/{$third->id}", ['name' => $third->name, 'email' => $third->email, 'role' => 'staff'])
            ->assertSessionHas('success');

        $this->assertFalse($second->fresh()->is_active);
        $this->assertSame(UserRole::Staff, $third->fresh()->role);
        $this->assertSame(1, User::admins()->active()->count());
    }

    public function test_the_last_active_admin_cannot_be_deactivated(): void
    {
        // Rosa, now inactive, stands in for any other account trying it (the service guards all callers).
        $rosa = User::factory()->admin()->create(['name' => 'Rosa Aquino']);
        $this->actingAs($this->admin)->patch("/staff/{$rosa->id}/deactivate")->assertSessionHas('success');

        $this->expectException(StaffAccountException::class);
        $this->expectExceptionMessage('Marivic Santos is the only active admin, so you can’t deactivate them. Make someone else an admin first.');
        app(StaffAccountService::class)->deactivate($this->admin, $rosa->fresh());
    }

    public function test_the_last_active_admin_cannot_be_demoted(): void
    {
        $rosa = User::factory()->admin()->inactive()->create(['name' => 'Rosa Aquino']);

        $this->expectException(StaffAccountException::class);
        $this->expectExceptionMessage('Marivic Santos is the only active admin, so you can’t change their role. Make someone else an admin first.');
        app(StaffAccountService::class)->update($this->admin, ['name' => 'Marivic Santos', 'email' => $this->admin->email, 'role' => 'staff'], $rosa);
    }

    public function test_deactivated_staff_are_signed_out_and_can_be_reactivated(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($this->admin)->patch("/staff/{$staff->id}/deactivate")->assertSessionHas('success');
        $this->actingAs($staff->fresh())->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();

        $this->actingAs($this->admin)->patch("/staff/{$staff->id}/reactivate")->assertSessionHas('success');
        $this->assertTrue($staff->fresh()->is_active);
    }

    public function test_tenant_logins_cannot_be_edited_here(): void
    {
        $tenant = User::factory()->tenant()->create();

        $this->actingAs($this->admin)->get("/staff/{$tenant->id}/edit")->assertForbidden();
        $this->actingAs($this->admin)->patch("/staff/{$tenant->id}/deactivate")->assertForbidden();
    }
}
