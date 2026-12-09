@php
    $filtered = collect($filters)->filter(fn ($v) => filled($v))->isNotEmpty();
    $viewUrl = fn (string $v) => route('rooms.index', array_filter([...$filters, 'view' => $v === 'board' ? 'board' : null]));
    $isEmpty = $view === 'board' ? $rooms->isEmpty() : $rooms->isEmpty();
@endphp

<x-layouts.staff title="Rooms">
    <x-page-header title="Rooms"
        :description="$summary['rooms'] === 0
            ? 'Add your rooms and their beds to start tracking occupancy.'
            : $summary['rooms'].' '.\Illuminate\Support\Str::plural('room', $summary['rooms']).'. '.$summary['occupied'].' of '.$summary['beds'].' beds taken in open rooms.'">
        <x-slot:actions>
            <x-button :href="route('rooms.create')" icon="heroicon-m-plus">Add room</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-8 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="inline-flex self-start rounded-md border border-line bg-white p-0.5" role="group" aria-label="Layout">
            @foreach (['list' => 'List', 'board' => 'Board'] as $key => $label)
                <a href="{{ $viewUrl($key) }}" @if ($view === $key) aria-current="page" @endif
                    @class([
                        'inline-flex h-9 items-center gap-2 rounded-[5px] px-3.5 text-sm font-medium transition-colors duration-150',
                        'bg-ink text-paper' => $view === $key,
                        'text-muted hover:text-ink' => $view !== $key,
                    ])>
                    <x-dynamic-component :component="$key === 'list' ? 'heroicon-m-bars-3' : 'heroicon-m-squares-2x2'" class="size-4" aria-hidden="true" />
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <x-filter-bar :action="route('rooms.index')" :active="$filtered" :keep="$view === 'board' ? ['view' => 'board'] : []">
            <x-filter-control type="search" label="Search rooms" name="search" :value="$filters['search'] ?? ''" placeholder="Room code or name" />
            <x-filter-control label="Floor" name="floor" placeholder="All floors" :value="$filters['floor'] ?? ''"
                :options="$floors->mapWithKeys(fn ($f) => [$f => $f === 0 ? 'Ground floor' : 'Floor '.$f])->all()" />
            <x-filter-control label="Status" name="status" placeholder="Any status" :value="$filters['status'] ?? ''"
                :options="['vacancy' => 'Has vacancy', 'full' => 'Full', 'closed' => 'Closed']" />
        </x-filter-bar>
    </div>

    <div class="mt-6">
        @if ($isEmpty)
            <x-card :padded="false">
                @if ($filtered)
                    <x-empty-state title="No rooms match" icon="heroicon-o-magnifying-glass">
                        Try a different search or clear the filters.
                    </x-empty-state>
                @else
                    <x-empty-state title="No rooms yet" icon="heroicon-o-home-modern">
                        Add each room with its number of beds and monthly rate per bed.
                        <x-slot:action><x-button :href="route('rooms.create')" icon="heroicon-m-plus">Add room</x-button></x-slot:action>
                    </x-empty-state>
                @endif
            </x-card>
        @elseif ($view === 'board')
            <div class="space-y-8">
                @foreach ($rooms as $floor => $floorRooms)
                    <section aria-labelledby="floor-{{ $floor }}">
                        <div class="mb-3 flex items-baseline justify-between gap-4 border-b border-line pb-2">
                            <h2 id="floor-{{ $floor }}" class="font-display text-xl font-medium text-ink">{{ $floorRooms->first()->floorLabel() }}</h2>
                            <p class="text-sm text-muted tabular">
                                {{ $floorRooms->sum(fn ($r) => $r->vacantBeds() * (int) $r->isOpen()) }} free {{ \Illuminate\Support\Str::plural('bed', $floorRooms->sum(fn ($r) => $r->vacantBeds() * (int) $r->isOpen())) }}
                            </p>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                            @foreach ($floorRooms as $room)
                                <x-room-tile :room="$room" />
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @else
            <x-table caption="Rooms">
                <x-slot:head>
                    <th>Room</th>
                    <th>Floor</th>
                    <th>Beds</th>
                    <th class="num">Rate per bed</th>
                    <th>Status</th>
                </x-slot:head>
                @foreach ($rooms as $room)
                    @php $occupancy = $room->occupancy(); @endphp
                    <tr>
                        <td class="whitespace-nowrap">
                            <a href="{{ route('rooms.show', $room) }}" class="font-semibold text-ink underline-offset-4 hover:underline">{{ $room->code }}</a>
                            @if ($room->name)<span class="ml-1.5 text-muted">{{ $room->name }}</span>@endif
                        </td>
                        <td class="whitespace-nowrap text-muted">{{ $room->floorLabel() }}</td>
                        <td>
                            <span class="inline-flex items-center gap-3">
                                <x-bed-dots :occupied="$room->occupiedBeds()" :capacity="$room->capacity" />
                                <span class="text-muted tabular">{{ $room->occupiedBeds() }}/{{ $room->capacity }}</span>
                            </span>
                        </td>
                        <td class="num"><x-money :amount="$room->monthly_rate" /></td>
                        <td><x-status-badge :tone="$occupancy->tone()">{{ $occupancy->label() }}</x-status-badge></td>
                    </tr>
                @endforeach
                <x-slot:footer>{{ $rooms->links() }}</x-slot:footer>
            </x-table>
        @endif
    </div>
</x-layouts.staff>
