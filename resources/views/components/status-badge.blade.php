@props([
    'tone' => 'neutral', // success | warning | danger | neutral | gold
])

{{-- Every badge carries its text label; colour is never the only signal. --}}
@php
    $tones = [
        'success' => 'bg-moss-soft text-moss',
        'warning' => 'bg-amber-soft text-amber',
        'danger' => 'bg-brick-soft text-brick',
        'neutral' => 'bg-stone-soft text-stone',
        'gold' => 'bg-gold-soft text-gold-ink',
    ];
@endphp

<span {{ $attributes->class([
    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap',
    $tones[$tone] ?? $tones['neutral'],
]) }}>
    <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
    {{ $slot }}
</span>