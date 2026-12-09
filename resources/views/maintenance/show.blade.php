@use('App\Enums\MaintenanceStatus')
<x-layouts.staff :title="$request->title">
    <a href="{{ route('maintenance.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted transition-colors hover:text-ink">
        <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> Maintenance
    </a>

    <x-page-header :title="$request->title" :description="'Room '.$request->room->code.', reported by '.$request->reporterName().'.'">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('rooms.show', $request->room)" icon="heroicon-m-home">Room</x-button>
            @if ($request->tenant)
                <x-button variant="secondary" :href="route('tenants.show', $request->tenant)" icon="heroicon-m-user">Tenant</x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="mt-3 flex flex-wrap items-center gap-2">
        <x-request-status :status="$request->status" />
        <x-request-priority :priority="$request->priority" />
    </div>

    <div class="mt-8 grid items-start gap-6 lg:grid-cols-3 [&>*]:min-w-0">
        <div class="space-y-6 lg:col-span-2">
            <x-card title="Details">
                @if ($request->description)
                    <p class="whitespace-pre-line text-[0.9375rem] text-ink">{{ $request->description }}</p>
                @else
                    <p class="text-sm text-muted">No details given.</p>
                @endif
            </x-card>

            @if ($request->isResolved())
                <x-card title="Resolution">
                    <p class="whitespace-pre-line text-[0.9375rem] text-ink">{{ $request->resolution_note }}</p>
                    <p class="mt-3 text-sm text-muted">
                        By {{ $request->resolver?->name ?? 'staff' }}, <x-date :value="$request->resolved_at" format="D MMM YYYY, h:mm A" />.
                    </p>
                </x-card>
            @endif
        </div>

        <div class="space-y-6">
            <x-card title="Timeline">
                <ol class="space-y-4 text-sm">
                    <li>
                        <p class="font-medium text-ink">Reported</p>
                        <p class="text-muted"><x-date :value="$request->created_at" format="D MMM YYYY, h:mm A" />
                            @if ($request->creator && $request->tenant_id === null), by {{ $request->creator->name }}@endif</p>
                    </li>
                    @if ($request->started_at)
                        <li><p class="font-medium text-ink">Work started</p><p class="text-muted"><x-date :value="$request->started_at" format="D MMM YYYY, h:mm A" /></p></li>
                    @endif
                    @if ($request->resolved_at)
                        <li><p class="font-medium text-ink">Resolved</p><p class="text-muted"><x-date :value="$request->resolved_at" format="D MMM YYYY, h:mm A" /></p></li>
                    @endif
                </ol>
            </x-card>

            @can('changeStatus', $request)
                @unless ($request->isResolved())
                    <x-card title="Update">
                        @if ($request->status === MaintenanceStatus::Open)
                            <form method="POST" action="{{ route('maintenance.status', $request) }}">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="status" value="{{ MaintenanceStatus::InProgress->value }}">
                                <x-button type="submit" variant="secondary" class="w-full" icon="heroicon-m-play">Start work</x-button>
                            </form>
                            <p class="my-4 border-t border-line"></p>
                        @endif

                        <form method="POST" action="{{ route('maintenance.status', $request) }}" novalidate class="space-y-4">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="status" value="{{ MaintenanceStatus::Resolved->value }}">
                            <x-field label="What was done" name="resolution_note" type="textarea" required maxlength="2000"
                                hint="The tenant sees this note in their portal." />
                            <x-button type="submit" class="w-full" icon="heroicon-m-check">Mark resolved</x-button>
                        </form>
                    </x-card>
                @endunless
            @endcan
        </div>
    </div>
</x-layouts.staff>
