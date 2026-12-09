@props([
    'name',
    'value',
    'label',
    'checked' => false,
    'disabled' => false,
])

{{-- One choice in a radio group, as a selectable card with a short explanation in the slot. --}}
<label {{ $attributes->class([
    'flex cursor-pointer items-start gap-3 rounded-lg border border-line bg-white p-4 transition-colors duration-150',
    'cursor-not-allowed opacity-60' => $disabled,
    'hover:border-ink/25 has-checked:border-ink has-checked:bg-paper has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-gold',
]) }}>
    <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($checked && ! $disabled) @disabled($disabled)
        class="mt-0.5 size-4 shrink-0 accent-ink focus-visible:outline-none">
    <span class="min-w-0">
        <span class="block text-sm font-semibold text-ink">{{ $label }}</span>
        @if ($slot->isNotEmpty())
            <span class="mt-0.5 block text-sm text-muted">{{ $slot }}</span>
        @endif
    </span>
</label>
