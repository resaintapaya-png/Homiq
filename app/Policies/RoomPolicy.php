<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Room;
use App\Models\User;

class RoomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaffMember();
    }

    public function view(User $user, Room $room): bool
    {
        return $user->isStaffMember();
    }

    public function create(User $user): bool
    {
        return $user->isStaffMember();
    }

    public function update(User $user, Room $room): bool
    {
        return $user->isStaffMember();
    }

    public function changeRate(User $user, Room $room): bool
    {
        return $user->isAdmin();
    }

    /** Close or reopen. */
    public function changeStatus(User $user, Room $room): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Room $room): bool
    {
        return $user->isAdmin();
    }
}
