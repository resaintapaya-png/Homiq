<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MaintenanceRequest;
use App\Models\User;

class MaintenanceRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaffMember() || $user->isTenant();
    }

    /** Staff see every request; a tenant only their own. */
    public function view(User $user, MaintenanceRequest $request): bool
    {
        if ($user->isStaffMember()) {
            return true;
        }

        return $user->isTenant() && $request->tenant_id !== null && $user->tenant?->id === $request->tenant_id;
    }

    /** Staff for any room; tenants only while they have a current stay. */
    public function create(User $user): bool
    {
        if ($user->isStaffMember()) {
            return true;
        }

        return $user->isTenant() && (bool) $user->tenant?->currentStay()->exists();
    }

    /** Only staff change status; tenants can't change their requests. */
    public function changeStatus(User $user, MaintenanceRequest $request): bool
    {
        return $user->isStaffMember();
    }
}
