@php
    $occupancy = $room->occupancy();
    $occupied = $room->occupiedBeds();
    $free = $room->vacantBeds();
    $user = auth()->user();
@endphp

<x-layouts.staff :title="'Room '.$room->code">
    <a href="{{ route('rooms.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted transition-colors hover:text-ink">
        <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> Rooms
    </a>

    <x-page-header :title="'Room '.$room->code" :description="collect([$room->name, $room->floorLabel()])->filter()->implode(', ')">
        <x-slot:actions>
            @if ($room->isOpen() && $free > 0)
                @can('create', \App\Models\Stay::class)
                    <x-button :href="route('stays.create', ['room' => $room->id])" icon="heroicon-m-arrow-right-end-on-rectangle">Move a tenant in</x-button>
                @endcan
            @endif
            <x-button variant="secondary" :href="route('rooms.edit', $room)" icon="heroicon-m-pencil-square">Edit</x-button>

            @can('changeRate', $room)
                <x-confirm-dialog title="Change the rate per bed" :action="route('rooms.rate', $room)" method="PATCH"
                    confirm-label="Change rate" tone="primary" :open="$errors->has('monthly_rate')">
                    <x-slot:trigger><x-button variant="secondary" icon="heroicon-m-banknotes">Change rate</x-button></x-slot:trigger>
                    <p>New move-ins pay the new rate. Current tenants keep the rate they moved in with.</p>
                    <x-field label="Monthly rate per bed" name="monthly_rate" :value="$room->monthly_rate" required inputmode="decimal" />
                </x-confirm-dialog>
            @endcan

            @can('changeStatus', $room)
                @if ($room->isOpen())
                    <x-confirm-dialog :title="'Close room '.$room->code.'?'" :action="route('rooms.close', $room)" method="PATCH" confirm-label="Close room">
                        <x-slot:trigger><x-button variant="secondary" icon="heroicon-m-lock-closed">Close room</x-button></x-slot:trigger>
                        No one can move in until the room is reopened. A room can only be closed once everyone has moved out.
                    </x-confirm-dialog>
                @else
                    <x-confirm-dialog :title="'Reopen room '.$room->code.'?'" :action="route('rooms.reopen', $room)" method="PATCH" confirm-label="Reopen room" tone="primary">
                        <x-slot:trigger><x-button variant="secondary" icon="heroicon-m-lock-open">Reopen room</x-button></x-slot:trigger>
                        Tenants can move in again.
                    </x-confirm-dialog>
                @endif
            @endcan

            @can('delete', $room)
                @if ($room->stays_count === 0)
                    <x-confirm-dialog :title="'Delete room '.$room->code.'?'" :action="route('rooms.destroy', $room)" method="DELETE" confirm-label="Delete room">
                        <x-slot:trigger><x-button variant="ghost" icon="heroicon-m-trash">Delete</x-button></x-slot:trigger>
                        This removes the room for good. Only rooms that have never had a tenant can be deleted.
                    </x-confirm-dialog>
                @endif
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="mt-8 grid items-start gap-6 lg:grid-cols-3 [&>*]:min-w-0">
        <div class="min-w-0 space-y-6 lg:col-span-2">
            <x-card title="Current tenants" :description="$occupied.' of '.$room->capacity.' '.\Illuminate\Support\Str::plural('bed', $room->capacity).' taken'" :padded="false">
                @if ($currentStays->isEmpty())
                    <p class="px-5 py-8 text-center text-sm text-muted sm:px-6">No one is staying in this room right now.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($currentStays as $stay)
                            <li class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1 px-5 py-4 sm:px-6">
                                <div class="min-w-0">
                                    <a href="{{ route('tenants.show', $stay->tenant) }}" class="font-semibold text-ink underline-offset-4 hover:underline">{{ $stay->tenant->full_name }}</a>
                                    <p class="text-sm text-muted">Moved in <x-date :value="$stay->move_in_date" /></p>
                                </div>
                                <p class="text-sm text-muted"><x-money :amount="$stay->monthly_rate" class="font-medium text-ink" /> a month</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            <section>
                <h2 class="mb-3 font-display text-xl font-medium text-ink">Stay history</h2>
                @if ($history->isEmpty())
                    <p class="rounded-lg border border-dashed border-line px-5 py-6 text-sm text-muted">No past tenants yet. Tenants appear here after they move out.</p>
                @else
                    <x-table caption="Past stays in room {{ $room->code }}">
                        <x-slot:head>
                            <th>Tenant</th><th>Moved in</th><th>Moved out</th><th class="num">Rate</th>
                        </x-slot:head>
                        @foreach ($history as $stay)
                            <tr>
                                <td><a href="{{ route('tenants.show', $stay->tenant) }}" class="font-medium text-ink underline-offset-4 hover:underline">{{ $stay->tenant->full_name }}</a></td>
                                <td><x-date :value="$stay->move_in_date" /></td>
                                <td><x-date :value="$stay->move_out_date" /></td>
                                <td class="num"><x-money :amount="$stay->monthly_rate" /></td>
                            </tr>
                        @endforeach
                        <x-slot:footer>{{ $history->links() }}</x-slot:footer>
                    </x-table>
                @endif
            </section>
        </div>

        <x-card>
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-medium text-muted">Free beds</p>
                    <p class="mt-1 font-display text-[2.5rem] leading-none font-medium text-ink tabular">{{ $room->isOpen() ? $free : 0 }}</p>
                </div>
                <x-status-badge :tone="$occupancy->tone()">{{ $occupancy->label() }}</x-status-badge>
            </div>
            <x-bed-dots :occupied="$occupied" :capacity="$room->capacity" size="lg" class="mt-5" />

            <dl class="mt-6 divide-y divide-line border-t border-line text-sm">
                <div class="flex justify-between gap-4 py-3"><dt class="text-muted">Rate per bed</dt><dd><x-money :amount="$room->monthly_rate" class="font-semibold" /> <span class="text-muted">a month</span></dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-muted">Beds</dt><dd class="tabular">{{ $room->capacity }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-muted">Floor</dt><dd>{{ $room->floorLabel() }}</dd></div>
                <div class="flex justify-between gap-4 py-3"><dt class="text-muted">Amenities</dt><dd class="text-right">{{ $room->amenities ?: '—' }}</dd></div>
            </dl>

            @if ($room->notes)
                <div class="border-t border-line pt-4">
                    <p class="text-sm font-medium text-muted">Notes</p>
                    <p class="mt-1 text-sm whitespace-pre-line text-ink">{{ $room->notes }}</p>
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.staff>
