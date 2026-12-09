@props(['amount'])
<span {{ $attributes->class(['tabular whitespace-nowrap']) }}>{{ \App\Support\Money::format($amount) }}</span>