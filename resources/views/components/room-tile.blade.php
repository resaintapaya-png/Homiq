@props(['room'])

@php
    $occupancy = $room->occupancy();
    $occupied = $room->occupiedBeds();
@endphp

{{-- One room on the room board. Click to open it. --}}
<a href="{{ route('rooms.show', $room) }}" {{ $attributes->class([
    'group flex flex-col gap-4 rounded-lg border bg-white p-4 shadow-card transition-colors duration-150 hover:border-ink/25',
    'border-line' => $occupancy !== \App\Enums\Occupancy::Closed,
    'border-dashed border-line bg-paper shadow-none' => $occupancy === \App\Enums\Occupancy::Closed,
]) }}>
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <p class="font-display text-2xl leading-none font-medium text-ink">{{ $room->code }}</p>
            <p class="mt-1.5 truncate text-[0.8125rem] text-muted">{{ $room->name ?: $room->capacity.' '.\Illuminate\Support\Str::plural('bed', $room->capacity) }}</p>
        </div>
        <x-status-badge :tone="$occupancy->tone()">{{ $occupancy->label() }}</x-status-badge>
    </div>

    <div class="flex items-center justify-between gap-3">
        <x-bed-dots :occupied="$occupied" :capacity="$room->capacity" />
        <span class="text-[0.8125rem] text-muted tabular">{{ $occupied }}/{{ $room->capacity }}</span>
    </div>
</a>
