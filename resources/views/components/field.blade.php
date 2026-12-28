@props(['name', 'label', 'id' => null, 'hint' => null, 'optional' => false])

{{-- Kerangka label, petunjuk, dan pesan error untuk semua jenis isian. --}}
<div>
    <label for="{{ $id ?? $name }}" class="mb-1.5 block text-sm font-semibold">
        {{ $label }}
        @if ($optional)
            <span class="font-normal text-ink-soft">(opsional)</span>
        @endif
    </label>

    {{ $slot }}

    @if ($errors->has($name))
        <p id="{{ $id ?? $name }}-error" class="mt-1.5 flex items-start gap-1.5 text-sm font-medium text-rose-deep">
            <x-icon name="circle-alert" size="size-4" class="mt-0.5" />{{ $errors->first($name) }}
        </p>
    @elseif ($hint)
        <p id="{{ $id ?? $name }}-hint" class="mt-1.5 text-sm text-ink-soft">{{ $hint }}</p>
    @endif
</div>
