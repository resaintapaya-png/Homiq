@php
    use App\Support\Money;
    use Illuminate\Support\Str;

    $rate = $kpis['occupancy_rate'];
    $ageRamp = ['#d4b23e', '#ae8a1e', '#7f6213', '#4f3d0a'];
    $ageTotal = collect($ageing)->sum('amount');
    $monthLabel = now()->isoFormat('MMMM');
@endphp

<x-layouts.staff title="Dashboard">
    @push('head')
        @vite('resources/js/dashboard-charts.js')
    @endpush

    <x-page-header title="Dashboard"
        :description="$kpis['open_beds'] > 0
            ? $kpis['occupied_beds'].' of '.$kpis['open_beds'].' beds taken in open rooms.'
            : 'Add rooms to start tracking occupancy.'" />

    {{-- KPI tiles --}}
    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-tile label="Occupancy" :href="route('rooms.index')"
            :value="$rate === null ? '—' : rtrim(rtrim(number_format($rate, 1), '0'), '.').'%'"
            :hint="$kpis['occupied_beds'].' of '.$kpis['open_beds'].' beds'" />
        <x-stat-tile label="Vacant beds" :value="$kpis['vacant_beds']" :href="route('rooms.index', ['status' => 'vacancy'])"
            hint="In open rooms" />
        <x-stat-tile label="Current tenants" :value="$kpis['current_tenants']" :href="route('tenants.index', ['status' => 'current'])" />
        <x-stat-tile label="Open requests" :value="$kpis['open_requests']" :href="route('maintenance.index')"
            hint="Open or in progress" />
        <x-stat-tile :label="'Billed for '.$monthLabel" :href="route('bills.index')"><x-money :amount="$kpis['billed_this_month'] / 100" /></x-stat-tile>
        <x-stat-tile :label="'Collected in '.$monthLabel" :href="route('payments.index', ['from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString()])">
            <x-money :amount="$kpis['collected_this_month'] / 100" />
        </x-stat-tile>
        <x-stat-tile label="Total outstanding" :href="route('reports.balances')"><x-money :amount="$kpis['outstanding'] / 100" /></x-stat-tile>
        <x-stat-tile label="Overdue bills" :value="$kpis['overdue_bills']" :href="route('bills.index', ['period' => 'all', 'status' => 'overdue'])"
            :hint="$kpis['overdue_bills'] ? 'Past their due date' : 'Nothing overdue'" />
    </div>

    {{-- Room board --}}
    <section class="mt-10" aria-labelledby="board-title">
        <div class="mb-4 flex flex-wrap items-baseline justify-between gap-3">
            <h2 id="board-title" class="font-display text-xl font-medium text-ink">Room board</h2>
            <a href="{{ route('rooms.index') }}" class="text-sm font-medium text-ink underline-offset-4 hover:underline">All rooms</a>
        </div>
        @if ($rooms->isEmpty())
            <x-card :padded="false"><x-empty-state title="No rooms yet" icon="heroicon-o-building-office-2">Add your rooms to see who’s where.</x-empty-state></x-card>
        @else
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-6">
                @foreach ($rooms as $room)
                    <x-room-tile :room="$room" />
                @endforeach
            </div>
        @endif
    </section>

    {{-- Charts --}}
    <div class="mt-10 grid gap-6 xl:grid-cols-3 [&>*]:min-w-0">
        <div class="xl:col-span-2">
            @include('staff.dashboard._chart', [
                'id' => 'chart-collections', 'chart' => 'collections',
                'title' => 'Collections', 'description' => 'Payments received each month, last 12 months.',
                'rows' => $collections, 'columns' => ['label' => 'Month', 'collected' => 'Collected'],
            ])
        </div>

        <x-card title="Outstanding by age" description="Unpaid balances by how late they are.">
            @if ($ageTotal === 0)
                <x-empty-state title="Nothing outstanding" icon="heroicon-o-check-circle">Every bill is paid.</x-empty-state>
            @else
                <div class="relative mx-auto h-48 max-w-48">
                    <canvas data-chart="ageing" data-source="chart-ageing-data" role="img" aria-label="Outstanding by age. The figures are listed below."></canvas>
                    <div class="pointer-events-none absolute inset-0 grid place-items-center text-center">
                        <div>
                            <p class="text-xs text-muted">Total</p>
                            <p class="font-display text-lg font-medium text-ink"><x-money :amount="$ageTotal / 100" /></p>
                        </div>
                    </div>
                </div>
                <script type="application/json" id="chart-ageing-data">@json($ageing)</script>
                <ul class="mt-5 divide-y divide-line text-sm">
                    @foreach ($ageing as $i => $bucket)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <span class="flex items-center gap-2 text-ink">
                                <span class="size-2.5 shrink-0 rounded-sm" style="background: {{ $ageRamp[$i] }}" aria-hidden="true"></span>
                                {{ $bucket['label'] }}
                            </span>
                            <span class="text-right">
                                <x-money :amount="$bucket['amount'] / 100" class="font-medium text-ink" />
                                <span class="block text-xs text-muted">{{ $bucket['bills'] }} {{ Str::plural('bill', $bucket['bills']) }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        @include('staff.dashboard._chart', [
            'id' => 'chart-billed', 'chart' => 'billedVsCollected',
            'title' => 'Billed and collected', 'description' => 'Billed for each month, and received in that month.',
            'rows' => $billedVsCollected, 'columns' => ['label' => 'Month', 'billed' => 'Billed', 'collected' => 'Collected'],
            'legend' => [['label' => 'Billed', 'color' => '#5e5a52'], ['label' => 'Collected', 'color' => '#c9a227']],
        ])

        <div class="xl:col-span-2">
            @include('staff.dashboard._chart', [
                'id' => 'chart-occupancy', 'chart' => 'occupancy',
                'title' => 'Occupancy', 'description' => 'Share of beds taken at the end of each month, last 12 months.',
                'rows' => $occupancy, 'columns' => ['label' => 'Month', 'occupied' => 'Beds taken', 'rate' => 'Occupancy'],
            ])
        </div>
    </div>

    {{-- Lists --}}
    <div class="mt-10 grid items-start gap-6 lg:grid-cols-3 [&>*]:min-w-0">
        <x-card title="Overdue bills" :padded="false">
            @if ($overdueBills->isEmpty())
                <p class="px-5 py-6 text-sm text-muted sm:px-6">Nothing overdue.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($overdueBills as $bill)
                        <li>
                            <a href="{{ route('bills.show', $bill) }}" class="flex items-center justify-between gap-3 px-5 py-3 transition-colors hover:bg-paper sm:px-6">
                                <span class="min-w-0">
                                    <span class="block truncate font-medium text-ink">{{ $bill->tenant->full_name }}</span>
                                    <span class="block text-[0.8125rem] text-muted">{{ $bill->periodLabel() }}, due <x-date :value="$bill->due_date" /></span>
                                </span>
                                <x-money :amount="$bill->balance()" class="shrink-0 font-medium text-brick" />
                            </a>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('bills.index', ['period' => 'all', 'status' => 'overdue']) }}" class="block border-t border-line px-5 py-3 text-sm font-medium text-ink hover:bg-paper sm:px-6">All overdue bills</a>
            @endif
        </x-card>

        <x-card title="Moves in the last 30 days" :padded="false">
            @if ($recentMoves->isEmpty())
                <p class="px-5 py-6 text-sm text-muted sm:px-6">No one moved in or out.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($recentMoves as $move)
                        <li>
                            <a href="{{ route('tenants.show', $move['stay']->tenant) }}" class="flex items-center justify-between gap-3 px-5 py-3 transition-colors hover:bg-paper sm:px-6">
                                <span class="min-w-0">
                                    <span class="block truncate font-medium text-ink">{{ $move['stay']->tenant->full_name }}</span>
                                    <span class="block text-[0.8125rem] text-muted">{{ $move['type'] === 'in' ? 'Moved into' : 'Moved out of' }} room {{ $move['stay']->room->code }}</span>
                                </span>
                                <span class="flex shrink-0 flex-col items-end gap-1">
                                    <x-status-badge :tone="$move['type'] === 'in' ? 'success' : 'neutral'">{{ $move['type'] === 'in' ? 'Moved in' : 'Moved out' }}</x-status-badge>
                                    <x-date :value="$move['date']" class="text-xs text-muted" />
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card title="Open maintenance" :padded="false">
            @if ($openRequests->isEmpty())
                <p class="px-5 py-6 text-sm text-muted sm:px-6">No open requests.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($openRequests as $item)
                        <li>
                            <a href="{{ route('maintenance.show', $item) }}" class="flex items-center justify-between gap-3 px-5 py-3 transition-colors hover:bg-paper sm:px-6">
                                <span class="min-w-0">
                                    <span class="block truncate font-medium text-ink">{{ $item->title }}</span>
                                    <span class="block text-[0.8125rem] text-muted">Room {{ $item->room->code }}, <x-date :value="$item->created_at" /></span>
                                </span>
                                @if ($item->priority === \App\Enums\MaintenancePriority::Urgent)
                                    <x-request-priority :priority="$item->priority" class="shrink-0" />
                                @else
                                    <x-request-status :status="$item->status" class="shrink-0" />
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('maintenance.index') }}" class="block border-t border-line px-5 py-3 text-sm font-medium text-ink hover:bg-paper sm:px-6">Maintenance board</a>
            @endif
        </x-card>
    </div>
</x-layouts.staff>
