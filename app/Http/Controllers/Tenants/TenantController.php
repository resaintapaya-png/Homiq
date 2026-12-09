<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenants;

use App\Enums\TenancyStatus;
use App\Exceptions\TenantException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenants\TenantRequest;
use App\Models\Tenant;
use App\Services\TenantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function __construct(private readonly TenantService $tenants) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Tenant::class);

        $filters = $request->only(['search', 'status']);

        return view('tenants.index', [
            'filters' => $filters,
            'statuses' => TenancyStatus::cases(),
            'currentCount' => Tenant::query()->current()->count(),
            'tenants' => Tenant::query()->withTenancy()->filter($filters)
                ->orderBy('full_name')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Tenant::class);

        return view('tenants.create', ['tenant' => new Tenant]);
    }

    public function store(TenantRequest $request): RedirectResponse
    {
        $tenant = $this->tenants->create($request->validated());

        return redirect()->route('tenants.show', $tenant)->with('success', "{$tenant->full_name} was added.");
    }

    public function show(Tenant $tenant): View
    {
        $this->authorize('view', $tenant);

        $tenant->load(['currentStay.room', 'user'])->loadExists('stays as has_stays');

        $outstanding = $tenant->outstandingBills();

        return view('tenants.show', [
            'tenant' => $tenant,
            'outstanding' => $outstanding,
            'bills' => $tenant->bills()->with('stay.room')->withPaid()->newestFirst()
                ->paginate(12, pageName: 'bills')->withQueryString(),
            'history' => $tenant->stays()->with('room')->newestFirst()
                ->paginate(20, pageName: 'history')->withQueryString(),
        ]);
    }

    public function edit(Tenant $tenant): View
    {
        $this->authorize('update', $tenant);

        return view('tenants.edit', ['tenant' => $tenant]);
    }

    public function update(TenantRequest $request, Tenant $tenant): RedirectResponse
    {
        $this->tenants->update($tenant, $request->validated());

        return redirect()->route('tenants.show', $tenant)->with('success', 'Your changes were saved.');
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        $this->authorize('delete', $tenant);

        try {
            $this->tenants->delete($tenant);
        } catch (TenantException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('tenants.index')->with('success', "{$tenant->full_name} was deleted.");
    }
}
