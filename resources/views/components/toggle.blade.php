@props(['name', 'label', 'hint' => null, 'checked' => false])

<label class="choice flex min-h-14 cursor-pointer items-center justify-between gap-4 rounded-xl">
    <span>
        <span class="block font-semibold">{{ $label }}</span>
        @if ($hint)
            <span class="block text-sm text-ink-soft">{{ $hint }}</span>
        @endif
    </span>
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" role="switch" name="{{ $name }}" value="1" @checked($checked) {{ $attributes->class('peer sr-only') }}>
    <span aria-hidden="true" class="relative h-7 w-12 shrink-0 rounded-full bg-ink/40 transition-colors after:absolute after:left-1 after:top-1 after:size-5 after:rounded-full after:bg-white after:transition-transform peer-checked:bg-sage peer-checked:after:translate-x-5"></span>
</label>
