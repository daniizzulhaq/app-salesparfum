<x-layouts.app :title="$sale->invoice_no">
    <x-page-header :title="$sale->invoice_no" :back="route('admin.sales.index')" />

    <x-sale-detail :$sale>
        <div class="mt-6 flex flex-wrap gap-3">
            <x-button variant="secondary" icon="pencil" class="flex-1 md:flex-none" :href="route('admin.sales.edit', $sale)">Ubah</x-button>
            <x-button type="button" variant="secondary" icon="trash-2" class="flex-1 !text-rose-deep md:flex-none" onclick="document.getElementById('hapus').showModal()">Hapus</x-button>
        </div>
        <x-confirm id="hapus" title="Hapus transaksi ini?" :action="route('admin.sales.destroy', $sale)" method="DELETE" confirm="Hapus" variant="danger">{{ $sale->invoice_no }} milik {{ $sale->user->name }} tidak lagi dihitung di omzet.</x-confirm>
    </x-sale-detail>
</x-layouts.app>
