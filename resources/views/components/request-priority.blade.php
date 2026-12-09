@props(['priority'])
<x-status-badge :tone="$priority->tone()" {{ $attributes }}>{{ $priority->label() }} priority</x-status-badge>