@props([
    'action',
    'active' => false, // any filter applied
    'keep' => [],      // extra query values to carry (e.g. ['view' => 'board'])
])

{{-- GET filter form: search box plus any selects passed in the slot. --}}
<form method="GET" action="{{ $action }}" role="search" {{ $attributes->class(['flex flex-wrap items-center gap-2']) }}>
    @foreach ($keep as $keepName => $keepValue)
        <input type="hidden" name="{{ $keepName }}" value="{{ $keepValue }}">
    @endforeach

    {{ $slot }}

    <x-button type="submit" variant="secondary">Apply</x-button>
    @if ($active)
        <x-button variant="ghost" :href="$action.(count($keep) ? '?'.http_build_query($keep) : '')">Clear</x-button>
    @endif
</form>
