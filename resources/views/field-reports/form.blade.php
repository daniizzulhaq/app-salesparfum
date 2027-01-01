@php
    $title = $report->exists ? 'Ubah laporan lapangan' : 'Laporan sales lapangan';
    $state = ['payload' => $initial, 'prices' => $report->prices, 'bottleCredit' => $report->bottle_credit_rate, 'blankVisit' => \App\Support\FieldProducts::emptyVisit(), 'maxVisits' => \App\Support\FieldProducts::MAX_VISITS, 'priceLimits' => \App\Support\FieldProducts::PRICE_LIMITS, 'storeLookupUrl' => route('sales.stores.lookup')];
@endphp
<x-layouts.app :$title :nav="false">
    <form method="POST" action="{{ $report->exists ? route('sales.field-reports.update', $report) : route('sales.field-reports.store') }}" x-data="fieldReport(@js($state))" class="pb-0">
        @csrf
        @if ($report->exists) @method('PUT') @endif
        <x-page-header :$title :back="route('sales.field-reports.index')" subtitle="Isi kegiatan hari ini sesuai MASTER SO 2027. Stok dan setoran dihitung otomatis." />
        <div class="mb-6 rounded-xl border border-plum/15 bg-plum-soft p-4 text-xs leading-6 text-plum">
            <p class="font-semibold">Laporan harian sales lapangan</p>
            <p>Isi stok awal, lalu pilih kunjungan toko lama untuk menagih dan mengisi ulang, atau toko baru untuk menitipkan barang. <strong>Bonus hanya R8. Refill hanya SP20/SP30.</strong> Sel gelap tidak perlu diisi.</p>
        </div>
        @if ($errors->any())<div role="alert" class="mb-5 rounded-xl border border-rose/20 bg-rose-soft p-4 text-sm text-rose-deep"><p class="font-semibold">Laporan belum dapat disimpan.</p><ul class="mt-2 list-inside list-disc space-y-1">@foreach (array_unique($errors->all()) as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @if ($report->review_note && $report->status === 'revision')<div class="mb-5 rounded-xl border border-amber/20 bg-amber-soft p-4"><p class="text-xs font-semibold text-amber-deep">Catatan perbaikan dari Admin</p><p class="mt-2 whitespace-pre-line text-sm">{{ $report->review_note }}</p></div>@endif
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
                    <div class="mb-4"><h2 id="visits-title" class="text-lg">Kunjungan</h2><p class="mt-1 text-xs text-ink-soft"><span x-text="payload.visits.length"></span> dari maksimal <span x-text="maxVisits"></span> kunjungan. Isi sesuai urutan perjalanan sales.</p></div>
                    <div class="mb-4 flex flex-wrap gap-2"><x-button type="button" variant="secondary" size="sm" icon="plus" x-on:click="addVisit('existing')" x-bind:disabled="payload.visits.length >= maxVisits">Toko lama</x-button><x-button type="button" variant="secondary" size="sm" icon="plus" x-on:click="addVisit('new')" x-bind:disabled="payload.visits.length >= maxVisits">Toko baru</x-button></div>
                    <div class="grid gap-4">
                        <template x-for="(visit, index) in payload.visits" x-bind:key="index">
                            <article data-visit class="surface overflow-hidden">
                                <div class="flex items-center justify-between gap-3 border-b border-ink/[0.07] bg-porcelain/40 px-4 py-2"><span class="text-xs font-semibold" x-text="`Kunjungan ${index + 1}`"></span><button type="button" x-on:click="removeVisit(index)" x-bind:aria-label="`Hapus kunjungan ${index + 1}`" class="flex size-11 items-center justify-center rounded-lg text-ink-soft hover:bg-rose-soft hover:text-rose"><x-icon name="trash-2" size="size-4" /></button></div>
                                <div class="p-4">
                                    <label class="mb-4 block"><span class="mb-2 block text-xs font-semibold">Jenis kunjungan</span><select x-bind:name="`visits[${index}][visit_type]`" x-model="visit.visit_type" x-on:change="setVisitType(visit)" x-bind:aria-label="`Jenis kunjungan ${index + 1}`" class="form-select min-h-12 w-full rounded-lg border-ink/15 text-sm"><option value="existing">Toko lama — tagih / isi ulang titipan</option><option value="new">Toko baru — titip barang pertama kali</option></select></label>
                                    <div x-on:click.outside="visit.open_results = false">
                                        <input type="hidden" x-bind:name="`visits[${index}][store_id]`" x-bind:value="visit.store_id || ''" />
                                        <input type="hidden" x-bind:name="`visits[${index}][note_no]`" x-bind:value="visit.note_no" />
                                        <input type="hidden" x-bind:name="`visits[${index}][store_name]`" x-bind:value="visit.store_name" />
                                        <label><span class="mb-2 block text-xs font-semibold">Kode / nama toko</span><input data-store type="text" role="combobox" aria-autocomplete="list" x-bind:aria-label="`Kode / nama toko, kunjungan ${index + 1}`" x-bind:aria-expanded="!!visit.open_results && !!visit.store_results?.length" x-bind:aria-controls="`store-options-${index}`" x-bind:aria-activedescendant="visit.active_result >= 0 ? `store-option-${index}-${visit.active_result}` : null" x-model="visit.store_query" x-on:input="editStoreQuery(visit, $event.target.value)" x-on:focus="visit.open_results = true" x-on:keydown.arrow-down.prevent="moveStoreSuggestion(visit, 1)" x-on:keydown.arrow-up.prevent="moveStoreSuggestion(visit, -1)" x-on:keydown.enter.prevent="chooseStoreSuggestion(visit)" x-on:keydown.escape.prevent="visit.open_results = false" placeholder="Ketik kode atau nama toko" maxlength="160" required autocomplete="off" class="form-input min-h-12 w-full rounded-lg border-ink/15 text-base uppercase" /></label>
                                        <div role="listbox" x-bind:id="`store-options-${index}`" x-show="visit.open_results && visit.store_results?.length" x-cloak class="mt-2 max-h-72 overflow-y-auto rounded-lg border border-ink/15 bg-white">
                                            <template x-for="(store, resultIndex) in visit.store_results || []" x-bind:key="store.id">
                                                <button type="button" role="option" x-bind:id="`store-option-${index}-${resultIndex}`" x-bind:aria-selected="visit.active_result === resultIndex" x-on:click="selectStore(visit, store)" x-bind:class="visit.active_result === resultIndex ? 'bg-plum-soft' : ''" class="block min-h-12 w-full border-b border-ink/5 px-3 py-3 text-left last:border-0 hover:bg-plum-soft"><span class="block text-sm font-semibold" x-text="storeLabel(store)"></span><span class="mt-1 block text-xs text-ink-soft" x-text="[store.district, store.city].filter(Boolean).join(', ')"></span></button>
                                            </template>
                                        </div>
                                    </div>
                                    <p class="mt-2 text-[10px] leading-5 text-ink-soft">Ketik kode atau nama, lalu pilih toko. Kode dan nama tampil dalam satu kolom; stok R8, SP20, dan SP30 terisi otomatis jika sudah tersedia.</p>
                                    <p x-show="visit.lookup_status === 'loading'" x-cloak role="status" class="mt-2 text-xs text-plum">Mencari toko dan stok...</p>
                                    <div x-show="visit.open_results && visit.lookup_status === 'missing' && visit.visit_type !== 'new'" x-cloak class="mt-2 rounded-lg bg-amber-soft p-3 text-xs leading-6 text-amber-deep">Toko belum ditemukan. <button type="button" class="font-semibold underline" x-on:click="useUnknownStore(visit)">Gunakan nama ini untuk toko belum terdaftar</button></div>
                                    <p x-show="visit.lookup_status === 'error'" x-cloak class="mt-2 text-xs text-rose-deep">Pencarian belum berhasil. <button type="button" class="font-semibold underline" x-on:click="lookupStore(visit)">Coba lagi</button></p>
                                    <p x-show="visit.stock_known" x-cloak class="mt-2 text-xs text-plum">Stok toko terisi dari data awal atau laporan terakhir yang disetujui Admin.</p>
                                    <p x-show="visit.store_location?.address" class="mt-2 text-xs leading-6 text-ink-soft" x-text="[visit.store_location?.address, visit.store_location?.village, visit.store_location?.district, visit.store_location?.city].filter(Boolean).join(', ')"></p>
                                    <p class="mt-4 rounded-lg bg-plum-soft p-3 text-xs leading-6 text-plum" x-text="visit.visit_type === 'new' ? 'Toko baru: stok toko dan laku bernilai 0. Isi Drop toko sesuai barang yang dititipkan. Titipan mengurangi stok bawaan, belum menjadi omzet.' : 'Stok toko adalah jumlah pada nota sebelumnya. Drop toko adalah jumlah titipan setelah kunjungan. Contoh: titipan 9, laku 4, drop 9 berarti sales menambah 4 botol.'"></p>
                                    <div class="mt-5 grid grid-cols-[minmax(76px,1.3fr)_repeat(3,minmax(0,1fr))] items-center gap-x-2 gap-y-2 text-xs">
                                        <span class="eyebrow">Jenis</span>@foreach ($report->prices as $code => $type)<span class="rounded-md bg-plum-soft px-1 py-2 text-center font-bold text-plum">{{ $code }}</span>@endforeach
                                        <span class="leading-5 text-ink-soft">Harga</span>
                                        @foreach ($report->prices as $code => $type)
                                            <label class="min-w-0"><input type="number" min="{{ \App\Support\FieldProducts::PRICE_LIMITS[$code]['min'] }}" max="{{ \App\Support\FieldProducts::PRICE_LIMITS[$code]['max'] }}" step="1" required inputmode="numeric" x-bind:name="`visits[${index}][lines][{{ $code }}][unit_price]`" x-model.number="visit.lines.{{ $code }}.unit_price" x-bind:aria-label="`Harga {{ $code }}, kunjungan ${index + 1}`" x-on:focus="$el.select()" class="quantity-input min-h-11 w-full min-w-0 rounded-lg border border-ink/15 px-1 text-center text-sm font-semibold text-plum" /><span class="mt-1 block text-center text-[9px] leading-4 text-ink-soft">{{ number_format(\App\Support\FieldProducts::PRICE_LIMITS[$code]['min'], 0, ',', '.') }}–{{ number_format(\App\Support\FieldProducts::PRICE_LIMITS[$code]['max'], 0, ',', '.') }}</span></label>
                                        @endforeach
                                        @foreach (['store_qty' => ['Stok toko', 'Jumlah titipan pada nota sebelumnya, sebelum dikurangi laku'], 'sold' => ['Laku', 'Jumlah botol yang terjual di toko'], 'drop' => ['Drop toko', 'Total titipan setelah kunjungan, termasuk retur; di luar bonus'], 'bonus' => ['Bonus', 'Botol bonus gratis'], 'refill' => ['Refill', 'Botol kosong dari refill']] as $key => [$label, $hint])
                                            <span title="{{ $hint }}" class="leading-5 {{ $key === 'sold' ? 'font-semibold text-plum' : 'text-ink-soft' }}">{{ $label }}</span>
                                            @foreach ($report->prices as $code => $type)
                                                @if (\App\Support\FieldProducts::supports($code, $key))
                                                    <input type="number" min="0" max="100000" required inputmode="numeric" x-on:focus="$el.select()" x-bind:name="`visits[${index}][lines][{{ $code }}][{{ $key }}]`" x-model.number="visit.lines.{{ $code }}.{{ $key }}" @if (in_array($key, ['store_qty', 'sold'])) x-bind:readonly="visit.visit_type === 'new'" @endif x-bind:aria-label="`{{ $label }} {{ $code }}, kunjungan ${index + 1}`" class="quantity-input min-h-11 w-full rounded-lg border border-ink/15 bg-white px-1 text-center text-base read-only:bg-porcelain read-only:text-ink-soft focus:border-plum focus:ring-plum" />
                                                @else
                                                    <x-unused-field :label="$label.' '.$code.' tidak dipakai'" />
                                                @endif
                                            @endforeach
                                        @endforeach
                                        @foreach (['stock_in' => 'Retur', 'stock_out' => 'Sisa stok akhir', 'sales_stock' => 'Sisa stok sales'] as $key => $label)<span class="text-ink-soft">{{ $label }}</span>@foreach ($report->prices as $code => $type)<output class="rounded-lg bg-porcelain py-2 text-center font-semibold tabular-nums" x-bind:aria-label="`{{ $label }} {{ $code }}, kunjungan ${index + 1}`" x-text="summary.visits[index]?.lines.{{ $code }}.{{ $key }} ?? 0"></output>@endforeach @endforeach
                                    </div>
                                    <p class="mt-3 text-[10px] leading-5 text-ink-soft">Sisa stok akhir: minus berarti barang keluar ke toko, plus berarti barang kembali ke sales. Sisa stok dihitung setelah kunjungan ini, sebelum cash dan stok balik.</p>
                                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-dashed border-ink/15 pt-4"><span class="text-xs text-ink-soft">Value penjualan toko</span><span class="money text-base font-semibold text-plum" x-text="rupiah(summary.visits[index]?.value ?? 0)"></span></div>
                                </div>
                            </article>
                        </template>
                    </div>
                    <p x-show="payload.visits.length === 0" class="surface p-6 text-center text-sm text-ink-soft">Belum ada kunjungan. Tambahkan toko atau isi penjualan cash di bawah.</p>
                    <div class="mt-3 flex flex-wrap gap-2"><x-button type="button" variant="ghost" icon="plus" x-on:click="addVisit('existing')" x-bind:disabled="payload.visits.length >= maxVisits">Tambah toko lama</x-button><x-button type="button" variant="ghost" icon="plus" x-on:click="addVisit('new')" x-bind:disabled="payload.visits.length >= maxVisits">Tambah toko baru</x-button></div>
                </section>
                <section class="surface min-w-0 overflow-hidden" aria-labelledby="stock-movements-title">
                    <div class="p-4"><h2 id="stock-movements-title" class="text-base">Perjalanan stok sales</h2><p class="mt-2 text-xs leading-6 text-ink-soft">Sisa stok setelah setiap toko. Minus berarti keluar ke toko, plus berarti kembali ke sales. Drop ke toko baru belum menjadi omzet.</p></div>
                    <div class="overflow-x-auto"><table class="data-table text-xs [&_td]:px-2 [&_th]:px-2 sm:[&_td]:px-5 sm:[&_th]:px-5"><thead><tr><th>Toko / nota</th><th class="hidden sm:table-cell">Pergerakan</th>@foreach ($report->prices as $code => $type)<th class="text-right">{{ $code }}</th>@endforeach</tr></thead><tbody>
                        <tr><td>Stok awal</td><td class="hidden sm:table-cell">Berangkat</td>@foreach ($report->prices as $code => $type)<td class="text-right tabular-nums" x-text="payload.stocks.{{ $code }}.initial || 0"></td>@endforeach</tr>
                    </tbody>
                    <template x-for="(visit, index) in summary.visits" x-bind:key="index"><tbody>
                        <tr><td><span class="block text-xs" x-text="visit.store_name || `Kunjungan ${index + 1}`"></span><span class="block text-[10px] text-ink-soft" x-text="visit.visit_type === 'new' ? 'Toko baru' : (visit.note_no ? `Nota ${visit.note_no}` : 'Toko lama')"></span><span class="mt-1 block text-[10px] text-ink-soft sm:hidden">Pengurangan stok / sisa stok</span></td><td class="hidden sm:table-cell"><span class="block text-[10px] text-ink-soft">Pengurangan stok</span><span class="mt-2 block text-xs font-semibold">Sisa stok</span></td>@foreach ($report->prices as $code => $type)<td class="text-right tabular-nums"><span class="block text-[10px] text-ink-soft" x-text="visit.lines.{{ $code }}.stock_out > 0 ? `+${visit.lines.{{ $code }}.stock_out}` : visit.lines.{{ $code }}.stock_out"></span><span class="mt-2 block font-semibold" x-bind:class="visit.lines.{{ $code }}.sales_stock < 0 ? 'text-rose' : 'text-plum'" x-text="visit.lines.{{ $code }}.sales_stock"></span></td>@endforeach</tr>
                        <tr class="bg-porcelain/50"><td class="text-[10px] text-ink-soft">Refill diterima</td><td class="hidden text-xs sm:table-cell">Botol kosong masuk</td>@foreach ($report->prices as $code => $type)<td class="text-right text-xs tabular-nums" @if ($code !== 'R8') x-text="`+${visit.lines.{{ $code }}.refill}`" @endif>@if ($code === 'R8') — @endif</td>@endforeach</tr>
                        <tr class="bg-porcelain/50"><td class="text-[10px] text-ink-soft">Botol kosong</td><td class="hidden text-xs sm:table-cell">Setelah kunjungan</td>@foreach ($report->prices as $code => $type)<td class="text-right text-xs font-semibold tabular-nums" @if ($code !== 'R8') x-text="visit.lines.{{ $code }}.empty_stock" @endif>@if ($code === 'R8') — @endif</td>@endforeach</tr>
                    </tbody></template><tbody>
                        @foreach (['cash_qty' => 'Penjualan cash', 'full_return' => 'Botol isi balik'] as $key => $label)<tr><td>{{ $label }}</td><td class="hidden sm:table-cell">Keluar</td>@foreach ($report->prices as $code => $type)<td class="text-right tabular-nums" x-text="-summary.types.{{ $code }}.{{ $key }}"></td>@endforeach</tr>@endforeach
                        <tr class="bg-plum-soft font-semibold text-plum"><td>Sisa stok akhir</td><td class="hidden sm:table-cell">Selesai</td>@foreach ($report->prices as $code => $type)<td class="text-right tabular-nums" x-text="summary.types.{{ $code }}.remaining"></td>@endforeach</tr>
                        <tr class="bg-plum-soft font-semibold text-plum"><td>Total botol kosong</td><td class="hidden sm:table-cell">Refill SP20 / SP30</td>@foreach ($report->prices as $code => $type)<td class="text-right tabular-nums" @if ($code !== 'R8') x-text="summary.types.{{ $code }}.empty_return" @endif>@if ($code === 'R8') — @endif</td>@endforeach</tr>
                    </tbody></table></div>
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
                <x-card><x-textarea name="memo" label="Catatan lapangan" x-model="payload.memo" placeholder="Kondisi toko, kendala, atau informasi untuk Admin..." optional maxlength="2000" /></x-card>
            </div>
            <aside class="grid min-w-0 gap-5 xl:sticky xl:top-5" aria-label="Ringkasan laporan">
                <x-card><p class="eyebrow">MASTER SO 2027 · CASINDO</p><h2 class="mt-2 text-lg">Ringkasan hari ini</h2><p class="mt-2 text-xs text-ink-soft">Dihitung otomatis dari seluruh kunjungan.</p>
                    <div class="mt-5 space-y-4">
                        @foreach ($report->prices as $code => $type)<div class="flex items-start justify-between gap-3"><span><span class="text-xs font-semibold">{{ $code }}</span><span class="mt-1 block text-[10px] text-ink-soft"><span x-text="summary.types.{{ $code }}.sold"></span> pcs · harga tiap toko</span></span><span class="money text-xs font-semibold" x-text="rupiah(summary.types.{{ $code }}.omzet)"></span></div>@endforeach
                    </div>
                    <dl class="mt-5 space-y-4 border-t border-dashed border-ink/15 pt-5 text-xs"><div class="flex justify-between gap-2"><dt>Total omzet toko</dt><dd class="money font-semibold" x-text="rupiah(summary.omzet)"></dd></div><div class="flex justify-between gap-2"><dt class="text-ink-soft">Cash langsung</dt><dd class="money" x-text="rupiah(summary.cash)"></dd></div><div class="flex justify-between gap-2"><dt class="text-ink-soft">Tukar botol</dt><dd class="money text-rose" x-text="`− ${rupiah(summary.bottle_credit)}`"></dd></div></dl>
                    <div class="mt-5 flex items-center justify-between border-t border-ink/10 pt-4 text-xs"><span class="text-ink-soft">Bonus R8 hari ini</span><span class="font-semibold"><span x-text="summary.types.R8.bonus"></span> pcs</span></div>
                    <div class="mt-5 rounded-xl bg-plum-soft p-4"><p class="text-xs text-plum">Setor admin</p><p class="money mt-2 text-2xl font-semibold text-plum" x-text="rupiah(summary.settlement)"></p></div>
                    <p class="mt-4 text-[10px] leading-5 text-ink-soft">Setor = omzet toko + cash − tukar botol. Nilai tukar botol @rupiah($report->bottle_credit_rate) / pcs.</p>
                </x-card>
                <x-card><h2 class="text-sm">Sisa stok sales</h2><div class="mt-4 grid grid-cols-3 gap-2">@foreach ($report->prices as $code => $type)<div class="rounded-lg bg-porcelain px-1 py-3 text-center"><p class="text-[10px] text-ink-soft">{{ $code }}</p><p class="mt-2 text-lg font-semibold" x-bind:class="summary.types.{{ $code }}.remaining < 0 ? 'text-rose' : 'text-ink'" x-text="summary.types.{{ $code }}.remaining"></p></div>@endforeach</div><p x-show="invalidStock" x-cloak class="mt-3 text-xs leading-5 text-rose-deep">Ada sisa stok negatif. Periksa stok awal dan jumlah botol keluar sebelum mengirim laporan.</p><p class="mt-3 text-[10px] leading-5 text-ink-soft">Omzet masuk ke rekap setelah disetujui Admin. Laporan yang diajukan terkunci selama pemeriksaan.</p></x-card>
            </aside>
        </div>
        <div class="sticky bottom-0 z-20 -mx-4 flex flex-wrap items-center justify-between gap-3 border-t border-ink/10 bg-white/95 px-4 pb-[calc(1rem+env(safe-area-inset-bottom))] pt-4 backdrop-blur md:-mx-8 md:px-8 lg:-mx-10 lg:px-10"><span class="hidden text-xs text-ink-soft sm:block">Simpan draf atau kirim untuk diperiksa Admin.</span><div class="flex w-full gap-2 sm:w-auto"><x-button name="intent" value="save" formnovalidate variant="secondary" class="flex-1 sm:flex-none" icon="file-text">Simpan draf</x-button><x-button name="intent" value="submit" class="flex-1 sm:flex-none" icon="check">Kirim Admin</x-button></div></div>
    </form>
</x-layouts.app>
