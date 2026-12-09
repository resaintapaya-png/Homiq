<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TenancyStatus;
use App\Enums\UserRole;
use App\Exceptions\TenantException;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Tenant
    {
        return Tenant::create(collect($data)->except('user_id')->all());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Tenant $tenant, array $data): Tenant
    {
        return DB::transaction(function () use ($tenant, $data) {
            $tenant->update(collect($data)->except('user_id')->all());

            // Keep the portal login's display name in step with the tenant record.
            $tenant->user?->update(['name' => $tenant->full_name]);

            return $tenant;
        });
    }

    /**
     * Only tenants without stay history can be deleted (e.g. a record added by mistake).
     *
     * @throws TenantException
     */
    public function delete(Tenant $tenant): void
    {
        DB::transaction(function () use ($tenant) {
            if ($tenant->stays()->exists()) {
                throw new TenantException(
                    "{$tenant->full_name} has stay history, so their record is kept for billing and statements."
                );
            }

            $user = $tenant->user;
            $tenant->delete();
            $user?->delete();
        });
    }

    /**
     * Creates the tenant's portal login. Returns the generated password, to be shown once.
     *
     * @return array{user: User, password: string}
     *
     * @throws TenantException
     */
    public function createLogin(Tenant $tenant, string $email): array
    {
        return DB::transaction(function () use ($tenant, $email) {
            $tenant = Tenant::lockForUpdate()->findOrFail($tenant->id);

            if ($tenant->user_id !== null) {
                throw new TenantException("{$tenant->full_name} already has a portal login. Reset the password instead.");
            }

            $this->ensureNotFormer($tenant);

            $password = $this->generatePassword();

            $user = User::create([
                'name' => $tenant->full_name,
                'email' => Str::lower($email),
                'password' => $password,
                'role' => UserRole::Tenant,
                'is_active' => true,
            ]);

            $tenant->update(['user_id' => $user->id]);

            return ['user' => $user, 'password' => $password];
        });
    }

    /**
     * Sets a new generated password on the tenant's login. Returns it, to be shown once.
     *
     * @return array{user: User, password: string}
     *
     * @throws TenantException
     */
    public function resetLogin(Tenant $tenant): array
    {
        return DB::transaction(function () use ($tenant) {
            $user = $tenant->user;

            if ($user === null) {
                throw new TenantException("{$tenant->full_name} doesn’t have a portal login yet. Create one first.");
            }

            $this->ensureNotFormer($tenant);

            $password = $this->generatePassword();
            $user->update(['password' => $password, 'is_active' => true]);

            return ['user' => $user, 'password' => $password];
        });
    }

    /**
     * @throws TenantException
     */
    private function ensureNotFormer(Tenant $tenant): void
    {
        if ($tenant->tenancyStatus() === TenancyStatus::Former) {
            throw new TenantException("{$tenant->full_name} has moved out, so they no longer have portal access.");
        }
    }

    /**
     * Easy to read aloud and type on a phone: no symbols, no look-alike characters.
     */
    private function generatePassword(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $password = '';

        for ($i = 0; $i < 10; $i++) {
            $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $password;
    }
}
