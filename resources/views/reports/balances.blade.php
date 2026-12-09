<x-layouts.staff title="Unpaid balances">
    <a href="{{ route('reports.index') }}" class="no-print mb-4 inline-flex items-center gap-1 text-sm text-muted transition-colors hover:text-ink">
        <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> Reports
    </a>

    <x-page-header title="Unpaid balances" :description="'As of '.now()->isoFormat('D MMMM YYYY').'.'">
        <x-slot:actions>
            <x-button variant="secondary" onclick="window.print()" icon="heroicon-m-printer" class="no-print">Print</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-8 grid gap-4 sm:grid-cols-3">
        <x-stat-tile label="Total owed"><x-money :amount="$total / 100" /></x-stat-tile>
        <x-stat-tile label="Of which overdue"><x-money :amount="$overdueTotal / 100" /></x-stat-tile>
        <x-stat-tile label="Tenants owing" :value="$tenantCount" />
    </div>

    <div class="mt-6">
        @if ($tenants->isEmpty())
            <x-card :padded="false">
                <x-empty-state title="No one owes anything" icon="heroicon-o-check-circle">Every bill is paid in full.</x-empty-state>
            </x-card>
        @else
            <x-table caption="Unpaid balances by tenant">
                <x-slot:head>
                    <th>Tenant</th><th>Room</th><th class="num">Unpaid bills</th><th>Oldest due</th><th class="num">Overdue</th><th class="num">Balance</th>
                </x-slot:head>
                @foreach ($tenants as $tenant)
                    @php
                        $balance = $tenant->bills->sum(fn ($b) => $b->balanceCents());
                        $overdue = $tenant->bills->filter(fn ($b) => $b->isOverdue())->sum(fn ($b) => $b->balanceCents());
                        $oldest = $tenant->bills->first();
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('tenants.show', $tenant) }}" class="font-medium text-ink underline-offset-4 hover:underline">{{ $tenant->full_name }}</a>
                            <a href="{{ route('tenants.statement', $tenant) }}" class="no-print block text-[0.8125rem] text-muted underline-offset-4 hover:underline">Statement</a>
                        </td>
                        <td class="whitespace-nowrap text-muted">{{ $tenant->currentStay ? 'Room '.$tenant->currentStay->room->code : 'Moved out' }}</td>
                        <td class="num">{{ $tenant->bills->count() }}</td>
                        <td><x-date :value="$oldest?->due_date" :class="$oldest?->isOverdue() ? 'font-medium text-brick' : ''" /></td>
                        <td class="num">@if ($overdue)<x-money :amount="$overdue / 100" class="text-brick" />@else<span class="text-muted">—</span>@endif</td>
                        <td class="num font-semibold"><x-money :amount="$balance / 100" /></td>
                    </tr>
                @endforeach
                <x-slot:footer>{{ $tenants->links() }}</x-slot:footer>
            </x-table>
        @endif
    </div>

    <p class="mt-6 hidden text-xs text-muted print:block">{{ config('app.name') }}. Printed {{ now()->isoFormat('D MMMM YYYY, h:mm A') }}.</p>
</x-layouts.staff>
