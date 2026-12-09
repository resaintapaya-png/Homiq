@php
    $filtered = collect($filters)->filter(fn ($v) => filled($v))->isNotEmpty();
@endphp

<x-layouts.staff title="Tenants">
    <x-page-header title="Tenants"
        :description="$currentCount === 1 ? '1 tenant is staying with you now.' : $currentCount.' tenants are staying with you now.'">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('stays.create')" icon="heroicon-m-arrow-right-end-on-rectangle">Move in</x-button>
            <x-button :href="route('tenants.create')" icon="heroicon-m-plus">Add tenant</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-filter-bar :action="route('tenants.index')" :active="$filtered" class="mt-8">
        <x-filter-control type="search" label="Search tenants" name="search" :value="$filters['search'] ?? ''" placeholder="Name or phone number" />
        <x-filter-control label="Status" name="status" placeholder="All tenants" :value="$filters['status'] ?? ''"
            :options="collect($statuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" />
    </x-filter-bar>

    <div class="mt-6">
        @if ($tenants->isEmpty())
            <x-card :padded="false">
                @if ($filtered)
                    <x-empty-state title="No tenants match" icon="heroicon-o-magnifying-glass">
                        Try a different name or number, or clear the filters.
                    </x-empty-state>
                @else
                    <x-empty-state title="No tenants yet" icon="heroicon-o-users">
                        Add a tenant’s details first, then move them into a room.
                        <x-slot:action><x-button :href="route('tenants.create')" icon="heroicon-m-plus">Add tenant</x-button></x-slot:action>
                    </x-empty-state>
                @endif
            </x-card>
        @else
            <x-table caption="Tenants">
                <x-slot:head>
                    <th>Name</th><th>Phone</th><th>Room</th><th>Moved in</th><th>Status</th>
                </x-slot:head>
                @foreach ($tenants as $tenant)
                    @php $status = $tenant->tenancyStatus(); @endphp
                    <tr>
                        <td>
                            <a href="{{ route('tenants.show', $tenant) }}" class="font-semibold text-ink underline-offset-4 hover:underline">{{ $tenant->full_name }}</a>
                            @if ($tenant->school_or_work)<p class="text-[0.8125rem] text-muted">{{ $tenant->school_or_work }}</p>@endif
                        </td>
                        <td class="tabular whitespace-nowrap">{{ $tenant->phone }}</td>
                        <td>
                            @if ($tenant->currentStay)
                                <a href="{{ route('rooms.show', $tenant->currentStay->room) }}" class="underline-offset-4 hover:underline">{{ $tenant->currentStay->room->code }}</a>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td><x-date :value="$tenant->currentStay?->move_in_date" /></td>
                        <td><x-status-badge :tone="$status->tone()">{{ $status->label() }}</x-status-badge></td>
                    </tr>
                @endforeach
                <x-slot:footer>{{ $tenants->links() }}</x-slot:footer>
            </x-table>
        @endif
    </div>
</x-layouts.staff>
