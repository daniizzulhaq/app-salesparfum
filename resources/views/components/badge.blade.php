@props(['tone' => 'plum', 'icon' => null])

<span {{ $attributes->class([
    'inline-flex items-center gap-1 whitespace-nowrap rounded-md px-2 py-0.5 text-sm font-semibold',
    'bg-plum-soft text-plum-deep' => $tone === 'plum',
    'bg-amber-soft text-amber-deep' => $tone === 'amber',
    'bg-sage-soft text-sage-deep' => $tone === 'sage',
    'bg-rose-soft text-rose-deep' => $tone === 'rose',
    'bg-porcelain-deep text-ink-soft' => $tone === 'muted',
]) }}>
    @if ($icon)
        <x-icon :name="$icon" size="size-4" />
    @endif
    {{ $slot }}
</span>
