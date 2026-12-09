<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\StaffAccountException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Admin-managed staff and admin accounts. Two guards keep the house from locking itself out:
 * an admin can't deactivate or demote themselves, and the last active admin can't be either.
 */
class StaffAccountService
{
    /**
     * @param  array{name: string, email: string, role: string, password: string}  $data
     */
    public function create(array $data): User
    {
        return User::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'role' => $this->staffRole($data['role']),
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);
    }

    /**
     * @param  array{name: string, email: string, role: string}  $data
     *
     * @throws StaffAccountException
     */
    public function update(User $user, array $data, User $by): User
    {
        return DB::transaction(function () use ($user, $data, $by) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            $role = $this->staffRole($data['role']);

            if ($user->role === UserRole::Admin && $role !== UserRole::Admin) {
                $this->guardAdminRemoval($user, $by, 'change your own role', 'change their role');
            }

            $user->update([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'role' => $role,
            ]);

            return $user;
        });
    }

    /** @throws StaffAccountException */
    public function deactivate(User $user, User $by): void
    {
        DB::transaction(function () use ($user, $by) {
            $user = User::lockForUpdate()->findOrFail($user->id);

            if ($user->is($by)) {
                throw new StaffAccountException('You can’t deactivate your own account.');
            }

            if ($user->role === UserRole::Admin) {
                $this->guardAdminRemoval($user, $by, 'deactivate your own account', 'deactivate them');
            }

            $user->update(['is_active' => false]);
        });
    }

    public function reactivate(User $user): void
    {
        $user->update(['is_active' => true]);
    }

    public function setPassword(User $user, string $password): void
    {
        $user->update(['password' => Hash::make($password)]);
    }

    /** @throws StaffAccountException */
    private function guardAdminRemoval(User $user, User $by, string $selfAction, string $lastAction): void
    {
        if ($user->is($by)) {
            throw new StaffAccountException("You can’t {$selfAction}. Ask another admin.");
        }

        // Locks the admin rows so two admins can't remove each other at the same moment.
        $otherActiveAdmins = User::query()->admins()->active()->whereKeyNot($user->id)->lockForUpdate()->count();

        if ($user->is_active && $otherActiveAdmins === 0) {
            throw new StaffAccountException("{$user->name} is the only active admin, so you can’t {$lastAction}. Make someone else an admin first.");
        }
    }

    private function staffRole(string $role): UserRole
    {
        $role = UserRole::from($role);

        if ($role === UserRole::Tenant) {
            throw new StaffAccountException('Tenant logins are created from the tenant’s page.');
        }

        return $role;
    }
}
