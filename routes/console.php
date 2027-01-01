<?php

use App\Services\StoreWorkbookImport;
use Illuminate\Support\Facades\Artisan;

Artisan::command('stores:import-excel {file} {--stock-date=} {--year=}', function (StoreWorkbookImport $import) {
    $result = $import->import($this->argument('file'), $this->option('year') ? (int) $this->option('year') : null, $this->option('stock-date'));
    $this->info(json_encode($result, JSON_UNESCAPED_UNICODE));
})->purpose('Impor master DATA dan stok awal OMSET; impor ulang mempertahankan saldo yang sudah ada.');
