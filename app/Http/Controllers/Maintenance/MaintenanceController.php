<?php

declare(strict_types=1);

namespace App\Http\Controllers\Maintenance;

use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use App\Exceptions\MaintenanceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\MaintenanceRequestForm;
use App\Http\Requests\Maintenance\MaintenanceStatusRequest;
use App\Models\MaintenanceRequest;
use App\Models\Room;
use App\Services\MaintenanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    /** Cards shown per column on the board; each column links to its full list. */
    private const BOARD_LIMIT = 12;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', MaintenanceRequest::class);

        $filters = $request->only(['priority', 'search']);
        $status = MaintenanceStatus::tryFrom((string) $request->query('status'));
        $base = fn () => MaintenanceRequest::query()->with(['room', 'tenant', 'creator'])->filter($filters);

        // One status chosen: a paginated list. Otherwise: the three-column board.
        if ($status) {
            $query = $base()->withStatus($status);
            $status === MaintenanceStatus::Resolved ? $query->recentlyResolvedFirst() : $query->urgentFirst();

            return view('maintenance.index', [
                'filters' => $filters,
                'status' => $status,
                'requests' => $query->paginate(20)->withQueryString(),
                'priorities' => MaintenancePriority::cases(),
            ]);
        }

        $columns = collect(MaintenanceStatus::cases())->map(function (MaintenanceStatus $status) use ($base) {
            $query = $base()->withStatus($status);
            $status === MaintenanceStatus::Resolved ? $query->recentlyResolvedFirst() : $query->urgentFirst();

            return [
                'status' => $status,
                'items' => $query->limit(self::BOARD_LIMIT)->get(),
                'total' => $base()->withStatus($status)->count(),
            ];
        });

        return view('maintenance.index', [
            'filters' => $filters,
            'status' => null,
            'columns' => $columns,
            'priorities' => MaintenancePriority::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', MaintenanceRequest::class);

        $rooms = Room::query()->ordered()->with(['currentStays.tenant'])->get();

        return view('maintenance.create', [
            'rooms' => $rooms,
            'selectedRoom' => $rooms->firstWhere('id', (int) $request->query('room')),
            'priorities' => MaintenancePriority::cases(),
        ]);
    }

    public function store(MaintenanceRequestForm $request, MaintenanceService $maintenance): RedirectResponse
    {
        try {
            $created = $maintenance->reportByStaff($request->validated(), $request->user());
        } catch (MaintenanceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('maintenance.show', $created)->with('success', 'Request logged.');
    }

    public function show(MaintenanceRequest $maintenanceRequest): View
    {
        $this->authorize('view', $maintenanceRequest);

        return view('maintenance.show', [
            'request' => $maintenanceRequest->load(['room', 'tenant', 'creator', 'resolver']),
        ]);
    }

    public function updateStatus(MaintenanceStatusRequest $request, MaintenanceRequest $maintenanceRequest, MaintenanceService $maintenance): RedirectResponse
    {
        $to = MaintenanceStatus::from($request->validated('status'));

        try {
            $maintenance->changeStatus($maintenanceRequest, $to, $request->validated('resolution_note'), $request->user());
        } catch (MaintenanceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('maintenance.show', $maintenanceRequest)->with('success', match ($to) {
            MaintenanceStatus::InProgress => 'Marked in progress.',
            default => 'Marked resolved. The tenant can see the note in their portal.',
        });
    }
}
