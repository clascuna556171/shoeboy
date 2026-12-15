@props(['value' => 0])

@php
    $amount = (float) $value;
    $prefix = $amount > 0 ? '+' : ($amount < 0 ? '−' : '');
@endphp

<span {{ $attributes->merge(['class' => 'tabular-nums whitespace-nowrap']) }}>{{ $prefix }}₱{{ number_format(abs($amount), 2) }}</span>
