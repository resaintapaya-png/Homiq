{{-- One request on the board or list. --}}
<a href="{{ route('maintenance.show', $item) }}"
    class="block rounded-lg border border-line bg-white p-4 shadow-card transition-colors duration-150 hover:border-ink/25">
    <div class="flex items-start justify-between gap-3">
        <p class="min-w-0 font-medium text-ink">{{ $item->title }}</p>
        @if ($item->priority !== \App\Enums\MaintenancePriority::Normal)
            <x-request-priority :priority="$item->priority" class="shrink-0" />
        @endif
    </div>
    <p class="mt-1.5 text-sm text-muted">
        Room {{ $item->room->code }}, {{ $item->reporterName() }}
    </p>
    <p class="mt-0.5 text-xs text-muted">
        @if ($item->isResolved())
            Resolved <x-date :value="$item->resolved_at" />
        @else
            Reported <x-date :value="$item->created_at" />, {{ $item->created_at->diffForHumans(['parts' => 1]) }}
        @endif
    </p>
</a>
