<?php

namespace App\Actions\FieldReports;

use App\Models\FieldReport;
use App\Models\Store;
use App\Models\User;
use App\Services\FieldReportCalculator;
use App\Support\FieldProducts;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveFieldReportAction
{
    public function __construct(private readonly FieldReportCalculator $calculator) {}

    public function handle(User $user, array $data, ?FieldReport $report = null): FieldReport
    {
        return DB::transaction(function () use ($user, $data, $report): FieldReport {
            if ($report) {
                $report = FieldReport::query()->lockForUpdate()->findOrFail($report->id);
                abort_unless($report->user_id === $user->id && $report->editable(), 403);
            } else {
                User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                if (FieldReport::query()->where('user_id', $user->id)->whereDate('report_date', $data['date'])->exists()) {
                    throw ValidationException::withMessages(['date' => 'Sudah ada laporan untuk tanggal ini. Buka laporan tersebut untuk melanjutkan.']);
                }
                $report = new FieldReport(['user_id' => $user->id, 'prices' => FieldProducts::prices(), 'bottle_credit_rate' => FieldProducts::BOTTLE_CREDIT]);
            }
            $stocks = [];
            foreach (array_keys(FieldProducts::TYPES) as $code) {
                $stocks[$code] = array_map('intval', $data['stocks'][$code]);
            }
            $visits = array_map(function (array $visit) use ($report): array {
                $note = mb_strtoupper(trim($visit['note_no'] ?? '')) ?: '00';
                $name = mb_strtoupper(trim($visit['store_name']));
                $store = $note !== '00' ? Store::query()->where('is_active', true)->where('note_no', $note)->first() : null;
                if (! $store && $note !== '00') {
                    throw ValidationException::withMessages(['visits' => 'Kode nota '.$note.' tidak ditemukan. Gunakan kode 00 untuk toko yang belum terdaftar.']);
                }
                if (! $store) {
                    $store = isset($visit['store_id']) ? Store::query()->whereKey($visit['store_id'])->where('name', $name)->first() : null;
                    $store ??= Store::query()->firstOrCreate(['name' => $name, 'note_no' => null], ['is_active' => true]);
                }
                $lines = [];
                foreach ($report->prices as $code => $price) {
                    $lines[$code] = ['unit_price' => $price['price'], ...array_map('intval', $visit['lines'][$code])];
                }

                return [
                    'store_name' => $store->name, 'note_no' => $note, 'store_id' => $store->id,
                    'store_location' => $store->location(),
                    'visit_type' => $visit['visit_type'] ?? 'existing',
                    'lines' => $lines,
                ];
            }, $data['visits']);
            $payload = FieldProducts::normalizePayload(['date' => $data['date'], 'stocks' => $stocks, 'visits' => $visits, 'memo' => $data['memo'] ?? '']);
            $summary = $this->calculator->calculate($payload, $report->prices, $report->bottle_credit_rate);
            if ($data['intent'] === 'submit') {
                if (! count($visits) && ! array_sum(array_column($stocks, 'cash_qty'))) {
                    throw ValidationException::withMessages(['visits' => 'Isi minimal satu kunjungan toko atau penjualan cash.']);
                }
                foreach ($summary['types'] as $code => $row) {
                    if ($row['remaining'] < 0) {
                        throw ValidationException::withMessages(["stocks.$code.initial" => "Stok $code tidak cukup. Periksa stok awal, titipan baru, bonus, penjualan cash, dan botol isi yang dikembalikan."]);
                    }
                }
                foreach ($summary['visits'] as $index => $visit) {
                    foreach ($visit['lines'] as $code => $line) {
                        if ($line['sales_stock'] < 0) {
                            throw ValidationException::withMessages(["visits.$index.lines.$code.drop" => 'Kunjungan '.($index + 1).": stok bawaan $code tidak cukup. Periksa stok awal, urutan kunjungan, dan jumlah titipan setelah kunjungan."]);
                        }
                    }
                }
                if ($summary['settlement'] < 0) {
                    throw ValidationException::withMessages(['stocks' => 'Nilai tukar botol melebihi penjualan. Periksa kembali jumlah botol kosong.']);
                }
            }
            $report->fill([
                'report_date' => $data['date'], 'format_version' => FieldProducts::FORMAT_VERSION, 'payload' => $payload, 'summary' => $summary,
                'status' => $data['intent'] === 'submit' ? 'submitted' : ($report->status === 'revision' ? 'revision' : 'draft'),
                'submitted_at' => $data['intent'] === 'submit' ? now() : null,
            ])->save();

            return $report;
        }, attempts: 3);
    }
}
