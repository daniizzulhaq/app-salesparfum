@props(['name' => null, 'label' => 'Jumlah', 'value' => 1, 'min' => 1, 'max' => 999])

<div x-data="stepper(@js(['value' => (int) $value, 'min' => (int) $min, 'max' => (int) $max]))" x-modelable="value" role="group" aria-label="{{ $label }}" {{ $attributes->class('inline-flex items-center rounded-xl border border-ink/25 bg-white') }}>
    <button type="button" x-on:click="set(value - 1)" x-bind:disabled="value <= min" aria-label="Kurangi" class="flex size-12 items-center justify-center rounded-xl text-plum disabled:text-ink/30">
        <x-icon name="minus" size="size-5" />
    </button>
    <input type="text" inputmode="numeric" @if ($name) name="{{ $name }}" @endif value="{{ $value }}" x-bind:value="value" x-on:change="set($event.target.value); $event.target.value = value" x-on:keydown.enter.prevent="$el.blur()" aria-label="{{ $label }}" class="w-11 self-stretch border-0 bg-transparent p-0 text-center font-display text-lg font-semibold tabular-nums">
    <button type="button" x-on:click="set(value + 1)" x-bind:disabled="value >= max" aria-label="Tambah" class="flex size-12 items-center justify-center rounded-xl text-plum disabled:text-ink/30">
        <x-icon name="plus" size="size-5" />
    </button>
</div>
