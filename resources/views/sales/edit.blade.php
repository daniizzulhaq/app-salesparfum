<x-layouts.app title="Ubah transaksi" :nav="false">
    <x-sale-form title="Ubah transaksi" :action="route('sales.history.update', $sale)" :back="route('sales.history.show', $sale)" :$catalog :$cart :$sale submit="Simpan perubahan" />
</x-layouts.app>
