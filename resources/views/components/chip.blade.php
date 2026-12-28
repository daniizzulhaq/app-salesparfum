@props(['name', 'value', 'label', 'type' => 'radio', 'checked' => false])

{{-- Pilihan ringkas (ukuran, periode, filter). --}}
<label class="choice relative inline-flex min-h-tap min-w-tap cursor-pointer items-center justify-center whitespace-nowrap rounded-lg border border-ink/10 bg-white px-3 text-xs font-medium transition-colors has-[:checked]:border-plum has-[:checked]:bg-plum has-[:checked]:text-white">
    <input type="{{ $type }}" name="{{ $name }}" value="{{ $value }}" @checked($checked) {{ $attributes->class('sr-only') }}>
    {{ $label }}
</label>
