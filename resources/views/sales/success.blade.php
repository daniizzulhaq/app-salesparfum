<x-layouts.app title="Penjualan tersimpan" :nav="false">
    <div class="mx-auto max-w-lg pb-10 pt-3 md:pt-8">
        <div class="surface overflow-hidden">
            <div class="bg-plum-soft/50 px-6 py-8 text-center">
                <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-plum text-white"><x-icon name="check" size="size-7" /></span>
                <h1 class="mt-5 text-2xl">Penjualan tersimpan</h1>
                <p class="mt-2 text-xs text-ink-soft">Transaksi berhasil dicatat. Terima kasih!</p>
            </div>
            <div class="p-6 md:p-8">
                <p class="text-center text-xs text-ink-soft">Total penjualan</p><p class="money mt-2 text-center text-3xl font-semibold text-plum">@rupiah($sale->total)</p>
                <dl class="mt-7 space-y-4 border-t border-dashed border-ink/15 pt-6">
                    <div class="flex flex-wrap justify-between gap-2"><dt class="text-xs text-ink-soft">Nomor invoice</dt><dd class="text-xs font-semibold tabular-nums">{{ $sale->invoice_no }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-xs text-ink-soft">Pembayaran</dt><dd class="flex items-center gap-1.5 text-xs font-medium"><x-icon :name="$sale->payment_method->icon()" size="size-4" />{{ $sale->payment_method->label() }}</dd></div>
                    <div class="border-t border-ink/[0.06] pt-4"><dt class="text-xs text-ink-soft">Parfum</dt><dd class="mt-2 text-sm font-medium leading-6">{{ $sale->itemsSummary() }}</dd></div>
                </dl>
                <div class="mt-8 grid gap-3"><x-button :href="route('sales.create')" icon="plus">Jual lagi</x-button><x-button :href="route('sales.history.show', $sale)" variant="secondary" icon="receipt-text">Lihat detail transaksi</x-button><a href="{{ route('sales.home') }}" class="flex min-h-tap items-center justify-center text-xs text-ink-soft hover:text-plum">Kembali ke beranda</a></div>
            </div>
        </div>
    </div>
</x-layouts.app>
