<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Enums\MaintenancePriority;
use App\Exceptions\MaintenanceException;
use App\Http\Requests\Maintenance\MaintenanceRequestForm;
use App\Models\MaintenanceRequest;
use App\Services\MaintenanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RequestController extends PortalController
{
    public function index(Request $request): View
    {
        $tenant = $this->tenant($request);

        return view('portal.requests.index', [
            'requests' => $tenant->maintenanceRequests()->with('room')->newestFirst()->paginate(20),
            'canReport' => $request->user()->can('create', MaintenanceRequest::class),
        ]);
    }

    public function create(Request $request): View
    {
        $tenant = $this->tenant($request);
        $this->authorize('create', MaintenanceRequest::class);

        return view('portal.requests.create', [
            'room' => $tenant->currentStay()->with('room')->firstOrFail()->room,
            'priorities' => MaintenancePriority::cases(),
        ]);
    }

    public function store(MaintenanceRequestForm $request, MaintenanceService $maintenance): RedirectResponse
    {
        $tenant = $this->tenant($request);

        try {
            $created = $maintenance->reportByTenant($tenant, $request->validated(), $request->user());
        } catch (MaintenanceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('portal.requests.show', $created)
            ->with('success', 'Thanks, the office has your request. You can follow its progress here.');
    }

    public function show(MaintenanceRequest $maintenanceRequest): View
    {
        $this->authorize('view', $maintenanceRequest);

        return view('portal.requests.show', ['request' => $maintenanceRequest->load('room')]);
    }
}
