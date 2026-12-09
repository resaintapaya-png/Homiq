@props(['status'])
<x-status-badge :tone="$status->tone()" {{ $attributes }}>{{ $status->label() }}</x-status-badge>