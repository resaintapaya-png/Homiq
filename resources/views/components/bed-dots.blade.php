@props([
    'occupied',
    'capacity',
    'size' => 'md', // md | lg
])

{{-- Beds as dots: gold = taken, ring = free. The text alternative states the count. --}}
<span {{ $attributes->class(['inline-flex items-center', 'flex-wrap' => $size === 'lg', 'gap-1.5' => $size === 'md', 'gap-2' => $size === 'lg']) }}
    role="img" aria-label="{{ $occupied }} of {{ $capacity }} {{ \Illuminate\Support\Str::plural('bed', $capacity) }} taken">
    @for ($bed = 0; $bed < $capacity; $bed++)
        <span @class([
            'rounded-full',
            'size-2.5' => $size === 'md',
            'size-3.5' => $size === 'lg',
            'bg-gold' => $bed < $occupied,
            'ring-[1.5px] ring-muted/45 ring-inset' => $bed >= $occupied,
        ])></span>
    @endfor
</span>
