@props(['summary', 'prices', 'print' => false])
@php($running = array_map(fn ($row) => $row['initial'], $summary['types']))
@php($empty = array_fill_keys(array_keys($prices), 0))
<div class="overflow-x-auto">
    <table class="data-table text-xs [&_td]:px-2 [&_th]:px-2 sm:[&_td]:px-5 sm:[&_th]:px-5">
        <thead><tr><th>Toko / nota</th><th class="hidden sm:table-cell">Pergerakan</th>@foreach ($prices as $code => $type)<th class="num text-right">{{ $code }}</th>@endforeach</tr></thead>
        <tbody>
            <tr><td>Stok awal</td><td class="hidden sm:table-cell">Berangkat</td>@foreach ($running as $qty)<td class="num text-right tabular-nums">{{ $qty }}</td>@endforeach</tr>
            @foreach ($summary['visits'] as $visit)
                <tr><td class="max-w-xs break-words">{{ $visit['store_name'] }}@if (($visit['visit_type'] ?? 'existing') === 'new') <span class="text-plum">(Toko baru)</span>@endif @if ($visit['note_no'])<span class="block text-xs text-ink-soft">Nota {{ $visit['note_no'] }}</span>@endif @if (! $print)<span class="block text-[10px] text-ink-soft sm:hidden">Perubahan bawaan</span>@endif</td><td class="hidden sm:table-cell">Perubahan bawaan</td>@foreach ($prices as $code => $type)@php($running[$code] += $visit['lines'][$code]['stock_out'])<td class="num text-right tabular-nums">{{ $visit['lines'][$code]['stock_out'] > 0 ? '+' : '' }}{{ $visit['lines'][$code]['stock_out'] }}</td>@endforeach</tr>
                <tr class="bg-porcelain/50"><td>@if (! $print)<span class="font-semibold sm:hidden">Sisa bawaan</span>@endif</td><td class="hidden font-semibold sm:table-cell">Sisa bawaan</td>@foreach ($running as $qty)<td class="num text-right font-semibold tabular-nums">{{ $qty }}</td>@endforeach</tr>
                <tr><td class="text-xs text-ink-soft">Refill diterima</td><td class="hidden text-xs sm:table-cell">Botol kosong masuk</td>@foreach ($prices as $code => $type)@php($empty[$code] += $code === 'R8' ? 0 : $visit['lines'][$code]['refill'])<td class="num text-right tabular-nums">{{ $code === 'R8' ? '—' : '+'.$visit['lines'][$code]['refill'] }}</td>@endforeach</tr>
                <tr class="bg-porcelain/50"><td class="text-xs">Kosong terkumpul</td><td class="hidden text-xs sm:table-cell">Setelah kunjungan</td>@foreach ($prices as $code => $type)<td class="num text-right font-semibold tabular-nums">{{ $code === 'R8' ? '—' : $empty[$code] }}</td>@endforeach</tr>
            @endforeach
            @foreach (['cash_qty' => 'Penjualan cash', 'full_return' => 'Botol isi balik'] as $key => $label)
                @if (array_sum(array_column($summary['types'], $key)))<tr><td>{{ $label }}</td><td class="hidden sm:table-cell">Keluar</td>@foreach ($prices as $code => $type)<td class="num text-right tabular-nums">{{ -$summary['types'][$code][$key] }}</td>@endforeach</tr>@endif
            @endforeach
            <tr class="total bg-plum-soft font-semibold text-plum"><td>Sisa stok akhir</td><td class="hidden sm:table-cell">Selesai</td>@foreach ($prices as $code => $type)<td class="num text-right tabular-nums">{{ $summary['types'][$code]['remaining'] }}</td>@endforeach</tr>
            <tr class="total bg-plum-soft font-semibold text-plum"><td>Total botol kosong</td><td class="hidden sm:table-cell">Refill SP20 / SP30</td>@foreach ($prices as $code => $type)<td class="num text-right tabular-nums">{{ $code === 'R8' ? '—' : $summary['types'][$code]['empty_return'] }}</td>@endforeach</tr>
        </tbody>
    </table>
</div>
