@props(['sales', 'admin' => false])
<div class="surface overflow-hidden">
    <div class="hidden overflow-x-auto lg:block">
        <table class="data-table">
            <thead><tr><th>Transaksi</th><th>Produk</th><th>{{ $admin ? 'Karyawan' : 'Pelanggan' }}</th><th>Pembayaran</th><th class="text-right">Total penjualan</th><th><span class="sr-only">Detail</span></th></tr></thead>
            <tbody>
                @foreach ($sales as $sale)
                    <tr>
                        <td><a href="{{ route($admin ? 'admin.sales.show' : 'sales.history.show', $sale) }}" class="whitespace-nowrap text-xs font-semibold text-plum hover:underline">{{ $sale->invoice_no }}</a><span class="mt-1.5 block whitespace-nowrap text-[10px] text-ink-soft">{{ $sale->sold_at->translatedFormat('d M Y, H:i') }}</span></td>
                        <td><span class="line-clamp-2 min-w-32 text-xs font-medium">{{ $sale->itemsSummary() }}</span></td>
                        <td class="text-xs text-ink-soft">{{ $admin ? $sale->user->name : ($sale->buyer_name ?: '—') }}</td>
                        <td><span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-md bg-porcelain px-2 py-1.5 text-[10px] font-medium text-ink-soft"><x-icon :name="$sale->payment_method->icon()" size="size-3.5" />{{ $sale->payment_method->label() }}</span></td>
                        <td class="money whitespace-nowrap text-right text-xs font-semibold">@rupiah($sale->total)</td>
                        <td class="!pl-0"><a href="{{ route($admin ? 'admin.sales.show' : 'sales.history.show', $sale) }}" aria-label="Lihat transaksi {{ $sale->invoice_no }}" class="flex size-11 items-center justify-center rounded-lg text-ink-soft hover:bg-plum-soft hover:text-plum"><x-icon name="chevron-right" size="size-4" /></a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <ul class="divide-y divide-ink/[0.06] lg:hidden">@foreach ($sales as $sale)<li><x-sale-row :$sale :href="route($admin ? 'admin.sales.show' : 'sales.history.show', $sale)" :show-employee="$admin" /></li>@endforeach</ul>
</div>
