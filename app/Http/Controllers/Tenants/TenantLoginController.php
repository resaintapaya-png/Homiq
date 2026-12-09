<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenants;

use App\Exceptions\TenantException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenants\TenantLoginRequest;
use App\Models\Tenant;
use App\Services\TenantService;
use Illuminate\Http\RedirectResponse;

/**
 * Creates or resets a tenant's portal login. The generated password is flashed once
 * (the session is encrypted) so staff can hand it over; it is never shown again.
 */
class TenantLoginController extends Controller
{
    public function __construct(private readonly TenantService $tenants) {}

    public function store(TenantLoginRequest $request, Tenant $tenant): RedirectResponse
    {
        try {
            $login = $this->tenants->createLogin($tenant, $request->validated('login_email'));
        } catch (TenantException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $this->showOnce($tenant, $login['user']->email, $login['password'], 'Portal login created.');
    }

    public function update(Tenant $tenant): RedirectResponse
    {
        $this->authorize('manageLogin', $tenant);

        try {
            $login = $this->tenants->resetLogin($tenant);
        } catch (TenantException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $this->showOnce($tenant, $login['user']->email, $login['password'], 'Password reset.');
    }

    private function showOnce(Tenant $tenant, string $email, string $password, string $message): RedirectResponse
    {
        return redirect()->route('tenants.show', $tenant)
            ->with('success', $message)
            ->with('portal_credentials', ['email' => $email, 'password' => $password]);
    }
}
