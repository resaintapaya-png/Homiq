@php
    $generateMonth = $month ?? now()->startOfMonth()->toImmutable();
    $monthLabel = $generateMonth->isoFormat('MMMM YYYY');
    $tabs = ['' => 'All'] + collect($statuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    $filtered = filled($filters['status']) || filled($filters['search']);
@endphp

<x-layouts.staff title="Billing">
    <x-page-header title="Billing"
        :description="$month ? 'Bills for '.$month->isoFormat('MMMM YYYY').'.' : 'Bills for every month.'">
        <x-slot:actions>
            @can('generate', \App\Models\Bill::class)
                <x-confirm-dialog :title="'Generate '.$monthLabel.' bills?'" :action="route('bills.generate')" confirm-label="Generate bills" tone="primary">
                    <x-slot:trigger><x-button icon="heroicon-m-document-plus">Generate {{ $monthLabel }} bills</x-button></x-slot:trigger>
                    <input type="hidden" name="period" value="{{ $generateMonth->format('Y-m') }}">
                    <p>Each current tenant gets one bill with rent at their locked-in rate (prorated for anyone who moved in after the 1st), due on the
                        {{ app(\App\Services\BillingService::class)->dueDate($generateMonth)->isoFormat('Do') }}.
                        Tenants who already have a {{ $monthLabel }} bill are skipped.</p>
                    <p>Add electricity and water to each bill afterwards.</p>
                </x-confirm-dialog>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($summary)
        <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-tile label="Billed" :hint="$summary['count'].' '.\Illuminate\Support\Str::plural('bill', $summary['count'])">
                <x-money :amount="$summary['billed'] / 100" />
            </x-stat-tile>
            <x-stat-tile label="Collected"><x-money :amount="$summary['collected'] / 100" /></x-stat-tile>
            <x-stat-tile label="Still to collect"><x-money :amount="$summary['outstanding'] / 100" /></x-stat-tile>
            <x-stat-tile label="Overdue bills" :value="$summary['overdue']"
                :hint="$summary['unbilled'] > 0 ? $summary['unbilled'].' current '.\Illuminate\Support\Str::plural('tenant', $summary['unbilled']).' not billed yet' : 'Every current tenant is billed'" />
        </div>
    @endif

    <div class="mt-8 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <nav aria-label="Bill status" class="-mx-1 flex gap-1 overflow-x-auto px-1">
            @foreach ($tabs as $value => $label)
                @php $active = (string) ($filters['status'] ?? '') === (string) $value; @endphp
                <a href="{{ route('bills.index', array_filter(['period' => $filters['period'] ?? 'all', 'search' => $filters['search'], 'status' => $value ?: null])) }}"
                    @if ($active) aria-current="page" @endif
                    @class([
                        'inline-flex h-9 shrink-0 items-center rounded-md px-3.5 text-sm font-medium transition-colors duration-150',
                        'bg-ink text-paper' => $active,
                        'text-muted hover:bg-ink/5 hover:text-ink' => ! $active,
                    ])>{{ $label }}</a>
            @endforeach
        </nav>

        <x-filter-bar :action="route('bills.index')" :active="false" :keep="array_filter(['status' => $filters['status']])">
            <x-filter-control label="Month" name="period" :value="$filters['period'] ?? 'all'" :placeholder="false"
                :options="['all' => 'All months'] + $months->mapWithKeys(fn ($m) => [$m->format('Y-m') => $m->isoFormat('MMMM YYYY')])->all()" />
            <x-filter-control type="search" label="Search bills" name="search" :value="$filters['search'] ?? ''" placeholder="Tenant or bill number" />
        </x-filter-bar>
    </div>

    <div class="mt-4">
        @if ($bills->isEmpty())
            <x-card :padded="false">
                @if ($filtered)
                    <x-empty-state title="No bills match" icon="heroicon-o-magnifying-glass">
                        Try another status or search, or choose a different month.
                    </x-empty-state>
                @else
                    <x-empty-state :title="$month ? 'No bills for '.$month->isoFormat('MMMM YYYY').' yet' : 'No bills yet'" icon="heroicon-o-document-text">
                        Use “Generate {{ $monthLabel }} bills” to bill every current tenant at once.
                    </x-empty-state>
                @endif
            </x-card>
        @else
            <x-table caption="Bills">
                <x-slot:head>
                    <th>Bill</th><th>Tenant</th><th>Due</th><th class="num">Total</th><th class="num">Balance</th><th>Status</th>
                </x-slot:head>
                @foreach ($bills as $bill)
                    <tr>
                        <td class="whitespace-nowrap">
                            <a href="{{ route('bills.show', $bill) }}" class="font-semibold text-ink tabular underline-offset-4 hover:underline">{{ $bill->number }}</a>
                            <p class="text-[0.8125rem] text-muted">{{ $bill->periodLabel() }}</p>
                        </td>
                        <td>
                            <span class="text-ink">{{ $bill->tenant->full_name }}</span>
                            <p class="text-[0.8125rem] text-muted">Room {{ $bill->stay->room->code }}</p>
                        </td>
                        <td><x-date :value="$bill->due_date" /></td>
                        <td class="num"><x-money :amount="$bill->total_amount" /></td>
                        <td class="num font-semibold"><x-money :amount="$bill->balance()" /></td>
                        <td><x-bill-status :bill="$bill" /></td>
                    </tr>
                @endforeach
                <x-slot:footer>{{ $bills->links() }}</x-slot:footer>
            </x-table>
        @endif
    </div>
</x-layouts.staff>
