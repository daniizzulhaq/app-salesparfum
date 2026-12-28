<x-layouts.app title="Pendapatan">
    <x-page-header title="Pendapatan" :back="route('sales.home')" />

    <x-month-switcher :$month route="sales.earnings" class="mb-6" />

    <x-stat :label="$month->isCurrentMonth() ? 'Perkiraan sampai hari ini' : 'Total '.$month->translatedFormat('F Y')" :value="\App\Support\Rupiah::format($earning['total'])" size="lg" />
    <x-earning-breakdown :$earning class="mt-5" />

    <section class="mt-8" aria-labelledby="hari-masuk">
        <h2 id="hari-masuk" class="mb-2 text-lg">Per hari</h2>
        @if ($earning['rows']->isEmpty())
            <x-empty-state title="Belum ada hari masuk" icon="calendar">Tekan Masuk kerja di Beranda saat mulai bekerja.</x-empty-state>
        @else
            <ul class="divide-y divide-ink/10 rounded-2xl bg-white">
                @foreach ($earning['rows'] as $row)
                    <li class="flex items-center justify-between gap-4 px-4 py-3">
                        <span>
                            <span class="block font-semibold">{{ $row['date']->translatedFormat('l, j M') }}</span>
                            <span class="block text-sm text-ink-soft">Omzet @rupiah($row['omzet']) x {{ \App\Support\Percent::format($row['rate_bp']) }}%</span>
                            <span class="block text-sm text-ink-soft">Makan @rupiah($row['meal']), bensin @rupiah($row['fuel'])@if ($row['product'] > 0), produk @rupiah($row['product'])@endif</span>
                        </span>
                        <span class="money font-semibold">@rupiah($row['thp'])</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="mt-8" aria-labelledby="aturan">
        <h2 id="aturan" class="text-lg">Rate sekarang</h2>
        <p class="text-sm text-ink-soft">Dilihat dari omzet kamu dalam sehari.</p>
        <table class="mt-3 w-full border-y border-ink/15 text-right tabular-nums">
            <thead class="text-sm text-ink-soft"><tr><th scope="col" class="py-2 text-left font-normal">Omzet mulai</th><th scope="col" class="font-normal">Rate</th><th scope="col" class="font-normal">Makan</th></tr></thead>
            <tbody class="divide-y divide-ink/10">
                @foreach ($scheme->tiers as $tier)
                    <tr><th scope="row" class="py-2.5 text-left font-semibold">@rupiah($tier['min'])</th><td>{{ \App\Support\Percent::format($tier['rate_bp']) }}%</td><td>@rupiah($tier['meal'])</td></tr>
                @endforeach
            </tbody>
        </table>
    </section>
</x-layouts.app>
