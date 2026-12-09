@props([
    'label',
    'name',
    'type' => 'select', // select | search | date
    'value' => null,
    'options' => [],
    'placeholder' => null,
])

{{-- Compact control for filter bars; the label is visually hidden. --}}
<label class="contents">
    <span class="sr-only">{{ $label }}</span>
    @if ($type === 'search')
        <span class="relative block w-full sm:w-64">
            <x-heroicon-m-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
            <input type="search" name="{{ $name }}" value="{{ $value }}" placeholder="{{ $placeholder }}"
                {{ $attributes->class(['block h-10 w-full rounded-md border border-line bg-white pr-3 pl-9 text-sm text-ink placeholder:text-muted/70 transition-colors focus:border-gold focus:ring-2 focus:ring-gold/40 focus:outline-none']) }}>
        </span>
    @elseif ($type === 'date')
        <input type="date" name="{{ $name }}" value="{{ $value }}"
            {{ $attributes->class(['h-10 rounded-md border border-line bg-white px-3 text-sm text-ink tabular transition-colors focus:border-gold focus:ring-2 focus:ring-gold/40 focus:outline-none']) }}>
    @else
        <select name="{{ $name }}" {{ $attributes->class(['h-10 rounded-md border border-line bg-white pr-8 pl-3 text-sm text-ink transition-colors focus:border-gold focus:ring-2 focus:ring-gold/40 focus:outline-none']) }}>
            @unless ($placeholder === false)<option value="">{{ $placeholder ?? $label }}</option>@endunless
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @endif
</label>
