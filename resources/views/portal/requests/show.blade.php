@php
    $steps = \App\Enums\MaintenanceStatus::cases();
    $reached = array_search($request->status, $steps, true);
@endphp

<x-layouts.portal :title="$request->title">
    <a href="{{ route('portal.requests.index') }}" class="mb-4 inline-flex min-h-11 items-center gap-1 text-sm text-muted transition-colors hover:text-ink">
        <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> Requests
    </a>

    <h1 class="font-display text-[2rem] leading-tight font-medium text-ink">{{ $request->title }}</h1>
    <div class="mt-3 flex flex-wrap items-center gap-2">
        <x-request-status :status="$request->status" />
        <x-request-priority :priority="$request->priority" />
    </div>

    {{-- Progress: a real sequence, so it is shown as one. --}}
    <ol class="mt-8 grid grid-cols-3 gap-2" aria-label="Progress">
        @foreach ($steps as $i => $step)
            @php
                $done = $i <= $reached;
                $at = match ($step) {
                    \App\Enums\MaintenanceStatus::Open => $request->created_at,
                    \App\Enums\MaintenanceStatus::InProgress => $request->started_at,
                    \App\Enums\MaintenanceStatus::Resolved => $request->resolved_at,
                };
            @endphp
            <li @if ($i === $reached) aria-current="step" @endif>
                <span @class(['block h-1 rounded-full', 'bg-gold' => $done, 'bg-line' => ! $done])></span>
                <span @class(['mt-2 block text-sm', 'font-semibold text-ink' => $done, 'text-muted' => ! $done])>{{ $step->label() }}</span>
                @if ($done && $at)<span class="block text-xs text-muted"><x-date :value="$at" /></span>@endif
            </li>
        @endforeach
    </ol>

    <section class="mt-8 rounded-lg border border-line bg-white p-6 shadow-card">
        <dl class="space-y-4 text-[0.9375rem]">
            <div><dt class="text-sm text-muted">Room</dt><dd class="text-ink">Room {{ $request->room->code }}</dd></div>
            <div><dt class="text-sm text-muted">Reported</dt><dd class="text-ink"><x-date :value="$request->created_at" format="D MMMM YYYY, h:mm A" /></dd></div>
            @if ($request->description)
                <div><dt class="text-sm text-muted">Details</dt><dd class="whitespace-pre-line text-ink">{{ $request->description }}</dd></div>
            @endif
        </dl>
    </section>

    @if ($request->isResolved())
        <section class="mt-4 rounded-lg border border-line bg-white p-6 shadow-card">
            <h2 class="text-sm font-medium text-muted">What the office did</h2>
            <p class="mt-2 whitespace-pre-line text-ink">{{ $request->resolution_note }}</p>
        </section>
    @else
        <p class="mt-4 text-sm text-muted">The office updates this page as they work on it. If something changes, tell them in person or report a new problem.</p>
    @endif
</x-layouts.portal>
