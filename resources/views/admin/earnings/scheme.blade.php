@php
    // Dua baris kosong di akhir untuk menambah tingkat.
    $tiers = [...$scheme->tiers, null, null];
@endphp

<x-layouts.app title="Aturan insentif">
    <x-page-header title="Aturan insentif" :back="route('admin.earnings.index')" />

    <form method="POST" action="{{ route('admin.earnings.scheme.update') }}" class="grid max-w-3xl gap-8">
        @csrf
        @method('PUT')

        <div class="max-w-sm">
            <x-input name="effective_from" label="Berlaku mulai" type="date" :value="today()->max($scheme->effective_from)->toDateString()" hint="Hari sebelum tanggal ini tetap memakai aturan lama." required />
        </div>

        <fieldset class="min-w-0">
            <legend class="font-display text-lg font-semibold">Rate dan uang makan</legend>
            <p class="text-sm text-ink-soft">Dilihat dari omzet satu sales dalam sehari. Kosongkan batas omzet untuk menghapus baris.</p>
            @error('tiers')
                <p role="alert" class="mt-2 text-sm font-medium text-rose-deep">{{ $message }}</p>
            @enderror
            <div class="mt-4 divide-y divide-ink/15 border-y border-ink/15">
                @foreach ($tiers as $index => $tier)
                    <div class="grid grid-cols-[1fr_4.5rem] gap-3 py-4 md:grid-cols-[1fr_6rem_1fr]">
                        <x-input :name="'tiers['.$index.'][min]'" label="Omzet mulai" money :value="$tier['min'] ?? null" :placeholder="$tier ? null : 'Tambah'" />
                        <x-input :name="'tiers['.$index.'][rate]'" label="Rate %" inputmode="decimal" :value="$tier ? \App\Support\Percent::format($tier['rate_bp']) : null" autocomplete="off" />
                        <div class="col-span-2 md:col-span-1"><x-input :name="'tiers['.$index.'][meal]'" label="Uang makan" money :value="$tier['meal'] ?? null" /></div>
                    </div>
                @endforeach
            </div>
        </fieldset>

        <fieldset class="min-w-0">
            <legend class="font-display text-lg font-semibold">Tambahan</legend>
            <div class="mt-4 grid gap-5 md:grid-cols-2">
                <x-input name="fuel_amount" label="Uang bensin per hari masuk" money :value="$scheme->fuel_amount" required />
                <x-input name="bonus" label="Bonus dua bulanan (%)" inputmode="decimal" :value="\App\Support\Percent::format($scheme->bonus_bp)" hint="Persen dari omzet Jan-Feb, Mar-Apr, dan seterusnya." required autocomplete="off" />
                <x-input name="product_amount" label="Uang per produk" money :value="$scheme->product_amount" required />
                <x-input name="product_max" label="Maksimal produk per hari" type="number" min="0" max="100" inputmode="numeric" :value="$scheme->product_max" required />
            </div>
        </fieldset>

        <x-button class="md:justify-self-start">Simpan aturan</x-button>
    </form>

    @if ($schemes->count() > 1)
        <section class="mt-10 max-w-3xl">
            <h2 class="text-lg">Riwayat aturan</h2>
            <ul class="mt-2 divide-y divide-ink/10 border-y border-ink/15">
                @foreach ($schemes as $old)
                    <li class="py-3">
                        <span class="block font-semibold">Mulai {{ \Carbon\CarbonImmutable::parse($old->effective_from)->translatedFormat('j M Y') }}</span>
                        <span class="block text-sm text-ink-soft">Rate {{ collect($old->tiers)->map(fn (array $tier): string => \App\Support\Percent::format($tier['rate_bp']).'%')->implode(', ') }}. Bensin @rupiah($old->fuel_amount), produk @rupiah($old->product_amount).</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.app>
