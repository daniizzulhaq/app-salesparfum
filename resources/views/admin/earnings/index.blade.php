<x-layouts.app title="Insentif">
    <x-page-header title="Insentif" subtitle="Take home pay tiap sales per bulan">
        <x-button variant="secondary" size="sm" icon="sliders-horizontal" :href="route('admin.earnings.scheme')">Atur rate</x-button>
    </x-page-header>

    <x-month-switcher :$month route="admin.earnings.index" class="mb-6 max-w-3xl" />

    @if ($earnings->isEmpty())
        <x-empty-state title="Belum ada karyawan" icon="users">Tambahkan karyawan lebih dulu.</x-empty-state>
    @else
        <x-stat :label="'Total dibayar ke sales, '.$month->translatedFormat('F Y')" :value="\App\Support\Rupiah::format($earnings->sum('total'))" size="lg" />
        <div class="mt-4 flex flex-wrap gap-x-8 gap-y-3">
            <x-stat label="Insentif" :value="\App\Support\Rupiah::format($earnings->sum('commission'))" />
            <x-stat label="Uang makan" :value="\App\Support\Rupiah::format($earnings->sum('meal'))" />
            <x-stat label="Uang bensin" :value="\App\Support\Rupiah::format($earnings->sum('fuel'))" />
            <x-stat label="Produk" :value="\App\Support\Rupiah::format($earnings->sum('product'))" />
            @if ($earnings->sum('bonus') > 0)
                <x-stat :label="'Bonus '.$earnings->first()['bonus_label']" :value="\App\Support\Rupiah::format($earnings->sum('bonus'))" />
            @endif
        </div>
        <p class="mt-4 text-sm text-ink-soft">Angka ini tidak mengurangi omzet.</p>

        <ul class="mt-6 max-w-3xl divide-y divide-ink/10 overflow-hidden rounded-2xl bg-white">
            @foreach ($earnings as $earning)
                <li>
                    <a href="{{ route('admin.earnings.show', ['employee' => $earning['id'], 'bulan' => $month->format('Y-m')]) }}" class="flex min-h-[4.5rem] items-center gap-3 px-4 py-3 -outline-offset-4 transition-colors hover:bg-plum-soft/40 md:px-6">
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold">{{ $earning['name'] }}</span>
                            <span class="block text-sm text-ink-soft">{{ $earning['days'] }} hari masuk, omzet @rupiah($earning['omzet'])</span>
                        </span>
                        <span class="money text-lg font-semibold">@rupiah($earning['total'])</span>
                        <x-icon name="chevron-right" size="size-5" class="text-ink-soft" />
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.app>
