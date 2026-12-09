<x-layouts.portal title="Requests">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-[2rem] leading-tight font-medium text-ink">Requests</h1>
            <p class="mt-1 text-[0.9375rem] text-muted">Problems you’ve reported and what the office has done.</p>
        </div>
        @if ($canReport)
            <x-button :href="route('portal.requests.create')" icon="heroicon-m-plus">Report a problem</x-button>
        @endif
    </div>

    @if ($requests->isEmpty())
        <div class="mt-8 rounded-lg border border-line bg-white shadow-card">
            <x-empty-state title="No requests yet" icon="heroicon-o-wrench-screwdriver">
                Something broken or not working in your room? Report it and follow its progress here.
            </x-empty-state>
        </div>
    @else
        <ul class="mt-8 divide-y divide-line rounded-lg border border-line bg-white shadow-card">
            @foreach ($requests as $item)
                <li>
                    <a href="{{ route('portal.requests.show', $item) }}" class="flex min-h-18 items-center justify-between gap-4 px-5 py-4 transition-colors hover:bg-paper">
                        <span class="min-w-0">
                            <span class="block truncate font-medium text-ink">{{ $item->title }}</span>
                            <span class="block text-sm text-muted">Room {{ $item->room->code }}, reported <x-date :value="$item->created_at" /></span>
                        </span>
                        <x-request-status :status="$item->status" class="shrink-0" />
                    </a>
                </li>
            @endforeach
        </ul>
        @if ($requests->hasPages())<div class="mt-4">{{ $requests->links() }}</div>@endif
    @endif
</x-layouts.portal>
