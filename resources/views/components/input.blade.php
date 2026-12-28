@props(['name', 'label', 'type' => 'text', 'value' => null, 'id' => null, 'hint' => null, 'optional' => false, 'prefix' => null, 'icon' => null, 'money' => false])

@php
    // amounts[5] menjadi amounts.5, sesuai kunci error dan old input Laravel.
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id ??= str_replace('.', '-', $key);
    $invalid = $errors->has($key);
    $isPassword = $type === 'password';
    $value = $isPassword ? null : old($key, $value);

    if ($money) {
        $prefix = 'Rp';
        $value = ctype_digit((string) $value) ? number_format((int) $value, 0, ',', '.') : $value;
    }
@endphp

<x-field :name="$key" :$label :$id :$hint :$optional>
    <div class="relative" @if ($isPassword) x-data="{ visible: false }" @endif>
        @if ($prefix || $icon)
            <span class="pointer-events-none absolute inset-y-0 left-0 flex w-12 items-center justify-center font-medium text-ink-soft">
                @if ($icon)
                    <x-icon :name="$icon" size="size-5" />
                @else
                    {{ $prefix }}
                @endif
            </span>
        @endif

        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($money) data-money inputmode="numeric" autocomplete="off" @endif
            @if ($isPassword) x-bind:type="visible ? 'text' : 'password'" @else value="{{ $value }}" @endif
            @if ($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif
            {{ $attributes->class([
                'form-input block min-h-12 w-full rounded-lg bg-white text-sm placeholder:text-ink-soft focus:border-plum focus:ring-1 focus:ring-plum',
                'border-rose' => $invalid,
                'border-ink/15' => ! $invalid,
                'pl-12' => $prefix || $icon,
                'pr-12' => $isPassword,
                'tabular-nums' => $money,
            ]) }}
        >

        @if ($isPassword)
            <button type="button" x-on:click="visible = ! visible" x-bind:aria-label="visible ? 'Sembunyikan password' : 'Lihat password'" aria-label="Lihat password" class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-xl text-ink-soft hover:text-plum">
                <x-icon name="eye" size="size-5" x-show="! visible" />
                <x-icon name="eye-off" size="size-5" x-show="visible" x-cloak />
            </button>
        @endif
    </div>
</x-field>
