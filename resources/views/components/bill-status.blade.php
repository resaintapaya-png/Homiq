@props(['bill'])
@php $status = $bill->status(); @endphp
<x-status-badge :tone="$status->tone()" {{ $attributes }}>{{ $status->label() }}</x-status-badge>