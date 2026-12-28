@props(['name', 'size' => 'size-6'])

<svg {{ $attributes->class([$size, 'shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! \App\Support\Icons::PATHS[$name] !!}</svg>
