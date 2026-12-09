@props([
    'label',
    'name',
    'type' => 'text',
    'id' => null,
    'hint' => null,
    'value' => null,
    'required' => false,
    'options' => [],          // for type="select": [value => label]
    'placeholder' => null,    // for type="select": an empty first option
])

{{--
    A labelled form field with hint and error wiring.
    Pass a slot to supply a custom control (select, textarea); give it the same id and
    use $describedBy / $hasError from the "control" slot props via the attributes below.
--}}
@php
    $id ??= $name;
    $error = $errors->first($name);
    $describedBy = collect([$hint ? $id.'-hint' : null, $error ? $id.'-error' : null])->filter()->implode(' ');
    $controlClasses = \Illuminate\Support\Arr::toCssClasses([
        'block w-full rounded-md border bg-white px-3.5 text-[0.9375rem] text-ink placeholder:text-muted/70',
        'transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-gold/40',
        'h-11' => $type !== 'textarea',
        'py-2.5 min-h-28' => $type === 'textarea',
        'border-line focus:border-gold' => ! $error,
        'border-brick focus:border-brick' => $error,
    ]);
@endphp

<div {{ $attributes->only('class')->class(['space-y-1.5']) }}>
    <label for="{{ $id }}" class="block text-sm font-medium text-ink">
        {{ $label }}
        @unless ($required)<span class="font-normal text-muted">(optional)</span>@endunless
    </label>

    @if ($slot->isNotEmpty())
        {{ $slot }}
    @elseif ($type === 'select')
        <select
            id="{{ $id }}" name="{{ $name }}"
            @if ($required) required @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($error) aria-invalid="true" @endif
            {{ $attributes->except('class') }}
            class="{{ $controlClasses }} pr-9"
        >
            @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) old($name, $value) === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea
            id="{{ $id }}" name="{{ $name }}"
            @if ($required) required @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($error) aria-invalid="true" @endif
            {{ $attributes->except('class') }}
            class="{{ $controlClasses }}"
        >{{ old($name, $value) }}</textarea>
    @else
        <input
            id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
            @unless ($type === 'password') value="{{ old($name, $value) }}" @endunless
            @if ($required) required @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($error) aria-invalid="true" @endif
            {{ $attributes->except('class') }}
            class="{{ $controlClasses }}"
        >
    @endif

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-[0.8125rem] text-muted">{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $id }}-error" class="flex items-start gap-1.5 text-[0.8125rem] font-medium text-brick">
            <x-heroicon-m-exclamation-circle class="mt-px size-4 shrink-0" aria-hidden="true" />
            {{ $error }}
        </p>
    @endif
</div>
