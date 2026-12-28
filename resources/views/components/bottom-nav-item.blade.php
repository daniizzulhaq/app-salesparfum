@props(['href', 'icon', 'label', 'active' => false])

<a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->class([
    'flex min-h-16 flex-1 flex-col items-center justify-center gap-0.5 rounded-xl text-xs font-semibold',
    'text-plum' => $active,
    'text-ink-soft' => ! $active,
]) }}>
    <span @class(['rounded-full px-4 py-0.5 transition-colors', 'bg-plum-soft' => $active])><x-icon :name="$icon" /></span>
    {{ $label }}
</a>
