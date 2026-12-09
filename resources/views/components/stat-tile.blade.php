@props([
    'label',
    'value' => null,
    'hint' => null,
    'href' => null,
])

@php $tag = $href ? 'a' : 'div'; @endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class([
    'group relative flex flex-col gap-3 rounded-lg border border-line bg-white px-5 py-4 shadow-card',
    'transition-colors duration-150 hover:border-ink/20' => $href,
]) }}>
    <span class="text-sm font-medium text-muted">{{ $label }}</span>
    <span class="font-display tabular text-[2rem] leading-none font-medium text-ink">{{ $value ?? $slot }}</span>
    @if ($hint)
        <span class="text-[0.8125rem] text-muted">{{ $hint }}</span>
    @endif
</{{ $tag }}>
