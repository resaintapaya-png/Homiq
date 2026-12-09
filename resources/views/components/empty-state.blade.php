@props([
    'title',
    'icon' => 'heroicon-o-inbox',
])

<div {{ $attributes->class(['flex flex-col items-center px-6 py-12 text-center']) }}>
    <span class="grid size-12 place-items-center rounded-full border border-line bg-paper text-gold-ink" aria-hidden="true">
        <x-dynamic-component :component="$icon" class="size-6" />
    </span>
    <h3 class="mt-4 font-display text-xl font-medium text-ink">{{ $title }}</h3>
    @if ($slot->isNotEmpty())
        <p class="mt-1.5 max-w-sm text-sm text-muted">{{ $slot }}</p>
    @endif
    @isset($action)
        <div class="mt-5">{{ $action }}</div>
    @endisset
</div>
