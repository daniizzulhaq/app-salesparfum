@props(['name', 'label', 'value' => null, 'id' => null, 'hint' => null, 'optional' => false, 'rows' => 3])

@php
    $id ??= $name;
    $invalid = $errors->has($name);
@endphp

<x-field :$name :$label :$id :$hint :$optional>
    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif
        {{ $attributes->class(['form-textarea block w-full rounded-lg bg-white text-sm placeholder:text-ink-soft focus:border-plum focus:ring-1 focus:ring-plum', $invalid ? 'border-rose' : 'border-ink/15']) }}
    >{{ old($name, $value) }}</textarea>
</x-field>
