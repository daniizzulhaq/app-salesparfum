<x-layouts.app title="Ubah transaksi" :nav="false">
    <div class="mx-auto max-w-2xl">
        <x-sale-form :title="'Ubah '.$sale->invoice_no" :action="route('admin.sales.update', $sale)" :back="route('admin.sales.show', $sale)" :$catalog :$cart :$sale submit="Simpan perubahan" />
    </div>
</x-layouts.app>
