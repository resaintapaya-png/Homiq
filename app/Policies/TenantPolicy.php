<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaffMember();
    }

    public function view(User $user, Tenant $tenant): bool
    {
        return $user->isStaffMember();
    }

    public function create(User $user): bool
    {
        return $user->isStaffMember();
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return $user->isStaffMember();
    }

    /** Removing a record added by mistake is the owner's call. */
    public function delete(User $user, Tenant $tenant): bool
    {
        return $user->isAdmin();
    }

    /** Create or reset the tenant's portal login. */
    public function manageLogin(User $user, Tenant $tenant): bool
    {
        return $user->isStaffMember();
    }
}
