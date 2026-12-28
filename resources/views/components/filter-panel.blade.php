@props(['filters', 'action'])

{{-- Filter terlipat di HP, selalu terbuka mulai tablet. --}}
<form method="GET" action="{{ $action }}" x-data="{ open: {{ $errors->isNotEmpty() ? 'true' : 'false' }} }" {{ $attributes->class('mb-5') }}>
    <div class="flex gap-2 md:hidden">
        <x-button type="button" variant="secondary" size="sm" icon="sliders-horizontal" x-on:click="open = ! open" x-bind:aria-expanded="open">
            Filter{{ $filters ? ' ('.count($filters).')' : '' }}
        </x-button>
        @if ($filters)
            <x-button variant="ghost" size="sm" :href="$action">Hapus filter</x-button>
        @endif
    </div>
    <div class="surface mt-3 hidden gap-4 p-5 md:mt-0 md:!grid md:grid-cols-2 xl:grid-cols-3" x-bind:class="open && '!grid'">
        {{ $slot }}
        <div class="flex items-end gap-2">
            <x-button :lock="false" class="flex-1">Terapkan</x-button>
            @if ($filters)
                <x-button variant="ghost" :href="$action" class="hidden md:inline-flex">Hapus filter</x-button>
            @endif
        </div>
    </div>
</form>
