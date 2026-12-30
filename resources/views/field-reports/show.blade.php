@php($admin = auth()->user()->isSuperAdmin())
@php($summary = $report->summary)
<x-layouts.app title="MASTER SO">
    <x-page-header :title="'MASTER SO · '.$report->report_date->translatedFormat('d M Y')" :subtitle="$report->user->name.' · Laporan titip jual sales lapangan'" :back="route($admin ? 'admin.field-reports.index' : 'sales.field-reports.index')">
        <x-badge :tone="$report->statusTone()">{{ $report->statusLabel() }}</x-badge>
    </x-page-header>
    @if ($report->format_version < 2027)
        <p class="mb-5 rounded-xl border border-ink/10 bg-white p-4 text-xs leading-6 text-ink-soft">Laporan ini memakai format sebelumnya. Angka dan file Excel lama tetap disimpan. Laporan baru dan perbaikan mengikuti MASTER SO 2027.</p>
    @endif
    @if ($errors->any())<div role="alert" class="mb-5 rounded-xl bg-rose-soft p-4 text-sm text-rose-deep">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <div class="mb-6 flex flex-wrap gap-3">
        <x-button :href="route($admin ? 'admin.field-reports.excel' : 'sales.field-reports.excel', $report)" icon="download">Unduh Excel MASTER SO</x-button>
        <x-button variant="secondary" :href="route($admin ? 'admin.field-reports.pdf' : 'sales.field-reports.pdf', $report)" icon="file-text">PDF</x-button>
        @can('update', $report)<x-button variant="secondary" :href="route('sales.field-reports.edit', $report)" icon="pencil">Lanjutkan isi / perbaiki</x-button>@endcan
    </div>
    @if ($report->review_note)<div class="mb-6 rounded-xl border border-amber/20 bg-amber-soft p-4"><p class="text-xs font-semibold text-amber-deep">Catatan owner{{ $report->reviewer ? ' · '.$report->reviewer->name : '' }}</p><p class="mt-2 whitespace-pre-line text-sm">{{ $report->review_note }}</p></div>@endif
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Total laporan">
        @foreach (['omzet' => 'Omzet toko / agen', 'cash' => 'Penjualan cash', 'bottle_credit' => 'Potongan tukar botol', 'settlement' => 'Setor admin'] as $key => $label)
            <div class="rounded-2xl border p-5 {{ $key === 'settlement' ? 'on-plum border-plum-deep bg-plum-deep text-white' : 'border-ink/[0.08] bg-white' }}"><p class="text-xs {{ $key === 'settlement' ? 'text-white/65' : 'text-ink-soft' }}">{{ $label }}</p><p class="money mt-4 text-2xl font-semibold">@rupiah($summary[$key])</p></div>
        @endforeach
    </section>
    <section class="surface mt-6 min-w-0 overflow-hidden" aria-labelledby="stock-movements-title">
        <div class="p-5"><h2 id="stock-movements-title" class="text-base">Perjalanan stok sales</h2><p class="mt-2 text-xs leading-6 text-ink-soft">Sisa bawaan setelah setiap kunjungan. Minus berarti barang keluar ke toko, plus berarti barang kembali ke sales. Titipan ke toko baru belum menjadi omzet.</p></div>
        <x-field-stock-movements :$summary :prices="$report->prices" />
    </section>
    <div class="mt-6 grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
        <div class="grid min-w-0 gap-6">
            <x-card><h2 class="text-base">Rincian omzet</h2><div class="-mx-4 mt-5 overflow-x-auto md:-mx-6"><table class="data-table"><thead><tr><th>Jenis</th><th class="text-right">Pcs laku</th><th class="text-right">Harga</th><th class="text-right">Omzet</th></tr></thead><tbody>@foreach ($report->prices as $code => $type)<tr><td><strong class="text-xs">{{ $code }}</strong><span class="mt-1 block whitespace-nowrap text-[10px] text-ink-soft">{{ $type['name'] }}</span></td><td class="text-right tabular-nums">{{ $summary['types'][$code]['sold'] }}</td><td class="money text-right text-xs">@rupiah($type['price'])</td><td class="money text-right text-xs font-semibold">@rupiah($summary['types'][$code]['omzet'])</td></tr>@endforeach</tbody></table></div><p class="mt-4 text-[10px] leading-5 text-ink-soft">Harga cash: R8 @rupiah($report->prices['R8']['cash_price']), SP20 @rupiah($report->prices['SP20']['cash_price']), SP30 @rupiah($report->prices['SP30']['cash_price']). Tukar botol @rupiah($report->bottle_credit_rate) per pcs.</p></x-card>
            <section class="surface min-w-0 overflow-hidden"><div class="p-5"><h2 class="text-base">Kuantitas dan stok balik</h2><p class="mt-1 text-xs text-ink-soft">Perhitungan mengikuti tabel stok dalam Excel.</p></div><div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Keterangan</th>@foreach ($report->prices as $code => $type)<th class="text-right">{{ $code }}</th>@endforeach</tr></thead><tbody>
                @foreach (['initial' => 'Stok awal', 'stock_in' => 'Stok (IN)', 'total_stock' => 'Total stok', 'stock_out' => 'Stok (OUT) bersih', 'drop' => 'Drop toko', 'bonus' => 'Bonus botol', 'cash_qty' => 'Laku cash', 'end_stock' => 'Stok akhir', 'full_return' => 'Botol isi balik', 'empty_return' => 'Botol kosong', 'remaining' => 'Sisa stok', 'extra' => 'Tambah stok', 'order_stock' => 'Stok order'] as $key => $label)
                    <tr><td class="text-xs {{ in_array($key, ['end_stock', 'remaining', 'order_stock']) ? 'font-semibold text-plum' : 'text-ink-soft' }}">{{ $label }}</td>@foreach ($report->prices as $code => $type)<td class="text-right text-xs tabular-nums"><x-field-report-value :$code :field="$key" :value="$summary['types'][$code][$key]" :legacy="$report->format_version < 2027" /></td>@endforeach</tr>
                @endforeach
            </tbody></table></div></section>
        </div>
        <div class="grid min-w-0 gap-5">
            <x-card><h2 class="text-sm">Status pemeriksaan</h2>@if ($report->format_version >= 2027)<div class="mt-4 grid grid-cols-2 gap-3 rounded-lg bg-plum-soft p-3"><div><p class="text-[10px] text-ink-soft">Bonus R8 hari ini</p><p class="mt-1 text-sm font-semibold text-plum">{{ $summary['types']['R8']['bonus'] }} pcs</p></div><div><p class="text-[10px] text-ink-soft">Akumulasi {{ $report->report_date->year }}</p><p class="mt-1 text-sm font-semibold text-plum">{{ $report->bonusYearToDate() }} pcs</p></div></div>@endif<dl class="mt-4 space-y-4 text-xs"><div><dt class="text-ink-soft">Diajukan</dt><dd class="mt-1 font-medium">{{ $report->submitted_at?->translatedFormat('d M Y, H:i') ?? 'Masih draf' }}</dd></div><div><dt class="text-ink-soft">Diperiksa oleh</dt><dd class="mt-1 font-medium">{{ $report->reviewer?->name ?? 'Belum diperiksa owner' }}</dd></div>@if ($report->reviewed_at)<div><dt class="text-ink-soft">Waktu pemeriksaan</dt><dd class="mt-1">{{ $report->reviewed_at->translatedFormat('d M Y, H:i') }}</dd></div>@endif</dl><p class="mt-5 rounded-lg bg-porcelain p-3 text-[10px] leading-5 text-ink-soft">Penjualan masuk ke dashboard setelah disetujui owner. Potongan tukar botol hanya mengurangi setoran, bukan omzet penjualan.</p></x-card>
            @can('review', $report)
                <x-card class="!border-plum/25"><h2 class="text-base">Periksa laporan sales</h2><p class="mt-2 text-xs leading-6 text-ink-soft">Cocokkan kunjungan, stok, dan setoran. Unduh Excel untuk memeriksa format lengkapnya.</p><form method="POST" action="{{ route('admin.field-reports.review', $report) }}" class="mt-5 grid gap-4">@csrf<x-textarea name="review_note" label="Catatan owner" hint="Wajib diisi jika meminta perbaikan." rows="3" maxlength="2000" /><x-button name="decision" value="approve" icon="check" block>Setujui laporan</x-button><x-button name="decision" value="revision" variant="secondary" icon="pencil" block>Minta perbaikan</x-button></form></x-card>
            @endcan
            @if ($report->payload['memo'])<x-card><h2 class="text-sm">Catatan sales</h2><p class="mt-3 whitespace-pre-line break-words text-xs leading-6 text-ink-soft">{{ $report->payload['memo'] }}</p></x-card>@endif
        </div>
    </div>
    <section class="mt-7" aria-labelledby="store-details"><div class="mb-4 flex items-center justify-between"><h2 id="store-details" class="text-lg">Rincian kunjungan toko</h2><span class="text-xs text-ink-soft">{{ $summary['stores'] }} toko / agen</span></div>
        <div class="grid items-start gap-5 lg:grid-cols-2">
            @foreach ($summary['visits'] as $index => $visit)
                <article class="surface min-w-0 overflow-hidden"><div class="flex items-start gap-3 border-b border-ink/[0.06] p-5"><span class="metric-icon !size-8 !rounded-lg text-xs font-bold">{{ $index + 1 }}</span><div class="min-w-0"><h3 class="break-words text-sm">{{ $visit['store_name'] }}</h3><p class="mt-1 break-words text-[10px] text-ink-soft">Nota: {{ $visit['note_no'] ?: '—' }}</p></div></div><div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Jenis</th>@foreach ($report->prices as $code => $type)<th class="text-right">{{ $code }}</th>@endforeach</tr></thead><tbody>@foreach (['store_qty' => 'Stok toko', 'sold' => 'Laku', 'stock_in' => 'Stok (IN)', 'drop' => 'Drop toko', 'bonus' => 'Bonus', 'refill' => 'Refill', 'stock_out' => 'Stok (OUT)'] as $key => $label)<tr><td class="text-xs text-ink-soft">{{ $label }}</td>@foreach ($report->prices as $code => $type)<td class="text-right text-xs tabular-nums"><x-field-report-value :$code :field="$key" :value="$visit['lines'][$code][$key]" :legacy="$report->format_version < 2027" /></td>@endforeach</tr>@endforeach</tbody></table></div><div class="flex items-center justify-between gap-3 bg-porcelain/50 px-5 py-4"><span class="text-xs text-ink-soft">Value</span><span class="money font-semibold text-plum">@rupiah($visit['value'])</span></div></article>
            @endforeach
        </div>
        @if (! $summary['stores'])<p class="surface p-6 text-sm text-ink-soft">Tidak ada kunjungan toko. Laporan ini berisi penjualan cash.</p>@endif
    </section>
</x-layouts.app>
