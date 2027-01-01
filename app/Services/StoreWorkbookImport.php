<?php

namespace App\Services;

use App\Models\Store;
use App\Models\StoreWorkbook;
use App\Support\FieldProducts;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StoreWorkbookImport
{
    public function import(string $path, ?int $year = null, ?string $stockDate = null): array
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($limit > 0 && $limit < 512 * 1024 * 1024) {
            @ini_set('memory_limit', '512M');
        }
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $reader->setReadFilter(new class implements IReadFilter
        {
            public function readCell($columnAddress, $row, $worksheetName = '')
            {
                return ($worksheetName === 'DATA' && in_array($columnAddress, ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H']))
                    || ($worksheetName === 'OMSET' && strlen($columnAddress) <= 2);
            }
        });
        $book = $reader->load($path);
        try {
            $data = $book->getSheetByName('DATA');
            $omset = $book->getSheetByName('OMSET');
            if (! $data || ! $omset || mb_strtoupper(trim((string) $data->getCell('A1')->getValue())) !== 'NOTA') {
                throw ValidationException::withMessages(['file' => 'Gunakan Excel contoh dengan sheet DATA (kolom NOTA, NAMA, ALAMAT) dan OMSET.']);
            }
            $year ??= (int) $omset->getCell('B1')->getValue();
            if ($year < 2000 || $year > 2100) {
                throw ValidationException::withMessages(['file' => 'Tahun laporan di sel OMSET!B1 harus antara 2000 dan 2100.']);
            }
            $stockDate ??= today()->toDateString();
            $effective = CarbonImmutable::parse($stockDate);
            if ((int) $effective->year !== $year) {
                throw ValidationException::withMessages(['stock_date' => 'Tanggal stok awal harus berada pada tahun laporan Excel.']);
            }
            $records = [];
            for ($row = 2; $row <= $data->getHighestDataRow(); $row++) {
                $code = trim((string) $this->value($data, 'A', $row));
                $name = mb_strtoupper(trim((string) $this->value($data, 'B', $row)));
                // The source reserves numbered rows for stores that have not been entered yet.
                if ($name === '') {
                    continue;
                }
                if ($code === '' || $code === '00' || $name === '' || isset($records[$code]) || mb_strlen($code) > 80 || mb_strlen($name) > 160) {
                    throw ValidationException::withMessages(['file' => "DATA baris $row: kode/nama toko kosong, terlalu panjang, atau kode berulang."]);
                }
                $records[$code] = ['note_no' => $code, 'name' => $name];
                foreach (['C' => 'address', 'D' => 'village', 'E' => 'district', 'F' => 'city', 'G' => 'remarks', 'H' => 'coordinates'] as $column => $key) {
                    $records[$code][$key] = trim((string) $this->value($data, $column, $row)) ?: null;
                    if (mb_strlen($records[$code][$key] ?? '') > (in_array($key, ['address', 'remarks']) ? 500 : ($key === 'coordinates' ? 1000 : 100))) {
                        throw ValidationException::withMessages(['file' => "DATA baris $row: isian $key terlalu panjang."]);
                    }
                }
            }
            $balances = [];
            for ($row = 5; $row <= $omset->getHighestDataRow(); $row++) {
                $code = trim((string) $this->value($omset, 'A', $row));
                if ($code === '' || ! isset($records[$code])) {
                    continue;
                }
                if (isset($balances[$code])) {
                    throw ValidationException::withMessages(['file' => "OMSET baris $row: kode toko $code berulang."]);
                }
                $months = [];
                $opening = array_fill_keys(array_keys(FieldProducts::TYPES), 0);
                for ($month = 1; $month <= 12; $month++) {
                    $start = 5 + ($month - 1) * 11;
                    $stocks = [];
                    $present = false;
                    $months[$month] = ['sold' => [], 'omzet' => [], 'interval' => $this->number($omset, 136 + $month, $row)];
                    foreach (array_keys(FieldProducts::TYPES) as $i => $type) {
                        $raw = $this->value($omset, $start + $i * 2, $row);
                        $present = $present || $raw !== null;
                        $stocks[$type] = $this->number($omset, $start + $i * 2, $row);
                        $months[$month]['sold'][$type] = $this->number($omset, $start + $i * 2 + 1, $row);
                        $months[$month]['omzet'][$type] = $this->number($omset, $start + 6 + $i, $row);
                    }
                    if ($present) {
                        $opening = $stocks;
                    }
                }
                $balances[$code] = ['opening_stock' => $opening, 'months' => $months];
            }
            if (! $records) {
                throw ValidationException::withMessages(['file' => 'Sheet DATA belum berisi data toko.']);
            }

            return DB::transaction(function () use ($records, $balances, $year, $stockDate): array {
                $created = $updated = $imported = $skipped = 0;
                foreach ($records as $code => $record) {
                    $store = Store::query()->firstOrNew(['note_no' => (string) $code]);
                    $store->exists ? $updated++ : $created++;
                    $store->fill($record)->save();
                    if (! isset($balances[$code])) {
                        continue;
                    }
                    $balance = StoreWorkbook::query()->firstOrCreate(
                        ['store_id' => $store->id, 'year' => $year],
                        ['stock_date' => $stockDate, ...$balances[$code]],
                    );
                    $balance->wasRecentlyCreated ? $imported++ : $skipped++;
                }

                return compact('created', 'updated', 'imported', 'skipped', 'year');
            });
        } finally {
            $book->disconnectWorksheets();
        }
    }

    private function value(Worksheet $sheet, string|int $column, int $row): mixed
    {
        $cell = $sheet->getCell(is_int($column) ? [$column, $row] : $column.$row);

        // Cached values preserve the user's snapshot, including formulas that refer to December.
        return $cell->isFormula() ? $cell->getOldCalculatedValue() : $cell->getValue();
    }

    private function number(Worksheet $sheet, int $column, int $row): int
    {
        $value = $this->value($sheet, $column, $row);
        if ($value === null || $value === '') {
            return 0;
        }
        if (! is_numeric($value) || (float) $value < 0 || (float) $value != (int) $value) {
            throw ValidationException::withMessages(['file' => "OMSET baris $row: stok, laku, omzet, dan interval harus berupa bilangan bulat tidak negatif."]);
        }

        return (int) $value;
    }
}
