<x-layouts.app :title="'Insentif '.$employee->name">
    <x-page-header :title="$employee->name" :back="route('admin.earnings.index', ['bulan' => $month->format('Y-m')])" />

    <x-month-switcher :$month route="admin.earnings.show" :params="['employee' => $employee]" class="mb-6 max-w-3xl" />

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-[2fr_3fr] lg:items-start">
        <section aria-label="Rincian">
            @if ($earning)
                <x-stat label="Take home pay" :value="\App\Support\Rupiah::format($earning['total'])" size="lg" />
                <x-earning-breakdown :$earning class="mt-5" />
            @else
                <x-empty-state title="Tidak ada aktivitas" icon="calendar">{{ $employee->name }} nonaktif dan tidak bekerja di bulan ini.</x-empty-state>
            @endif
        </section>

        <section aria-labelledby="hari-masuk">
            <h2 id="hari-masuk" class="text-lg">Rekap harian</h2>
            <p class="text-sm text-ink-soft">Angka terisi otomatis dari aturan rate. Buka satu hari untuk mengubahnya.</p>

            @if (! $earning || $earning['rows']->isEmpty())
                <x-empty-state class="mt-5" title="Belum ada hari masuk" icon="calendar">Hari masuk tercatat saat sales menekan Masuk kerja atau mencatat penjualan pertama hari itu.</x-empty-state>
            @else
                <form method="POST" action="{{ route('admin.earnings.update', $employee) }}" class="mt-4">
                    @csrf
                    @method('PUT')
                    <div class="divide-y divide-ink/10 overflow-hidden rounded-2xl bg-white">
                        @foreach ($earning['rows'] as $row)
                            @php
                                $field = "days.{$row['id']}";
                                $isManual = collect($row['manual'])->contains(fn (?int $value): bool => $value !== null);
                            @endphp
                            <details class="group" @if ($errors->has("{$field}.*")) open @endif>
                                <summary class="flex min-h-16 cursor-pointer list-none items-center gap-3 px-4 py-3 -outline-offset-4 hover:bg-plum-soft/40 [&::-webkit-details-marker]:hidden">
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-semibold">{{ $row['date']->translatedFormat('l, j M') }}@if ($isManual)<span class="ml-2 text-sm font-medium text-plum">diubah</span>@endif</span>
                                        <span class="block text-sm text-ink-soft">{{ $row['notes'] }} nota, omzet @rupiah($row['omzet']), rate {{ \App\Support\Percent::format($row['rate_bp']) }}%</span>
                                    </span>
                                    <span class="money font-semibold">@rupiah($row['thp'])</span>
                                    <x-icon name="chevron-right" size="size-5" class="text-ink-soft transition-transform group-open:rotate-90 motion-reduce:transition-none" />
                                </summary>
                                <div class="px-4 pb-5 pt-1">
                                    <div class="grid grid-cols-2 gap-x-3 gap-y-4">
                                        <x-input :name="'days['.$row['id'].'][rate]'" label="Rate %" inputmode="decimal" :value="$row['manual']['rate_bp'] === null ? null : \App\Support\Percent::format($row['manual']['rate_bp'])" :placeholder="\App\Support\Percent::format($row['auto']['rate_bp'])" autocomplete="off" />
                                        <x-input :name="'days['.$row['id'].'][products]'" label="Jumlah produk" type="number" min="0" :max="$productMax" inputmode="numeric" :value="$row['product_count']" />
                                        <x-input :name="'days['.$row['id'].'][meal]'" label="Uang makan" money :value="$row['manual']['meal']" :placeholder="number_format($row['auto']['meal'], 0, ',', '.')" />
                                        <x-input :name="'days['.$row['id'].'][fuel]'" label="Uang bensin" money :value="$row['manual']['fuel']" :placeholder="number_format($row['auto']['fuel'], 0, ',', '.')" />
                                    </div>
                                    <div class="mt-3 flex items-center justify-between gap-4">
                                        <p class="text-sm text-ink-soft">Kosongkan untuk ikut aturan rate.</p>
                                        @if ($row['notes'] === 0)
                                            <button type="button" onclick="document.getElementById('hapus-{{ $row['id'] }}').showModal()" class="min-h-tap shrink-0 px-2 font-semibold text-rose-deep">Hapus hari</button>
                                        @endif
                                    </div>
                                </div>
                            </details>
                        @endforeach
                    </div>
                    <x-button class="mt-4 w-full md:w-auto">Simpan perubahan</x-button>
                </form>
                @foreach ($earning['rows']->where('notes', 0) as $row)
                    <x-confirm :id="'hapus-'.$row['id']" title="Hapus hari masuk ini?" :action="route('admin.earnings.days.destroy', $row['id'])" method="DELETE" confirm="Hapus" variant="danger">Uang makan dan bensin {{ $row['date']->translatedFormat('j M Y') }} tidak dihitung lagi.</x-confirm>
                @endforeach
            @endif

            <form method="POST" action="{{ route('admin.earnings.days.store', $employee) }}" class="mt-8 flex items-start gap-3 border-t border-ink/15 pt-5">
                @csrf
                <div class="flex-1"><x-input name="date" label="Tambah hari masuk tanpa penjualan" type="date" :max="today()->toDateString()" :value="$month->isCurrentMonth() ? today()->toDateString() : $month->toDateString()" required /></div>
                <x-button variant="secondary" class="mt-[1.625rem]">Tambah</x-button>
            </form>
        </section>
    </div>
</x-layouts.app>
