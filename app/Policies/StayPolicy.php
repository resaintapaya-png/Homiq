<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Stay;
use App\Models\User;

class StayPolicy
{
    /** Move a tenant in. */
    public function create(User $user): bool
    {
        return $user->isStaffMember();
    }

    public function moveOut(User $user, Stay $stay): bool
    {
        return $user->isStaffMember();
    }

    public function transfer(User $user, Stay $stay): bool
    {
        return $user->isStaffMember();
    }
}
