<x-layouts.base title="Komponen">
    <main class="mx-auto max-w-5xl space-y-10 px-4 py-8">
        <x-page-header title="Komponen" subtitle="Contoh tampilan dengan angka rekaan. Hanya terbuka di komputer development." />

        <section class="grid gap-6 md:grid-cols-[1fr_auto] md:items-end">
            <div>
                <x-stat label="Omzet bulan ini" :value="\App\Support\Rupiah::format(18750000)" size="lg" />
                <div class="mt-5 flex flex-wrap gap-x-8 gap-y-3 border-t border-ink/15 pt-4">
                    <x-stat label="Botol terjual" value="74" />
                </div>
            </div>
            <div class="flex items-end gap-5">
                @foreach ([0, 64, 112] as $percent)
                    <x-bottle :$percent class="h-32 w-auto" />
                @endforeach
            </div>
        </section>

        <section class="flex flex-wrap gap-3">
            <x-button type="button" icon="check">Simpan penjualan</x-button>
            <x-button type="button" variant="secondary" icon="download">Unduh Excel</x-button>
            <x-button type="button" variant="danger" icon="trash-2" onclick="document.getElementById('hapus').showModal()">Hapus</x-button>
            <x-button type="button" variant="ghost">Batal</x-button>
            <x-button type="button" disabled data-loading>Menyimpan</x-button>
            <x-button type="button" variant="secondary" x-data x-on:click="$dispatch('toast', { message: 'Disimpan' })">Lihat toast</x-button>
            <x-confirm id="hapus" title="Hapus transaksi ini?" action="#" method="DELETE" confirm="Hapus" variant="danger">Transaksi tidak lagi dihitung di omzet.</x-confirm>
        </section>

        <section class="grid gap-5 md:grid-cols-2">
            <x-input name="cari" label="Cari parfum" icon="search" placeholder="Nama parfum" />
            <x-input name="diskon" label="Diskon" prefix="Rp" inputmode="numeric" optional hint="Tidak boleh melebihi subtotal." />
            <x-select name="kategori" label="Kategori" :options="['floral' => 'Floral', 'woody' => 'Woody']" placeholder="Semua kategori" />
            <x-textarea name="catatan" label="Catatan" optional rows="2" />
        </section>

        <section class="space-y-5">
            <fieldset>
                <legend class="mb-2 text-sm font-semibold">Ukuran</legend>
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ([30, 50, 100] as $size)
                        <x-chip name="ukuran" :value="$size" :label="$size.' ml'" :checked="$size === 50" />
                    @endforeach
                    <x-stepper />
                </div>
            </fieldset>
            <fieldset>
                <legend class="mb-2 text-sm font-semibold">Metode bayar</legend>
                <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
                    <x-choice name="bayar" value="cash" label="Cash" icon="banknote" checked />
                    <x-choice name="bayar" value="transfer" label="Transfer" icon="landmark" />
                    <x-choice name="bayar" value="qris" label="QRIS" icon="qr-code" />
                </div>
            </fieldset>
        </section>

        <section class="grid gap-4 md:grid-cols-2">
            <x-card class="flex flex-wrap content-start items-start gap-2">
                <x-badge tone="sage" icon="check">Aktif</x-badge>
                <x-badge tone="rose">Terkunci</x-badge>
                <x-badge tone="amber">Woody</x-badge>
                <x-badge>Floral</x-badge>
                <x-badge tone="muted">Nonaktif</x-badge>
                <x-skeleton class="mt-3 h-5 w-full" />
                <x-skeleton class="h-5 w-2/3" />
            </x-card>
            <x-empty-state title="Belum ada penjualan hari ini">Tekan Jual untuk mulai.</x-empty-state>
        </section>
    </main>
</x-layouts.base>
