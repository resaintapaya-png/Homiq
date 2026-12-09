@props([
    'title',
    'description' => null,
])

<div {{ $attributes->class(['flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="min-w-0">
        <h1 class="font-display text-[1.875rem] leading-tight font-medium text-ink sm:text-[2.25rem]">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1.5 max-w-2xl text-[0.9375rem] text-muted">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
