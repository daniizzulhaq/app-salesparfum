<x-layouts.app title="Laporan sales">
    <x-page-header :title="$admin ? 'Laporan sales lapangan' : 'Laporan lapangan saya'" :subtitle="$admin ? 'Periksa kegiatan harian sales, stok toko, dan setor admin. Unduh Excel MASTER SO 2027.' : 'Isi kegiatan lapangan harian, maksimal 30 toko. Hasilnya Excel MASTER SO 2027.'">
        @unless ($admin)
            <x-button :href="route('sales.field-reports.create', ['new_date' => 1])" icon="plus" class="hidden sm:inline-flex">Isi laporan</x-button>
        @endunless
    </x-page-header>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-plum/10 bg-plum-soft px-4 py-4">
        <p class="flex items-center gap-2 text-xs text-plum"><x-icon name="clock" size="size-4" /><span><strong>{{ $pending }}</strong> laporan menunggu {{ $admin ? 'pemeriksaan Anda' : 'Admin' }}.</span></p>
        <span class="text-[10px] text-ink-soft">R8 · SP20 · SP30</span>
    </div>
    <x-filter-panel :$filters :action="route($admin ? 'admin.field-reports.index' : 'sales.field-reports.index')">
        <x-input name="date" label="Tanggal laporan" type="date" :value="$filters['date'] ?? null" />
        <x-select name="status" label="Status" :options="['draft' => 'Draf', 'submitted' => 'Menunggu Admin', 'revision' => 'Perlu perbaikan', 'approved' => 'Disetujui']" :value="$filters['status'] ?? null" placeholder="Semua status" />
        @if ($admin)
            <x-select name="user_id" label="Sales lapangan" :options="$employees" :value="$filters['user_id'] ?? null" placeholder="Semua sales" />
        @endif
    </x-filter-panel>
    @if ($reports->isEmpty())
        <x-empty-state title="Belum ada laporan lapangan" icon="file-text">
            {{ $filters ? 'Tidak ada laporan sesuai filter. Ubah filter untuk melihat laporan lainnya.' : 'Laporan harian sales akan tampil di sini.' }}
            <x-slot:action>
                @unless ($admin)
                    <x-button :href="route('sales.field-reports.create')" icon="plus">Isi laporan pertama</x-button>
                @endunless
            </x-slot:action>
        </x-empty-state>
    @else
        <p class="mb-4 text-xs text-ink-soft">{{ $reports->total() }} laporan ditemukan</p>
        <x-field-report-list :$reports :$admin />
        {{ $reports->links() }}
    @endif
    <div class="mt-6 surface p-4"><form method="GET" action="{{ route($admin ? 'admin.stores.excel' : 'sales.stores.excel') }}" class="flex flex-wrap items-end gap-3"><div class="w-32"><x-input name="year" label="Tahun laporan toko" type="number" min="2000" max="2100" :value="today()->year" required /></div><x-button icon="download">Unduh Excel DATA &amp; OMSET</x-button></form><p class="mt-3 text-xs leading-6 text-ink-soft">Dua sheet berisi data toko, stok, omzet bulanan, dan interval penagihan dari laporan yang disetujui Admin.</p></div>
    @unless ($admin)
        <x-button :href="route('sales.field-reports.create', ['new_date' => 1])" icon="plus" block class="mt-5 sm:hidden">Isi laporan</x-button>
    @endunless
</x-layouts.app>
