@props(['id', 'title', 'action', 'method' => 'POST', 'confirm' => 'Ya', 'variant' => 'primary'])

{{-- Dibuka dengan document.getElementById(id).showModal(); fokus dan tombol Esc ditangani browser. --}}
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" onclick="if (event.target === this) this.close()" {{ $attributes->class('m-auto w-[calc(100%-2rem)] max-w-sm rounded-2xl bg-white p-0 text-ink shadow-float backdrop:bg-ink/50') }}>
    <form method="POST" action="{{ $action }}" class="p-6">
        @csrf
        @method($method)
        <h2 id="{{ $id }}-title" class="text-xl">{{ $title }}</h2>
        <div class="mt-2 text-ink-soft">{{ $slot }}</div>
        <div class="mt-6 grid grid-cols-2 gap-3">
            <x-button type="button" variant="secondary" class="!px-3" autofocus onclick="this.closest('dialog').close()">Batal</x-button>
            <x-button :$variant class="whitespace-nowrap !px-3">{{ $confirm }}</x-button>
        </div>
    </form>
</dialog>
