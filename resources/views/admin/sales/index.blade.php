<x-layouts.app title="Transaksi">
    <x-page-header title="Data penjualan" subtitle="Seluruh transaksi tim, tersusun rapi di satu tempat."><x-button variant="secondary" icon="download" :href="route('admin.reports.index')" class="hidden sm:inline-flex">Laporan</x-button></x-page-header>

    <x-filter-panel :$filters :action="route('admin.sales.index')">
        <x-input name="from" label="Dari tanggal" type="date" :value="$filters['from'] ?? null" />
        <x-input name="to" label="Sampai tanggal" type="date" :value="$filters['to'] ?? null" />
        <x-select name="user_id" label="Karyawan" :options="$employees" :value="$filters['user_id'] ?? null" placeholder="Semua karyawan" />
        <x-select name="product_id" label="Parfum" :options="$products" :value="$filters['product_id'] ?? null" placeholder="Semua parfum" />
        <x-select name="payment_method" label="Metode bayar" :options="\App\Enums\PaymentMethod::options()" :value="$filters['payment_method'] ?? null" placeholder="Semua metode" />
    </x-filter-panel>

    @if ($sales->isEmpty())
        @if ($filters)
            <x-empty-state title="Tidak ada transaksi yang cocok" icon="search">Ubah atau hapus filter untuk melihat transaksi lain.</x-empty-state>
        @else
            <x-empty-state title="Belum ada transaksi">Transaksi muncul di sini setelah karyawan mencatat penjualan.</x-empty-state>
        @endif
    @else
        <div class="mb-4 flex items-center justify-between gap-3 text-xs"><span class="text-ink-soft">{{ number_format($sales->total(), 0, ',', '.') }} transaksi ditemukan</span><span class="text-ink-soft">Total <span class="money ml-2 font-semibold text-ink">@rupiah($total)</span></span></div>
        <x-sales-table :$sales admin />
        {{ $sales->links() }}
    @endif
</x-layouts.app>
