<x-layouts.app title="Dashboard">
    <div x-data="dashboard(@js(['data' => $data, 'url' => route('admin.dashboard.data')]))">
        @if ($pendingReports)<a href="{{ route('admin.field-reports.index', ['status' => 'submitted']) }}" class="mb-6 flex items-center justify-between gap-3 rounded-xl border border-plum/15 bg-plum-soft px-4 py-4 text-xs text-plum"><span><strong>{{ $pendingReports }} laporan sales</strong> menunggu pemeriksaan. Penjualan masuk rekap setelah disetujui.</span><x-icon name="chevron-right" size="size-4" /></a>@endif
        <div class="mb-7 flex flex-wrap items-center justify-between gap-4">
            <div><p class="eyebrow mb-2">Ringkasan bisnis</p><h1 class="text-[28px]">Dashboard penjualan</h1><p class="mt-2 text-sm text-ink-soft">Pantau penjualan dan perkembangan tim Anda di satu tempat.</p></div>
            <x-button variant="secondary" icon="download" :href="route('admin.reports.index')">Unduh laporan</x-button>
        </div>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <p class="flex items-center gap-2 text-xs text-ink-soft"><x-icon name="calendar" size="size-4" /><span x-text="data.period.label">{{ $data['period']['label'] }}</span></p>
            <fieldset class="min-w-0 max-w-full"><legend class="sr-only">Periode</legend><div class="flex gap-1.5 overflow-x-auto py-1">
                @foreach (\App\Support\Period::OPTIONS as $key => $label)
                    <x-chip name="period" :value="$key" :$label :checked="$data['period']['key'] === $key" x-on:change="choose('{{ $key }}')" />
                @endforeach
            </div></fieldset>
        </div>
        <form x-show="period === 'custom'" x-cloak x-on:submit.prevent="applyCustom()" class="surface mb-6 grid grid-cols-2 gap-3 p-4 md:grid-cols-[1fr_1fr_auto] md:items-end">
            <x-input name="from" label="Dari" type="date" x-model="from" required /><x-input name="to" label="Sampai" type="date" x-model="to" required /><x-button class="col-span-2 md:col-span-1" :lock="false">Terapkan</x-button>
        </form>
        <p x-show="error" x-cloak role="alert" x-text="error" class="mb-5 rounded-xl bg-rose-soft p-4 font-medium text-rose-deep"></p>
        <div x-bind:class="loading && 'opacity-50'" x-bind:aria-busy="loading" class="transition-opacity">
            <section aria-label="Ringkasan" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="on-plum rounded-2xl bg-plum-deep p-5 text-white">
                    <div class="flex items-center justify-between"><span class="text-xs text-white/65">Total omzet</span><x-icon name="banknote" size="size-5" class="text-[#D7E7B5]" /></div>
                    <p class="money mt-5 text-[clamp(1.5rem,2.1vw,2rem)] font-semibold tracking-tight" x-text="rupiah(data.totals.omzet)">@rupiah($data['totals']['omzet'])</p>
                    <p class="mt-3 text-[10px] text-white/50">Pendapatan dari seluruh penjualan</p>
                </div>
                @foreach ([['count', 'Total transaksi', 'receipt-text', 'Penjualan yang berhasil dicatat'], ['bottles', 'Botol terjual', 'spray-can', 'Total produk pada periode ini']] as [$key, $label, $icon, $hint])
                    <x-card class="!p-5"><div class="flex items-center justify-between"><span class="text-xs text-ink-soft">{{ $label }}</span><span class="metric-icon !size-8 !rounded-lg"><x-icon :name="$icon" size="size-4" /></span></div><p class="money mt-4 text-[28px] font-semibold" x-text="data.totals.{{ $key }}">{{ $data['totals'][$key] }}</p><p class="mt-3 text-[10px] text-ink-soft">{{ $hint }}</p></x-card>
                @endforeach
                <x-card class="!p-5"><div class="flex items-center justify-between"><span class="text-xs text-ink-soft">Rata-rata transaksi</span><span class="metric-icon !size-8 !rounded-lg !bg-amber-soft !text-amber-deep"><x-icon name="shopping-bag" size="size-4" /></span></div><p class="money mt-4 text-[clamp(1.5rem,2vw,1.75rem)] font-semibold" x-text="rupiah(data.totals.count ? Math.round(data.totals.omzet / data.totals.count) : 0)">@rupiah($data['totals']['count'] ? (int) round($data['totals']['omzet'] / $data['totals']['count']) : 0)</p><p class="mt-3 text-[10px] text-ink-soft">Nilai rata-rata setiap penjualan</p></x-card>
            </section>
            <div class="mt-5 grid min-w-0 gap-5 xl:grid-cols-[minmax(0,2.15fr)_minmax(260px,1fr)]">
                <x-card class="min-w-0">
                    <div class="flex items-start justify-between gap-3"><div><h2 class="text-base">Tren penjualan</h2><p class="mt-1 text-xs text-ink-soft" x-text="data.chart.title">{{ $data['chart']['title'] }}</p></div><span class="mt-1 flex items-center gap-1.5 text-[10px] text-ink-soft"><span class="size-2 rounded-sm bg-plum"></span>Omzet</span></div>
                    <div class="relative mt-6 h-56 md:h-64"><canvas x-ref="chart" role="img" x-bind:aria-label="`${data.chart.title}. Angkanya ada di tabel di bawah grafik.`"></canvas></div>
                    <details class="mt-3"><summary class="min-h-tap cursor-pointer py-3 text-[11px] font-semibold text-plum">Lihat rincian harian</summary><div class="max-h-64 overflow-auto"><table class="data-table"><thead><tr><th>Tanggal</th><th class="text-right">Transaksi</th><th class="text-right">Omzet</th></tr></thead><tbody><template x-for="day in data.chart.days" x-bind:key="day.full"><tr><td x-text="day.full"></td><td class="text-right" x-text="day.count"></td><td class="money text-right" x-text="rupiah(day.omzet)"></td></tr></template></tbody></table></div></details>
                </x-card>
                <x-card>
                    <h2 class="text-base">Metode pembayaran</h2><p class="mt-1 text-xs text-ink-soft">Sebaran pembayaran pelanggan</p>
                    <div class="mt-6 flex h-2 gap-1 overflow-hidden rounded-full" aria-hidden="true">
                        @foreach ($data['methods'] as $index => $method)<span class="min-w-0 rounded-full {{ ['bg-plum', 'bg-[#A7BE95]', 'bg-amber'][$index % 3] }}" x-bind:style="`width: ${data.totals.omzet ? data.methods[{{ $index }}].omzet / data.totals.omzet * 100 : 100 / data.methods.length}%`"></span>@endforeach
                    </div>
                    <ul class="mt-5 divide-y divide-ink/[0.06]">
                        @foreach ($data['methods'] as $index => $method)
                            <li class="flex items-center gap-3 py-4"><span class="metric-icon !size-9 !rounded-lg"><x-icon :name="$method['icon']" size="size-4" /></span><span class="flex-1"><span class="block text-xs font-semibold">{{ $method['label'] }}</span><span class="mt-1 block text-[10px] text-ink-soft" x-text="`${data.methods[{{ $index }}].count} transaksi`">{{ $method['count'] }} transaksi</span></span><span class="money text-xs font-semibold" x-text="rupiah(data.methods[{{ $index }}].omzet)">@rupiah($method['omzet'])</span></li>
                        @endforeach
                    </ul>
                    <a href="{{ route('admin.sales.index') }}" class="mt-4 flex min-h-tap items-center justify-center gap-2 rounded-lg border border-ink/10 text-xs font-semibold text-plum hover:bg-porcelain">Lihat seluruh transaksi<x-icon name="chevron-right" size="size-4" /></a>
                </x-card>
            </div>
            <div class="mt-5 grid min-w-0 gap-5 xl:grid-cols-[minmax(0,2.15fr)_minmax(260px,1fr)]">
                <section class="surface min-w-0 overflow-hidden" aria-labelledby="ranking">
                    <div class="flex items-center justify-between gap-3 p-5 md:p-6"><div><h2 id="ranking" class="text-base">Performa karyawan</h2><p class="mt-1 text-xs text-ink-soft">Pencapaian target bulan <span x-text="data.target_month">{{ $data['target_month'] }}</span></p></div><a href="{{ route('admin.employees.index') }}" class="text-[11px] font-semibold text-plum">Lihat tim</a></div>
                    <div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Karyawan</th><th class="text-right">Omzet</th><th class="hidden text-right sm:table-cell">Transaksi</th><th class="hidden min-w-32 sm:table-cell">Target</th></tr></thead><tbody><template x-for="(employee, index) in data.employees" x-bind:key="employee.id"><tr><td><div class="flex items-center gap-2.5"><span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-plum-soft text-[10px] font-bold text-plum" x-text="employee.name.slice(0, 2).toUpperCase()"></span><span class="text-xs font-semibold" x-text="employee.name"></span></div></td><td class="money text-right text-xs font-semibold" x-text="rupiah(employee.omzet)"></td><td class="hidden text-right text-xs text-ink-soft sm:table-cell" x-text="employee.count"></td><td class="hidden sm:table-cell"><span class="text-[10px] text-ink-soft" x-text="employee.target ? `${employee.target.percent}% dari Rp ${ringkas(employee.target.target)}` : 'Belum diatur'"></span><div class="mt-2 h-1.5 overflow-hidden rounded-full bg-porcelain-deep"><div class="h-full rounded-full bg-plum" x-bind:style="`width: ${Math.min(100, employee.target?.percent ?? 0)}%`"></div></div></td></tr></template></tbody></table></div>
                    <p x-show="data.employees.length === 0" x-cloak class="p-6 text-sm text-ink-soft">Belum ada karyawan. Tambahkan lewat menu Karyawan.</p>
                </section>
                <x-card aria-labelledby="terlaris"><h2 id="terlaris" class="text-base">Jenis parfum terjual</h2><p class="mt-1 text-xs text-ink-soft">Roll on dan spray yang terjual</p><ol class="mt-6 space-y-5"><template x-for="(product, index) in data.products" x-bind:key="product.name"><li><div class="flex items-center gap-3"><span class="text-[10px] font-semibold text-ink-soft" x-text="String(index + 1).padStart(2, '0')"></span><span class="min-w-0 flex-1 truncate text-xs font-semibold" x-text="product.name"></span><span class="text-[10px] text-ink-soft" x-text="`${product.qty} botol`"></span></div><div class="ml-6 mt-2 h-1.5 rounded-full bg-porcelain-deep"><div class="h-1.5 rounded-full bg-[#A7BE95] transition-[width] duration-500" x-bind:style="`width: ${product.qty / maxQty * 100}%`"></div></div></li></template></ol><p x-show="data.products.length === 0" x-cloak class="mt-6 text-sm text-ink-soft">Belum ada penjualan di periode ini.</p></x-card>
            </div>
        </div>
        <p class="mt-6 flex items-center gap-2 text-[10px] text-ink-soft"><span class="size-1.5 rounded-full bg-sage"></span>Diperbarui otomatis · Terakhir pukul <span class="tabular-nums" x-text="data.updated_at">{{ $data['updated_at'] }}</span></p>
    </div>
</x-layouts.app>
