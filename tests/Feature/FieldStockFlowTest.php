<?php

use App\Models\FieldReport;
use App\Models\Sale;
use App\Models\Store;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;

function doniStockPayload(): array
{
    $data = json_decode(file_get_contents(__DIR__.'/../Fixtures/doni-stock.json'), true, flags: JSON_THROW_ON_ERROR);
    foreach ($data['visits'] as $visit) {
        if ($visit['note_no']) {
            Store::query()->firstOrCreate(['note_no' => $visit['note_no']], ['name' => $visit['store_name']]);
        }
    }

    return [
        ...$data,
        'date' => today()->toDateString(), 'intent' => 'submit',
    ];
}

it('mencocokkan stok Doni per kunjungan dengan manual, web, dan Excel', function () {
    $this->actingAs(karyawan())->post('/sales/laporan', doniStockPayload())->assertSessionHasNoErrors()->assertRedirect();
    $report = FieldReport::sole();
    $expected = [[150, 56, 24], [150, 53, 24], [143, 50, 24], [143, 50, 20], [139, 45, 20], [139, 42, 20], [139, 38, 20], [126, 38, 20], [126, 31, 20], [101, 31, 11], [76, 31, 2]];
    foreach ($report->summary['visits'] as $i => $visit) {
        expect(array_column($visit['lines'], 'sales_stock'))->toBe($expected[$i]);
    }
    expect(array_column($report->summary['types'], 'remaining'))->toBe([76, 31, 2])
        ->and($report->summary['omzet'])->toBe(596000)
        ->and($report->summary['settlement'])->toBe(588000)
        ->and($report->summary['visits'][9]['value'])->toBe(0)
        ->and($report->summary['visits'][10]['value'])->toBe(0)
        ->and($report->payload['visits'][9]['visit_type'])->toBe('new');
    $this->get("/sales/laporan/{$report->id}")->assertOk()->assertSee('Perjalanan stok sales')->assertSee('OZORA CELL NGIJO')->assertSee('(Toko baru)');
    $this->get("/sales/laporan/{$report->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
    $response = $this->get("/sales/laporan/{$report->id}/excel")->assertOk();
    Cell::setValueBinder(new DefaultValueBinder);
    $book = IOFactory::load($response->baseResponse->getFile()->getPathname());
    $sheet = $book->getActiveSheet();
    expect($sheet->getCell('F10')->getCalculatedValue())->toEqual(76)
        ->and($sheet->getCell('F11')->getCalculatedValue())->toEqual(31)
        ->and($sheet->getCell('F12')->getCalculatedValue())->toEqual(2)
        ->and($sheet->getCell('D6')->getCalculatedValue())->toEqual(596000)
        ->and($sheet->getCell('N9')->getCalculatedValue())->toEqual(588000)
        ->and($sheet->getCell('R23')->getValue())->toBe('00 · OZORA CELL NGIJO (BARU)')
        ->and($sheet->getCell('B33')->getValue())->toBe('00 · OZORA KARANGPLOSO (BARU)');
    $book->disconnectWorksheets();
});

it('menyimpan jenis kunjungan saat draf dibuka dan diperbaiki', function () {
    $this->actingAs(karyawan())->post('/sales/laporan', [...doniStockPayload(), 'intent' => 'save'])->assertSessionHasNoErrors();
    $report = FieldReport::sole();
    $this->get("/sales/laporan/{$report->id}/ubah")->assertOk()->assertSee('Jenis kunjungan')->assertSee('Perjalanan stok sales');
    $this->put("/sales/laporan/{$report->id}", doniStockPayload())->assertSessionHasNoErrors()->assertRedirect();
    expect($report->fresh()->summary['types']['R8']['remaining'])->toBe(76)
        ->and($report->fresh()->payload['visits'][10]['visit_type'])->toBe('new');
});

it('menolak titipan sebelumnya dan barang laku pada kunjungan toko baru', function (string $key) {
    $payload = doniStockPayload();
    $payload['visits'][9]['lines']['R8'][$key] = 1;
    $this->actingAs(karyawan())->post('/sales/laporan', $payload)->assertSessionHasErrors("visits.9.lines.R8.$key");
    expect(FieldReport::count())->toBe(0);
})->with(['store_qty', 'sold']);

it('menolak jenis kunjungan yang tidak dikenal', function () {
    $payload = doniStockPayload();
    $payload['visits'][0]['visit_type'] = 'other';
    $this->actingAs(karyawan())->post('/sales/laporan', $payload)->assertSessionHasErrors('visits.0.visit_type');
});

it('menolak pengiriman saat stok habis di tengah perjalanan walaupun akhirnya positif', function () {
    $payload = doniStockPayload();
    $payload['stocks']['R8']['initial'] = 1;
    $payload['visits'] = [$payload['visits'][9], $payload['visits'][0]];
    $payload['visits'][1]['lines']['R8'] = ['store_qty' => 50, 'sold' => 0, 'drop' => 0, 'bonus' => 0];
    $this->actingAs(karyawan())->post('/sales/laporan', $payload)->assertSessionHasErrors('visits.0.lines.R8.drop');
    expect(FieldReport::count())->toBe(0);
});

it('menerima laporan hanya titip toko baru tanpa mencatat penjualan saat disetujui', function () {
    $payload = doniStockPayload();
    $payload['visits'] = array_slice($payload['visits'], 9);
    $this->actingAs(karyawan())->post('/sales/laporan', $payload)->assertSessionHasNoErrors();
    $report = FieldReport::sole();
    expect($report->summary['omzet'])->toBe(0)
        ->and($report->summary['settlement'])->toBe(0)
        ->and(array_column($report->summary['types'], 'remaining'))->toBe([100, 60, 6]);
    $this->actingAs(owner())->post("/admin/laporan-sales/{$report->id}/periksa", ['decision' => 'approve'])->assertRedirect();
    expect($report->fresh()->status)->toBe('approved')->and(Sale::count())->toBe(0);
});
