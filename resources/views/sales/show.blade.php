<x-layouts.app :title="$sale->invoice_no">
    <x-page-header :title="$sale->invoice_no" :back="route('sales.history')" />

    <x-sale-detail :$sale>
        @can('update', $sale)
            <div class="mt-6 grid grid-cols-2 gap-3">
                <x-button variant="secondary" icon="pencil" :href="route('sales.history.edit', $sale)">Ubah</x-button>
                <x-button type="button" variant="secondary" icon="trash-2" class="!text-rose-deep" onclick="document.getElementById('hapus').showModal()">Hapus</x-button>
            </div>
            <x-confirm id="hapus" title="Hapus transaksi ini?" :action="route('sales.history.destroy', $sale)" method="DELETE" confirm="Hapus" variant="danger">{{ $sale->invoice_no }} tidak lagi dihitung di omzet kamu.</x-confirm>
        @else
            <p class="mt-6 text-sm text-ink-soft">Transaksi ini terkunci. Kalau ada yang salah, minta owner mengubahnya.</p>
        @endcan
    </x-sale-detail>
</x-layouts.app>
