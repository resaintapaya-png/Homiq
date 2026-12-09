@props(['tone' => 'dark'])
{{-- The product name, set in Fraunces with a short gold rule. Name comes from config('app.name'). --}}
<span {{ $attributes->class(['inline-flex flex-col gap-1.5']) }}>
    <span @class([
        'font-display text-[1.375rem] leading-none font-semibold tracking-[0.18em]',
        'text-paper' => $tone === 'light',
        'text-ink' => $tone === 'dark',
    ])>{{ config('app.name') }}</span>
    <span class="block h-px w-6 bg-gold" aria-hidden="true"></span>
</span>
