@props(['variant' => 'primary', 'icon' => null, 'href' => null, 'type' => 'submit', 'block' => false, 'size' => 'md', 'lock' => true])

@php
    $classes = [
        'inline-flex items-center justify-center gap-2 rounded-lg font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-60',
        'min-h-12 px-5 text-sm' => $size === 'md',
        'min-h-tap px-4 text-sm' => $size === 'sm',
        'w-full' => $block,
        'bg-plum text-white hover:bg-plum-deep active:bg-plum-deep' => $variant === 'primary',
        'border border-plum/25 bg-white text-plum hover:border-plum/60 active:bg-plum-soft' => $variant === 'secondary',
        'bg-rose text-white hover:bg-rose-deep active:bg-rose-deep' => $variant === 'danger',
        'text-plum hover:bg-plum-soft active:bg-plum-soft' => $variant === 'ghost',
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)
            <x-icon :name="$icon" size="size-5" />
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" @if ($type === 'submit' && $lock) data-submit @endif {{ $attributes->class($classes) }}>
        <x-icon name="loader-circle" size="size-5" class="btn-spinner animate-spin" />
        @if ($icon)
            <x-icon :name="$icon" size="size-5" class="btn-icon" />
        @endif
        {{ $slot }}
    </button>
@endif
