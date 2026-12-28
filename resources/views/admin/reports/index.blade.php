@php
    $period = old('period', 'month');
@endphp

<x-layouts.app title="Laporan">
    <x-page-header title="Laporan" subtitle="Rekap per hari, per bulan, per karyawan, per parfum, dan daftar transaksi" />

    <form method="GET" action="{{ route('admin.reports.excel') }}" x-data="{ period: @js($period) }" class="grid max-w-2xl gap-6">
        <fieldset>
            <legend class="mb-2 text-sm font-semibold">Periode</legend>
            <div class="flex flex-wrap gap-2">
                @foreach (\App\Support\Period::OPTIONS as $key => $label)
                    <x-chip name="period" :value="$key" :$label :checked="$period === $key" x-model="period" />
                @endforeach
            </div>
        </fieldset>

        <div x-show="period === 'custom'" x-cloak class="grid grid-cols-2 gap-3">
            <x-input name="from" label="Dari" type="date" :value="now()->startOfMonth()->toDateString()" x-bind:required="period === 'custom'" />
            <x-input name="to" label="Sampai" type="date" :value="now()->toDateString()" x-bind:required="period === 'custom'" />
        </div>

        <x-select name="user_id" label="Karyawan" :options="$employees" placeholder="Semua karyawan" />

        <div class="grid gap-3 md:grid-cols-2">
            <x-button :lock="false" icon="download">Unduh Excel</x-button>
            <x-button :lock="false" variant="secondary" icon="download" :formaction="route('admin.reports.pdf')">Unduh PDF</x-button>
        </div>
        <p class="text-sm text-ink-soft">Untuk periode panjang, file butuh beberapa detik sebelum mulai terunduh.</p>
    </form>
</x-layouts.app>
