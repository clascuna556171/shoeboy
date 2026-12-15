@props(['value' => 0])

<span {{ $attributes->merge(['class' => 'tabular-nums whitespace-nowrap']) }}>₱{{ number_format((float) $value, 2) }}</span>
