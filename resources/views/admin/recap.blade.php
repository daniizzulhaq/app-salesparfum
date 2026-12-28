@php
    $url = fn (array $query): string => route('admin.recap.index', array_filter([
        'mode' => $isMonthly ? 'bulanan' : 'harian',
        'bulan' => $date->format('Y-m'),
        'user_id' => $userId,
        ...$query,
    ]));
    $previous = $isMonthly ? $date->subYear() : $date->subMonth();
    $next = $isMonthly ? $date->addYear() : $date->addMonth();
@endphp

<x-layouts.app title="Rekap">
    <x-page-header title="Rekap" class="!mb-4" />

    <nav aria-label="Jenis rekap" class="mb-5 grid max-w-sm grid-cols-2 rounded-xl bg-porcelain-deep p-1">
        @foreach (['harian' => 'Harian', 'bulanan' => 'Bulanan'] as $mode => $label)
            @php
                $active = ($mode === 'bulanan') === $isMonthly;
            @endphp
            <a href="{{ $url(['mode' => $mode]) }}" @if ($active) aria-current="page" @endif @class(['flex min-h-tap items-center justify-center rounded-lg font-semibold', 'bg-white text-plum' => $active, 'text-ink-soft' => ! $active])>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="mb-6 grid gap-3 md:grid-cols-2">
        <div class="flex items-center justify-between rounded-xl bg-white">
            <a href="{{ $url(['bulan' => $previous->format('Y-m')]) }}" aria-label="{{ $isMonthly ? 'Tahun' : 'Bulan' }} sebelumnya" class="flex size-12 items-center justify-center rounded-xl text-plum hover:bg-plum-soft"><x-icon name="chevron-left" /></a>
            <p class="font-display text-lg font-semibold">{{ $date->translatedFormat($isMonthly ? 'Y' : 'F Y') }}</p>
            <a href="{{ $url(['bulan' => $next->format('Y-m')]) }}" aria-label="{{ $isMonthly ? 'Tahun' : 'Bulan' }} berikutnya" class="flex size-12 items-center justify-center rounded-xl text-plum hover:bg-plum-soft"><x-icon name="chevron-right" /></a>
        </div>
        <form method="GET" action="{{ route('admin.recap.index') }}">
            <input type="hidden" name="mode" value="{{ $isMonthly ? 'bulanan' : 'harian' }}">
            <input type="hidden" name="bulan" value="{{ $date->format('Y-m') }}">
            <select name="user_id" aria-label="Karyawan" onchange="this.form.submit()" class="form-select min-h-12 w-full rounded-xl border-ink/40 bg-white text-base focus:border-plum focus:ring-1 focus:ring-plum">
                <option value="">Semua karyawan</option>
                @foreach ($employees as $id => $name)
                    <option value="{{ $id }}" @selected($userId === $id)>{{ $name }}</option>
                @endforeach
            </select>
            <noscript><x-button class="mt-2">Terapkan</x-button></noscript>
        </form>
    </div>

    <x-stat :label="'Omzet '.$date->translatedFormat($isMonthly ? 'Y' : 'F Y')" :value="\App\Support\Rupiah::format($totals['omzet'])" size="lg" />
    <div class="mt-4 flex flex-wrap gap-x-8 gap-y-3">
        <x-stat label="Transaksi" :value="number_format($totals['count'], 0, ',', '.')" />
        <x-stat label="Botol terjual" :value="number_format($totals['bottles'], 0, ',', '.')" />
    </div>
    <p class="mt-4 text-sm text-ink-soft">Omzet adalah harga dikali jumlah botol, dikurangi diskon.</p>

    @if ($rows->isEmpty())
        <x-empty-state class="mt-6" title="Belum ada data" icon="calendar">Periode ini belum berjalan. Pilih {{ $isMonthly ? 'tahun' : 'bulan' }} sebelumnya.</x-empty-state>
    @else
        <ul class="mt-6 divide-y divide-ink/10 overflow-hidden rounded-2xl bg-white">
            @foreach ($rows as $row)
                @php
                    $day = $row['date']->toDateString();
                    $href = $isMonthly
                        ? $url(['mode' => 'harian', 'bulan' => $row['date']->format('Y-m')])
                        : route('admin.sales.index', array_filter(['from' => $day, 'to' => $day, 'user_id' => $userId]));
                @endphp
                <li>
                    <a href="{{ $href }}" @class(['grid grid-cols-[1fr_auto] items-center gap-x-4 px-4 py-3 -outline-offset-4 transition-colors hover:bg-plum-soft/40 md:px-6', 'text-ink-soft' => $row['count'] === 0])>
                        <span>
                            <span class="block font-semibold">{{ $row['date']->translatedFormat($isMonthly ? 'F Y' : 'l, j M') }}</span>
                            <span class="block text-sm text-ink-soft">{{ $row['count'] === 0 ? 'Tidak ada penjualan' : "{$row['count']} transaksi, {$row['bottles']} botol" }}</span>
                        </span>
                        <span class="money text-lg font-semibold">@rupiah($row['omzet'])</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.app>
