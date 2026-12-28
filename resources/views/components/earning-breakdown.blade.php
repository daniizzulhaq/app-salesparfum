@props(['earning'])

{{-- Rincian THP sebulan; `earning` berasal dari App\Services\Earnings. --}}
@php
    $rows = [
        ['Insentif', 'Dari omzet '.\App\Support\Rupiah::format($earning['omzet']), $earning['commission']],
        ['Uang makan', $earning['days'].' hari masuk', $earning['meal']],
        ['Uang bensin', $earning['days'].' hari masuk', $earning['fuel']],
        ['Produk', $earning['product_count'].' produk', $earning['product']],
    ];

    if ($earning['bonus_label']) {
        $rows[] = ['Bonus '.$earning['bonus_label'], 'Dibayar bulan ini', $earning['bonus']];
    }
@endphp

<div {{ $attributes }}>
    <dl class="divide-y divide-ink/10 border-y border-ink/15">
        @foreach ($rows as [$term, $note, $amount])
            <div class="flex items-center justify-between gap-4 py-3">
                <dt><span class="block font-semibold">{{ $term }}</span><span class="block text-sm text-ink-soft">{{ $note }}</span></dt>
                <dd class="money text-lg font-semibold">@rupiah($amount)</dd>
            </div>
        @endforeach
    </dl>
    <p class="mt-3 text-sm text-ink-soft">Bonus {{ $earning['bonus_running_label'] }} terkumpul @rupiah($earning['bonus_running']), dibayar setelah dua bulan itu selesai.</p>
</div>
