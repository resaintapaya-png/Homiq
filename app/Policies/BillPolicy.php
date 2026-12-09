<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Bill;
use App\Models\User;

class BillPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaffMember();
    }

    /** Staff see every bill; a tenant only their own. */
    public function view(User $user, Bill $bill): bool
    {
        if ($user->isStaffMember()) {
            return true;
        }

        return $user->isTenant() && $bill->tenant()->where('user_id', $user->id)->exists();
    }

    /** Generate a month's bills. */
    public function generate(User $user): bool
    {
        return $user->isStaffMember();
    }

    /** Enter utilities and other charges. */
    public function update(User $user, Bill $bill): bool
    {
        return $user->isStaffMember();
    }

    public function recordPayment(User $user, Bill $bill): bool
    {
        return $user->isStaffMember();
    }
}
