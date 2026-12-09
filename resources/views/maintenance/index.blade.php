@php
    $filtered = collect($filters)->filter(fn ($v) => filled($v))->isNotEmpty();
    $priorityOptions = collect($priorities)->mapWithKeys(fn ($p) => [$p->value => $p->label()])->all();
@endphp

<x-layouts.staff :title="$status ? $status->label().' requests' : 'Maintenance'">
    @if ($status)
        <a href="{{ route('maintenance.index', $filters) }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted transition-colors hover:text-ink">
            <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> Maintenance
        </a>
    @endif

    <x-page-header :title="$status ? $status->label().' requests' : 'Maintenance'"
        :description="$status ? null : 'Requests from tenants and staff, urgent first.'">
        <x-slot:actions>
            <x-button :href="route('maintenance.create')" icon="heroicon-m-plus">Log a request</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-8">
        <x-filter-bar :action="route('maintenance.index')" :active="$filtered" :keep="array_filter(['status' => $status?->value])">
            <x-filter-control type="search" label="Search requests" name="search" :value="$filters['search'] ?? ''" placeholder="Title, room or tenant" />
            <x-filter-control label="Priority" name="priority" placeholder="Any priority" :value="$filters['priority'] ?? ''" :options="$priorityOptions" />
        </x-filter-bar>
    </div>

    @if ($status)
        <div class="mt-6">
            @if ($requests->isEmpty())
                <x-card :padded="false">
                    <x-empty-state title="Nothing here" icon="heroicon-o-wrench-screwdriver">
                        {{ $filtered ? 'No requests match. Try another search or priority.' : 'No '.strtolower($status->label()).' requests.' }}
                    </x-empty-state>
                </x-card>
            @else
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($requests as $item)
                        @include('maintenance._card')
                    @endforeach
                </div>
                @if ($requests->hasPages())<div class="mt-6">{{ $requests->links() }}</div>@endif
            @endif
        </div>
    @else
        <div class="mt-6 grid items-start gap-6 lg:grid-cols-3 [&>*]:min-w-0">
            @foreach ($columns as $column)
                <section aria-labelledby="col-{{ $column['status']->value }}" class="rounded-lg bg-ink/[0.03] p-3">
                    <header class="flex items-center justify-between gap-3 px-1 pb-3">
                        <h2 id="col-{{ $column['status']->value }}" class="flex items-center gap-2 text-sm font-semibold text-ink">
                            <x-request-status :status="$column['status']" />
                        </h2>
                        <span class="text-sm text-muted tabular">{{ $column['total'] }}</span>
                    </header>

                    @if ($column['items']->isEmpty())
                        <p class="rounded-lg border border-dashed border-line px-4 py-6 text-center text-sm text-muted">
                            {{ $filtered ? 'No matches.' : 'Nothing '.strtolower($column['status']->label()).'.' }}
                        </p>
                    @else
                        <div class="space-y-2.5">
                            @foreach ($column['items'] as $item)
                                @include('maintenance._card')
                            @endforeach
                        </div>
                    @endif

                    @if ($column['total'] > $column['items']->count())
                        <a href="{{ route('maintenance.index', array_filter([...$filters, 'status' => $column['status']->value])) }}"
                            class="mt-3 flex min-h-10 items-center justify-center rounded-md text-sm font-medium text-ink transition-colors hover:bg-ink/5">
                            See all {{ $column['total'] }}
                        </a>
                    @endif
                </section>
            @endforeach
        </div>
    @endif
</x-layouts.staff>
