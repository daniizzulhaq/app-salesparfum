@props(['name', 'label', 'options' => [], 'value' => null, 'id' => null, 'hint' => null, 'optional' => false, 'placeholder' => null])

@php
    $id ??= $name;
    $invalid = $errors->has($name);
    $selected = (string) old($name, $value);
@endphp

<x-field :$name :$label :$id :$hint :$optional>
    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif
        {{ $attributes->class(['form-select block min-h-12 w-full rounded-lg bg-white text-sm focus:border-plum focus:ring-1 focus:ring-plum', $invalid ? 'border-rose' : 'border-ink/15']) }}
    >
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
</x-field>
