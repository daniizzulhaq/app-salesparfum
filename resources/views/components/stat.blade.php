@props(['label', 'value', 'size' => 'md', 'tone' => 'ink'])

{{-- Angka: `lg` untuk satu angka utama per halaman, `md` untuk pendampingnya. --}}
<div {{ $attributes }}>
    <p @class(['text-ink-soft', 'text-base' => $size === 'lg', 'text-sm' => $size !== 'lg'])>{{ $label }}</p>
    <p @class([
        'money font-semibold',
        'mt-1 text-[clamp(2.25rem,11vw,3.5rem)] leading-none tracking-tight' => $size === 'lg',
        'mt-0.5 text-xl' => $size !== 'lg',
        'text-ink' => $tone === 'ink',
        'text-sage-deep' => $tone === 'sage',
        'text-rose-deep' => $tone === 'rose',
    ])>{{ $value }}</p>
    {{ $slot }}
</div>
