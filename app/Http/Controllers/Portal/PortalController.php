<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\Request;

/**
 * Base for tenant-portal pages. Every query starts from the signed-in tenant's own record,
 * so a tenant can only ever reach their own data; policies check single records too.
 */
abstract class PortalController extends Controller
{
    /** The signed-in tenant's record. A login not yet linked to a tenant has nothing to show. */
    protected function tenant(Request $request): Tenant
    {
        return $request->user()->tenant ?? abort(404);
    }
}
