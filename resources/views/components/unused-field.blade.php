@props(['label' => 'Tidak dipakai pada MASTER SO 2027'])
<span {{ $attributes->class('flex min-h-11 items-center justify-center rounded-lg bg-ink text-white/50') }} title="{{ $label }}">
    <span aria-hidden="true">—</span><span class="sr-only">{{ $label }}</span>
</span>
