@props(['summary', 'code', 'fallback'])
@php
    $used = collect($summary['visits'])->filter(fn ($visit) => $visit['lines'][$code]['sold'] > 0)->map(fn ($visit) => $visit['lines'][$code]['unit_price'] ?? $fallback);
    $min = $used->min() ?? $fallback;
    $max = $used->max() ?? $fallback;
@endphp
@rupiah($min)@if ($min !== $max) – @rupiah($max)@endif
