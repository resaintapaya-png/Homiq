<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/** Staff accounts are managed by admins only; tenant logins are managed from the tenant page. */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $account): bool
    {
        return $user->isAdmin() && ! $account->isTenant();
    }
}
