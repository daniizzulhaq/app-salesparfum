<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan penjualan</title>
    <style>
        @page { margin: 32px 36px 44px; }
        body { font-family: Helvetica, sans-serif; font-size: 10px; color: #21352E; }
        h1 { font-size: 20px; margin: 0 0 4px; color: #24634D; }
        h2 { font-size: 13px; margin: 22px 0 6px; }
        p { margin: 0; }
        .muted { color: #78857E; }
        table { width: 100%; border-spacing: 0; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th { text-align: left; border-bottom: 1.5px solid #24634D; padding: 5px 6px; }
        td { border-bottom: 1px solid #E6E1EC; padding: 5px 6px; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .totals { table-layout: auto; }
        .totals td { border: 0; padding: 10px 12px 10px 0; }
        .totals strong { display: block; font-size: 14px; margin-top: 2px; }
        .totals .omzet strong { font-size: 22px; }
        .footer { position: fixed; bottom: -26px; left: 0; right: 0; font-size: 9px; color: #78857E; }
    </style>
</head>
<body>
    <div class="footer">CASINDO, dibuat {{ now()->translatedFormat('j M Y, H:i') }}</div>

    <h1>Laporan penjualan</h1>
    <p class="muted">{{ $report->period->label() }}, {{ $employeeName }}</p>

    <table class="totals">
        <tr>
            <td class="omzet">Omzet<strong>@rupiah($totals['omzet'])</strong></td>
            <td>Transaksi<strong>{{ $totals['count'] }}</strong></td>
            <td>Botol<strong>{{ $totals['bottles'] }}</strong></td>
        </tr>
    </table>

    <h2>Per karyawan</h2>
    <table>
        <thead><tr><th>Karyawan</th><th class="num">Transaksi</th><th class="num">Botol</th><th class="num">Omzet</th></tr></thead>
        @foreach ($employees as $row)
            <tr><td>{{ $row['name'] }}</td><td class="num">{{ $row['count'] }}</td><td class="num">{{ $row['bottles'] }}</td><td class="num">@rupiah($row['omzet'])</td></tr>
        @endforeach
    </table>

    <h2>Per parfum</h2>
    <table>
        <thead><tr><th>Parfum</th><th class="num">Ukuran</th><th class="num">Botol</th><th class="num">Penjualan sebelum diskon</th></tr></thead>
        @forelse ($products as $row)
            <tr><td>{{ $row['name'] }}</td><td class="num">{{ $row['size_ml'] }} ml</td><td class="num">{{ $row['qty'] }}</td><td class="num">@rupiah($row['omzet'])</td></tr>
        @empty
            <tr><td colspan="4">Belum ada penjualan di periode ini.</td></tr>
        @endforelse
    </table>

    @if ($monthly->count() > 1)
        <h2>Per bulan</h2>
        <table>
            <thead><tr><th>Bulan</th><th class="num">Transaksi</th><th class="num">Botol</th><th class="num">Omzet</th></tr></thead>
            @foreach ($monthly as $row)
                <tr><td>{{ $row['date']->translatedFormat('F Y') }}</td><td class="num">{{ $row['count'] }}</td><td class="num">{{ $row['bottles'] }}</td><td class="num">@rupiah($row['omzet'])</td></tr>
            @endforeach
        </table>
    @endif

    <h2>Per hari</h2>
    <table>
        <thead><tr><th>Tanggal</th><th class="num">Transaksi</th><th class="num">Botol</th><th class="num">Omzet</th></tr></thead>
        @foreach ($daily as $row)
            <tr><td>{{ $row['date']->translatedFormat('j M Y') }}</td><td class="num">{{ $row['count'] }}</td><td class="num">{{ $row['bottles'] }}</td><td class="num">@rupiah($row['omzet'])</td></tr>
        @endforeach
    </table>

    <h2>Daftar transaksi</h2>
    @if ($tooMany)
        <p>{{ number_format($totals['count'], 0, ',', '.') }} transaksi terlalu banyak untuk PDF. Unduh Excel untuk melihat daftar lengkapnya, atau pilih periode yang lebih pendek.</p>
    @else
        {{-- Dipecah per 40 baris: satu tabel panjang membuat dompdf lambat dan boros memori. --}}
        @foreach ($sales->chunk(40) as $chunk)
        <table>
            @if ($loop->first)
                <thead><tr><th style="width: 17%">Invoice</th><th style="width: 17%">Waktu</th><th style="width: 14%">Karyawan</th><th style="width: 28%">Parfum</th><th style="width: 11%">Bayar</th><th class="num" style="width: 13%">Total</th></tr></thead>
            @endif
            @foreach ($chunk as $sale)
                <tr>
                    <td style="width: 17%">{{ $sale->invoice_no }}</td>
                    <td style="width: 17%">{{ $sale->sold_at->translatedFormat('j M Y, H:i') }}</td>
                    <td style="width: 14%">{{ $sale->user->name }}</td>
                    <td style="width: 28%">{{ $sale->items->map(fn ($item) => $item->label().' x'.$item->qty)->implode(', ') }}</td>
                    <td style="width: 11%">{{ $sale->payment_method->label() }}</td>
                    <td class="num" style="width: 13%">@rupiah($sale->total)</td>
                </tr>
            @endforeach
        </table>
        @endforeach
    @endif
</body>
</html>
