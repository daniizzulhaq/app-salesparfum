<x-layouts.app title="Riwayat">
    <x-page-header title="Riwayat penjualan" subtitle="Temukan dan kelola setiap penjualan yang Anda catat."><x-button :href="route('sales.create')" icon="plus" class="hidden sm:inline-flex">Input penjualan</x-button></x-page-header>

    <x-filter-panel :$filters :action="route('sales.history')">
        <x-input name="from" label="Dari tanggal" type="date" :value="$filters['from'] ?? null" />
        <x-input name="to" label="Sampai tanggal" type="date" :value="$filters['to'] ?? null" />
        <x-select name="payment_method" label="Metode bayar" :options="\App\Enums\PaymentMethod::options()" :value="$filters['payment_method'] ?? null" placeholder="Semua metode" />
    </x-filter-panel>

    @if ($sales->isEmpty())
        @if ($filters)
            <x-empty-state title="Tidak ada transaksi yang cocok" icon="search">Ubah atau hapus filter untuk melihat transaksi lain.</x-empty-state>
        @else
            <x-empty-state title="Belum ada transaksi">Tekan Jual untuk mencatat penjualan pertama.</x-empty-state>
        @endif
    @else
        <p class="mb-4 text-xs text-ink-soft">{{ number_format($sales->total(), 0, ',', '.') }} transaksi ditemukan</p>
        <x-sales-table :$sales />
        {{ $sales->links() }}
    @endif
</x-layouts.app>
