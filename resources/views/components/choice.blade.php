@props(['name', 'value', 'label', 'icon' => null, 'checked' => false, 'stacked' => false])

{{-- Pilihan besar (metode bayar). Atribut tambahan, misalnya x-model, masuk ke input. --}}
<label @class([
    'choice relative flex cursor-pointer rounded-xl border border-ink/15 bg-white text-xs font-semibold transition-colors has-[:checked]:border-plum has-[:checked]:bg-plum-soft has-[:checked]:text-plum',
    'min-h-20 flex-col items-center justify-center gap-1.5 px-2' => $stacked,
    'min-h-16 items-center gap-3 px-4' => ! $stacked,
])>
    <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($checked) {{ $attributes->class('sr-only') }}>
    @if ($icon)
        <x-icon :name="$icon" />
    @endif
    {{ $label }}
</label>
