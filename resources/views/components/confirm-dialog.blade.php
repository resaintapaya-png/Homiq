@props([
    'title',
    'action',                       // form URL
    'method' => 'POST',
    'confirmLabel' => 'Confirm',
    'cancelLabel' => 'Cancel',
    'tone' => 'danger',             // danger | primary
    'open' => false,                // open on load, e.g. to show a validation error inside it
])

{{--
    Confirmation before a consequential action. Built on the native <dialog>,
    which gives focus trapping, Esc to close and a top layer for free.
    <x-confirm-dialog title="Close room 204?" :action="route(...)" method="PATCH" confirm-label="Close room">
        <x-slot:trigger><x-button variant="secondary">Close room</x-button></x-slot:trigger>
        Tenants can no longer be moved in until it is reopened.
    </x-confirm-dialog>
--}}
<div x-data @if ($open) x-init="$nextTick(() => $refs.dialog.showModal())" @endif {{ $attributes->class(['contents']) }}>
    <div @click="$refs.dialog.showModal()" class="contents">{{ $trigger }}</div>

    <dialog x-ref="dialog"
        @click.self="$refs.dialog.close()"
        aria-labelledby="{{ $id = 'confirm-'.\Illuminate\Support\Str::random(6) }}-title"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-lg border border-line bg-white p-0 text-ink shadow-lift backdrop:bg-ink/40 open:animate-[dialog-in_180ms_var(--ease-calm)]">
        <form method="POST" action="{{ $action }}" class="p-6">
            @csrf
            @unless (strtoupper($method) === 'POST') @method($method) @endunless

            <h2 id="{{ $id }}-title" class="font-display text-xl font-medium">{{ $title }}</h2>
            @if ($slot->isNotEmpty())
                <div class="mt-2 space-y-4 text-sm text-muted">{{ $slot }}</div>
            @endif

            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <x-button variant="secondary" @click="$refs.dialog.close()" autofocus>{{ $cancelLabel }}</x-button>
                <x-button type="submit" :variant="$tone">{{ $confirmLabel }}</x-button>
            </div>
        </form>
    </dialog>
</div>
