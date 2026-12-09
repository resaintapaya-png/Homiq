@props([
    'variant' => 'primary',  // primary | secondary | ghost | danger
    'size' => 'md',          // sm | md | lg
    'href' => null,
    'type' => 'button',
    'icon' => null,          // heroicon component name, e.g. "heroicon-o-plus"
])

@php
    $classes = \Illuminate\Support\Arr::toCssClasses([
        'inline-flex items-center justify-center gap-2 rounded-md font-semibold whitespace-nowrap select-none',
        'transition-colors duration-150 ease-(--ease-calm)',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold',
        'disabled:pointer-events-none disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50',
        'h-8 px-3 text-[0.8125rem]' => $size === 'sm',
        'h-10 px-4 text-sm' => $size === 'md',
        'h-12 px-6 text-[0.9375rem]' => $size === 'lg',
        'bg-ink text-paper hover:bg-charcoal' => $variant === 'primary',
        'border border-line bg-white text-ink hover:border-ink/25 hover:bg-paper' => $variant === 'secondary',
        'text-ink hover:bg-ink/5' => $variant === 'ghost',
        'bg-brick text-white hover:bg-brick/90' => $variant === 'danger',
    ]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-dynamic-component :component="$icon" class="size-4 shrink-0" aria-hidden="true" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-dynamic-component :component="$icon" class="size-4 shrink-0" aria-hidden="true" />@endif
        {{ $slot }}
    </button>
@endif
