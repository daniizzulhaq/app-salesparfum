@props(['percent' => 0, 'label' => 'Progres target', 'plate' => true, 'onDark' => false, 'bind' => null])

@php
    $percent = max(0, (int) floor($percent));
    $clip = 'botol-'.\Illuminate\Support\Str::random(8);
    // Tinggi ruang cairan 106 unit; botol penuh di 100% walau target terlampaui.
    $level = $percent === 0 ? 112 : 106 - (106 * min(100, $percent) / 100);
@endphp

{{-- Elemen khas: botol parfum yang terisi cairan amber sesuai persentase target.
     `bind` berisi ekspresi Alpine untuk persentase yang berubah tanpa reload. --}}
<svg viewBox="0 0 120 164" @if ($plate) role="img" aria-label="{{ $label }}: {{ $percent }}%" @else aria-hidden="true" @endif {{ $attributes->class('shrink-0') }}>
    <defs><clipPath id="{{ $clip }}"><rect x="13" y="49" width="94" height="106" rx="15" /></clipPath></defs>
    <rect x="42" y="3" width="36" height="26" rx="5" @class([$onDark ? 'fill-plum-soft' : 'fill-plum']) />
    <rect x="50" y="31" width="20" height="11" class="fill-amber" />
    <rect x="8" y="44" width="104" height="116" rx="20" class="fill-white" />
    <g clip-path="url(#{{ $clip }})">
        <g class="bottle-liquid" @if ($bind) x-bind:style="`--level: ${({{ $bind }}) > 0 ? 106 - 1.06 * Math.min(100, {{ $bind }}) : 112}px`" @endif style="--level: {{ round($level, 1) }}px">
            <path d="M0 50 Q30 45 60 50 T120 50 V170 H0 Z" class="fill-amber" />
        </g>
        <rect x="20" y="60" width="5" height="70" rx="2.5" class="fill-white/50" />
    </g>
    <rect x="8" y="44" width="104" height="116" rx="20" fill="none" stroke-width="3" @class([$onDark ? 'stroke-plum-soft' : 'stroke-plum']) />
    @if ($plate)
        <rect x="30" y="86" width="60" height="34" rx="4" class="fill-white" />
        <text x="60" y="110" text-anchor="middle" class="fill-ink font-display text-[20px] font-bold tabular-nums">{{ $percent }}%</text>
    @endif
</svg>
