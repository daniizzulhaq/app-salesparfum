@props(['code', 'field', 'value', 'legacy' => false])
@php($fieldLabel = ['bonus' => 'Bonus', 'refill' => 'Refill', 'empty_return' => 'Botol kosong'][$field] ?? 'Kolom')
@if (! \App\Support\FieldProducts::supports($code, $field) && (! $legacy || (int) $value === 0))
    <x-unused-field :label="$fieldLabel.' '.$code.' tidak dipakai'" class="!min-h-7 !rounded-sm" />
@else
    {{ $value }}
@endif
