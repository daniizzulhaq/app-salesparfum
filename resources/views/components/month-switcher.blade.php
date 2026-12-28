@props(['month', 'route', 'params' => []])

<div {{ $attributes->class('flex items-center justify-between rounded-2xl bg-white p-1') }}>
    <a href="{{ route($route, [...$params, 'bulan' => $month->subMonth()->format('Y-m')]) }}" aria-label="Bulan sebelumnya" class="flex size-12 items-center justify-center rounded-xl text-plum hover:bg-plum-soft"><x-icon name="chevron-left" /></a>
    <p class="font-display text-lg font-semibold">{{ $month->translatedFormat('F Y') }}</p>
    <a href="{{ route($route, [...$params, 'bulan' => $month->addMonth()->format('Y-m')]) }}" aria-label="Bulan berikutnya" class="flex size-12 items-center justify-center rounded-xl text-plum hover:bg-plum-soft"><x-icon name="chevron-right" /></a>
</div>
