@php
    $title = $report->exists ? 'Ubah laporan lapangan' : 'Laporan sales lapangan';
    $state = ['payload' => $initial, 'prices' => $report->prices, 'bottleCredit' => $report->bottle_credit_rate, 'blankVisit' => \App\Support\FieldProducts::emptyVisit(), 'maxVisits' => \App\Support\FieldProducts::MAX_VISITS];
@endphp
<x-layouts.app :$title :nav="false">
    <form method="POST" action="{{ $report->exists ? route('sales.field-reports.update', $report) : route('sales.field-reports.store') }}" x-data="fieldReport(@js($state))" class="pb-0">
        @csrf
        @if ($report->exists) @method('PUT') @endif
        <x-page-header :$title :back="route('sales.field-reports.index')" subtitle="Isi kegiatan hari ini sesuai MASTER SO 2027. Stok dan setoran dihitung otomatis." />
        <div class="mb-6 rounded-xl border border-plum/15 bg-plum-soft p-4 text-xs leading-6 text-plum">
            <p class="font-semibold">Laporan harian sales lapangan</p>
            <p>Isi stok awal, tambahkan toko yang dikunjungi, lalu lengkapi cash dan stok balik. <strong>Bonus hanya R8. Refill hanya SP20/SP30.</strong> Sel gelap tidak perlu diisi.</p>
        </div>
        @if ($errors->any())<div role="alert" class="mb-5 rounded-xl border border-rose/20 bg-rose-soft p-4 text-sm text-rose-deep"><p class="font-semibold">Laporan belum dapat disimpan.</p><ul class="mt-2 list-inside list-disc space-y-1">@foreach (array_unique($errors->all()) as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @if ($report->review_note && $report->status === 'revision')<div class="mb-5 rounded-xl border border-amber/20 bg-amber-soft p-4"><p class="text-xs font-semibold text-amber-deep">Catatan perbaikan dari owner</p><p class="mt-2 whitespace-pre-line text-sm">{{ $report->review_note }}</p></div>@endif
        <div class="grid items-start gap-6 pb-8 xl:grid-cols-[minmax(0,1fr)_320px]">
            <div class="grid min-w-0 gap-5">
                <x-card><div class="mb-5 flex items-center gap-3"><span class="metric-icon"><x-icon name="calendar" size="size-5" /></span><div><h2 class="text-base">Identitas laporan</h2><p class="mt-1 text-xs text-ink-soft">Satu laporan untuk satu sales per hari.</p></div></div><div class="grid gap-4 sm:grid-cols-2"><x-input name="date" label="Tanggal kunjungan" type="date" x-model="payload.date" :max="today()->toDateString()" required /><div class="rounded-lg bg-porcelain p-3"><p class="text-[10px] text-ink-soft">Sales lapangan</p><p class="mt-2 text-sm font-semibold">{{ auth()->user()->name }}</p></div></div></x-card>
                <x-card>
                    <h2 class="text-base">Stok bawaan sales</h2><p class="mt-2 text-xs leading-6 text-ink-soft">Isi stok awal sebelum berangkat. Jenis parfum memakai kode, tanpa nama aroma.</p>
                    <div class="mt-5 grid grid-cols-3 gap-2 sm:gap-4">
                        @foreach ($report->prices as $code => $type)
                            <label class="rounded-xl border border-ink/10 bg-porcelain/40 p-3"><span class="inline-flex rounded-md bg-plum-soft px-2 py-1 text-xs font-bold text-plum">{{ $code }}</span><span class="mt-2 block text-[10px] leading-5 text-ink-soft">{{ $type['name'] }}</span><input type="number" min="0" max="100000" required name="stocks[{{ $code }}][initial]" x-model.number="payload.stocks.{{ $code }}.initial" aria-label="Stok awal {{ $code }}" inputmode="numeric" x-on:focus="$el.select()" class="form-input quantity-input mt-3 min-h-11 w-full rounded-lg border-ink/15 bg-white px-1 text-center text-base font-semibold" /></label>
                        @endforeach
                    </div>
                </x-card>
                <section aria-labelledby="visits-title">
                    <div class="mb-4 flex items-center justify-between gap-3"><div><h2 id="visits-title" class="text-lg">Kunjungan toko / agen</h2><p class="mt-1 text-xs text-ink-soft"><span x-text="payload.visits.length"></span> dari maksimal <span x-text="maxVisits"></span> kunjungan</p></div><x-button type="button" variant="secondary" size="sm" icon="plus" x-on:click="addVisit()" x-bind:disabled="payload.visits.length >= maxVisits">Toko</x-button></div>
                    <div class="grid gap-4">
                        <template x-for="(visit, index) in payload.visits" x-bind:key="index">
                            <article data-visit class="surface overflow-hidden">
                                <div class="flex items-center justify-between gap-3 border-b border-ink/[0.07] bg-porcelain/40 px-4 py-2"><span class="text-xs font-semibold" x-text="`Kunjungan ${index + 1}`"></span><button type="button" x-on:click="removeVisit(index)" x-bind:aria-label="`Hapus kunjungan ${index + 1}`" class="flex size-11 items-center justify-center rounded-lg text-ink-soft hover:bg-rose-soft hover:text-rose"><x-icon name="trash-2" size="size-4" /></button></div>
                                <div class="p-4">
                                    <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_140px]">
                                        <label><span class="mb-2 block text-xs font-semibold">Nama toko / agen</span><input data-store type="text" x-bind:name="`visits[${index}][store_name]`" x-model="visit.store_name" placeholder="Contoh: Toko Maju Jaya" maxlength="160" required class="form-input min-h-12 w-full rounded-lg border-ink/15 text-base" /></label>
                                        <label><span class="mb-2 block text-xs font-semibold">Nomor nota <span class="font-normal text-ink-soft">(opsional)</span></span><input type="text" x-bind:name="`visits[${index}][note_no]`" x-model="visit.note_no" placeholder="Nomor nota" maxlength="80" class="form-input min-h-12 w-full rounded-lg border-ink/15 text-base" /></label>
                                    </div>
                                    <div class="mt-5 grid grid-cols-[minmax(76px,1.3fr)_repeat(3,minmax(0,1fr))] items-center gap-x-2 gap-y-2 text-xs">
                                        <span class="eyebrow">Jenis</span>@foreach ($report->prices as $code => $type)<span class="rounded-md bg-plum-soft px-1 py-2 text-center font-bold text-plum">{{ $code }}</span>@endforeach
                                        @foreach (['store_qty' => ['Stok toko', 'Jumlah titipan yang ada sebelum kunjungan'], 'sold' => ['Laku', 'Jumlah botol yang terjual di toko'], 'drop' => ['Drop toko', 'Titipan baru yang ditinggalkan'], 'bonus' => ['Bonus', 'Botol bonus gratis'], 'refill' => ['Refill', 'Botol kosong dari refill']] as $key => [$label, $hint])
                                            <span title="{{ $hint }}" class="leading-5 {{ $key === 'sold' ? 'font-semibold text-plum' : 'text-ink-soft' }}">{{ $label }}</span>
                                            @foreach ($report->prices as $code => $type)
                                                @if (\App\Support\FieldProducts::supports($code, $key))
                                                    <input type="number" min="0" max="100000" required inputmode="numeric" x-on:focus="$el.select()" x-bind:name="`visits[${index}][lines][{{ $code }}][{{ $key }}]`" x-model.number="visit.lines.{{ $code }}.{{ $key }}" x-bind:aria-label="`{{ $label }} {{ $code }}, kunjungan ${index + 1}`" class="quantity-input min-h-11 w-full rounded-lg border border-ink/15 bg-white px-1 text-center text-base focus:border-plum focus:ring-plum" />
                                                @else
                                                    <x-unused-field :label="$label.' '.$code.' tidak dipakai'" />
                                                @endif
                                            @endforeach
                                        @endforeach
                                        @foreach (['stock_in' => 'Stok (IN)', 'stock_out' => 'Stok (OUT)'] as $key => $label)<span class="text-ink-soft">{{ $label }}</span>@foreach ($report->prices as $code => $type)<output class="py-2 text-center font-semibold tabular-nums" x-text="summary.visits[index]?.lines.{{ $code }}.{{ $key }} ?? 0"></output>@endforeach @endforeach
                                    </div>
                                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-dashed border-ink/15 pt-4"><span class="text-xs text-ink-soft">Value penjualan toko</span><span class="money text-base font-semibold text-plum" x-text="rupiah(summary.visits[index]?.value ?? 0)"></span></div>
                                </div>
                            </article>
                        </template>
                    </div>
                    <p x-show="payload.visits.length === 0" class="surface p-6 text-center text-sm text-ink-soft">Belum ada kunjungan. Tambahkan toko atau isi penjualan cash di bawah.</p>
                    <x-button type="button" variant="ghost" icon="plus" block class="mt-3 border border-dashed border-plum/20" x-on:click="addVisit()" x-bind:disabled="payload.visits.length >= maxVisits">Tambah kunjungan toko</x-button>
                </section>
                <x-card><h2 class="text-base">Cash, stok balik, dan tambahan stok</h2><p class="mt-2 text-xs leading-6 text-ink-soft">Isi jumlah penjualan cash, botol isi yang dikembalikan, dan tambahan stok. Botol kosong otomatis dari refill SP20/SP30; R8 tidak memakai botol kosong.</p>
                    <div class="mt-5 grid grid-cols-[minmax(76px,1.3fr)_repeat(3,minmax(0,1fr))] items-center gap-x-2 gap-y-3 text-xs">
                        <span class="eyebrow">Keterangan</span>@foreach ($report->prices as $code => $type)<span class="rounded-md bg-plum-soft px-1 py-2 text-center font-bold text-plum">{{ $code }}</span>@endforeach
                        @foreach (['cash_qty' => 'Laku cash', 'full_return' => 'Botol isi balik', 'extra' => 'Tambah stok'] as $key => $label)
                            <span class="leading-5 text-ink-soft">{{ $label }}</span>@foreach ($report->prices as $code => $type)<input type="number" min="0" max="100000" required inputmode="numeric" name="stocks[{{ $code }}][{{ $key }}]" x-model.number="payload.stocks.{{ $code }}.{{ $key }}" aria-label="{{ $label }} {{ $code }}" x-on:focus="$el.select()" class="quantity-input min-h-11 w-full rounded-lg border border-ink/15 px-1 text-center text-base" />@endforeach
                        @endforeach
                        <span class="leading-5 text-ink-soft">Botol kosong</span>
                        @foreach ($report->prices as $code => $type)
                            @if ($code === 'R8')
                                <x-unused-field label="Botol kosong R8 tidak dipakai" />
                            @else
                                <output aria-label="Botol kosong {{ $code }}, otomatis dari refill" class="block rounded-lg bg-plum-soft py-3 text-center font-semibold text-plum" x-text="summary.types.{{ $code }}.empty_return"></output>
                            @endif
                        @endforeach
                    </div>
                </x-card>
                <x-card><x-textarea name="memo" label="Catatan lapangan" x-model="payload.memo" placeholder="Kondisi toko, kendala, atau informasi untuk owner..." optional maxlength="2000" /></x-card>
            </div>
            <aside class="grid min-w-0 gap-5 xl:sticky xl:top-5" aria-label="Ringkasan laporan">
                <x-card><p class="eyebrow">MASTER SO 2027 · CASINDO</p><h2 class="mt-2 text-lg">Ringkasan hari ini</h2><p class="mt-2 text-xs text-ink-soft">Dihitung otomatis dari seluruh kunjungan.</p>
                    <div class="mt-5 space-y-4">
                        @foreach ($report->prices as $code => $type)<div class="flex items-start justify-between gap-3"><span><span class="text-xs font-semibold">{{ $code }}</span><span class="mt-1 block text-[10px] text-ink-soft"><span x-text="summary.types.{{ $code }}.sold"></span> pcs × @rupiah($type['price'])</span></span><span class="money text-xs font-semibold" x-text="rupiah(summary.types.{{ $code }}.omzet)"></span></div>@endforeach
                    </div>
                    <dl class="mt-5 space-y-4 border-t border-dashed border-ink/15 pt-5 text-xs"><div class="flex justify-between gap-2"><dt>Total omzet toko</dt><dd class="money font-semibold" x-text="rupiah(summary.omzet)"></dd></div><div class="flex justify-between gap-2"><dt class="text-ink-soft">Cash langsung</dt><dd class="money" x-text="rupiah(summary.cash)"></dd></div><div class="flex justify-between gap-2"><dt class="text-ink-soft">Tukar botol</dt><dd class="money text-rose" x-text="`− ${rupiah(summary.bottle_credit)}`"></dd></div></dl>
                    <div class="mt-5 flex items-center justify-between border-t border-ink/10 pt-4 text-xs"><span class="text-ink-soft">Bonus R8 hari ini</span><span class="font-semibold"><span x-text="summary.types.R8.bonus"></span> pcs</span></div>
                    <div class="mt-5 rounded-xl bg-plum-soft p-4"><p class="text-xs text-plum">Setor admin</p><p class="money mt-2 text-2xl font-semibold text-plum" x-text="rupiah(summary.settlement)"></p></div>
                    <p class="mt-4 text-[10px] leading-5 text-ink-soft">Setor = omzet toko + cash − tukar botol. Nilai tukar botol @rupiah($report->bottle_credit_rate) / pcs.</p>
                </x-card>
                <x-card><h2 class="text-sm">Sisa stok sales</h2><div class="mt-4 grid grid-cols-3 gap-2">@foreach ($report->prices as $code => $type)<div class="rounded-lg bg-porcelain px-1 py-3 text-center"><p class="text-[10px] text-ink-soft">{{ $code }}</p><p class="mt-2 text-lg font-semibold" x-bind:class="summary.types.{{ $code }}.remaining < 0 ? 'text-rose' : 'text-ink'" x-text="summary.types.{{ $code }}.remaining"></p></div>@endforeach</div><p x-show="invalidStock" x-cloak class="mt-3 text-xs leading-5 text-rose-deep">Ada sisa stok negatif. Periksa stok awal dan jumlah botol keluar sebelum mengirim laporan.</p><p class="mt-3 text-[10px] leading-5 text-ink-soft">Omzet masuk ke rekap setelah disetujui owner. Laporan yang diajukan terkunci selama pemeriksaan.</p></x-card>
            </aside>
        </div>
        <div class="sticky bottom-0 z-20 -mx-4 flex flex-wrap items-center justify-between gap-3 border-t border-ink/10 bg-white/95 px-4 pb-[calc(1rem+env(safe-area-inset-bottom))] pt-4 backdrop-blur md:-mx-8 md:px-8 lg:-mx-10 lg:px-10"><span class="hidden text-xs text-ink-soft sm:block">Simpan draf atau kirim untuk diperiksa owner.</span><div class="flex w-full gap-2 sm:w-auto"><x-button name="intent" value="save" formnovalidate variant="secondary" class="flex-1 sm:flex-none" icon="file-text">Simpan draf</x-button><x-button name="intent" value="submit" class="flex-1 sm:flex-none" icon="check">Kirim ke owner</x-button></div></div>
    </form>
</x-layouts.app>
