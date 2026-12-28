<?php

namespace App\Exports;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\SalesReport;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class SalesReportExport implements WithMultipleSheets
{
    public function __construct(
        private readonly SalesReport $report,
        private readonly string $employeeName,
    ) {}

    /** @return list<ReportSheet> */
    public function sheets(): array
    {
        $totals = $this->report->totals();

        return [
            new ReportSheet('Ringkasan', ['Keterangan', 'Nilai'], [
                ['Periode', $this->report->period->label()],
                ['Karyawan', $this->employeeName],
                ['Omzet (Rp)', $totals['omzet']],
                ['Jumlah transaksi', $totals['count']],
                ['Botol terjual', $totals['bottles']],
            ], ['B']),
            new ReportSheet(
                'Per hari',
                ['Tanggal', 'Transaksi', 'Botol', 'Omzet (Rp)'],
                $this->report->daily()->values()->map(fn (array $row): array => [
                    $row['date']->translatedFormat('j M Y'), $row['count'], $row['bottles'], $row['omzet'],
                ])->all(),
                ['D'],
            ),
            new ReportSheet(
                'Per bulan',
                ['Bulan', 'Transaksi', 'Botol', 'Omzet (Rp)'],
                $this->report->monthly()->values()->map(fn (array $row): array => [
                    $row['date']->translatedFormat('F Y'), $row['count'], $row['bottles'], $row['omzet'],
                ])->all(),
                ['D'],
            ),
            new ReportSheet(
                'Per karyawan',
                ['Karyawan', 'Transaksi', 'Botol', 'Omzet (Rp)'],
                $this->report->byEmployee()->map(fn (array $row): array => [
                    $row['name'], $row['count'], $row['bottles'], $row['omzet'],
                ])->all(),
                ['D'],
            ),
            new ReportSheet(
                'Per parfum',
                ['Parfum', 'Ukuran (ml)', 'Botol', 'Penjualan sebelum diskon (Rp)'],
                $this->report->byProduct(perSize: true)->map(fn (array $row): array => [
                    $row['name'], $row['size_ml'], $row['qty'], $row['omzet'],
                ])->all(),
                ['D'],
            ),
            new ReportSheet(
                'Transaksi',
                ['Invoice', 'Waktu', 'Karyawan', 'Pembeli', 'No WA', 'Parfum', 'Subtotal (Rp)', 'Diskon (Rp)', 'Total (Rp)', 'Metode', 'Catatan'],
                $this->report->sales()->with(['items', 'user'])->oldest('sold_at')->oldest('id')->lazy()->map(fn (Sale $sale): array => [
                    $sale->invoice_no,
                    $sale->sold_at->translatedFormat('j M Y, H:i'),
                    $sale->user->name,
                    $sale->buyer_name,
                    $sale->buyer_phone,
                    $sale->items->map(fn (SaleItem $item): string => "{$item->label()} x{$item->qty}")->implode('; '),
                    $sale->subtotal,
                    $sale->discount,
                    $sale->total,
                    $sale->payment_method->label(),
                    $sale->note,
                ])->all(),
                ['G', 'H', 'I'],
            ),
        ];
    }
}
