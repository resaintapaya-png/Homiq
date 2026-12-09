{{-- Session messages: "status"/"success" (confirmation) and "error" (something was refused).
     Pass :messages="['success' => '…']" to render specific messages instead. --}}
@props(['messages' => null])
@php
    $messages = collect($messages ?? [
        'success' => session('success') ?? session('status'),
        'error' => session('error'),
    ])->filter();
@endphp

@foreach ($messages as $type => $message)
    <div x-data="{ show: true }" x-show="show" x-transition.opacity.duration.150ms
        role="{{ $type === 'error' ? 'alert' : 'status' }}"
        {{ $attributes->class([
            'flex items-start gap-3 rounded-lg border px-4 py-3 text-sm',
            'border-moss/25 bg-moss-soft text-moss' => $type === 'success',
            'border-brick/25 bg-brick-soft text-brick' => $type === 'error',
        ]) }}>
        @if ($type === 'success')
            <x-heroicon-m-check-circle class="mt-px size-5 shrink-0" aria-hidden="true" />
        @else
            <x-heroicon-m-exclamation-triangle class="mt-px size-5 shrink-0" aria-hidden="true" />
        @endif
        <p class="flex-1 font-medium">{{ $message }}</p>
        <button type="button" @click="show = false" class="-m-1 rounded p-1 opacity-70 transition-opacity hover:opacity-100">
            <x-heroicon-m-x-mark class="size-4" aria-hidden="true" />
            <span class="sr-only">Dismiss</span>
        </button>
    </div>
@endforeach
