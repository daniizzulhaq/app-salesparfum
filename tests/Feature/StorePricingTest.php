<?php

use App\Exports\ReportSheet;
use App\Models\FieldReport;
use App\Models\Store;
use App\Services\Earnings;
use App\Support\FieldProducts;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;

function revisionPayload(): array
{
    $payload = FieldProducts::emptyPayload();
    foreach (['R8' => 150, 'SP20' => 60, 'SP30' => 24] as $code => $qty) {
        $payload['stocks'][$code]['initial'] = $qty;
    }
    $payload['visits'][0]['store_name'] = 'toko uji harga';
    $payload['visits'][0]['note_no'] = '00';
    $payload['visits'][0]['lines'] = [
        'R8' => ['store_qty' => 20, 'sold' => 10, 'drop' => 20, 'bonus' => 0, 'unit_price' => 8000],
        'SP20' => ['store_qty' => 9, 'sold' => 3, 'drop' => 9, 'refill' => 2, 'unit_price' => 15000],
        'SP30' => ['store_qty' => 9, 'sold' => 2, 'drop' => 9, 'refill' => 1, 'unit_price' => 22000],
    ];

    return [...$payload, 'intent' => 'submit'];
}

function storeInput(array $overrides = []): array
{
    return ['name' => 'ozora cell ngijo', 'note_no' => '0012', 'address' => 'Jl. Raya Ngijo 12', 'village' => 'Ngijo', 'district' => 'Karangploso', 'city' => 'Kabupaten Malang', 'is_active' => '1', ...$overrides];
}

it('admin mengelola data toko lengkap dan kode nota dengan nol di depan', function () {
    $this->actingAs(owner())->get('/admin/data-toko')->assertOk();
    $this->get('/admin/data-toko/create')->assertOk();
    $this->post('/admin/data-toko', storeInput())->assertSessionHasNoErrors()->assertRedirect('/admin/data-toko');
    $store = Store::sole();
    expect($store->name)->toBe('OZORA CELL NGIJO')->and($store->note_no)->toBe('0012');
    $this->get("/admin/data-toko/{$store->id}/edit")->assertOk()->assertSee('OZORA CELL NGIJO');
    $this->put("/admin/data-toko/{$store->id}", storeInput(['name' => 'ozora ngijo baru']))->assertSessionHasNoErrors();
    $this->get('/admin/data-toko?q=Ngijo')->assertOk()->assertSee('OZORA NGIJO BARU');
    $this->post('/admin/data-toko', storeInput())->assertSessionHasErrors('note_no');
    $this->post('/admin/data-toko', storeInput(['note_no' => '00']))->assertSessionHasErrors('note_no');
    $this->post('/admin/data-toko', storeInput(['note_no' => '123', 'district' => '']))->assertSessionHasErrors('district');
});

it('sales mencari kode nota dan tidak dapat mengubah master toko', function () {
    $store = Store::create(storeInput());
    $this->getJson('/sales/data-toko?note_no=0012')->assertUnauthorized();
    $this->actingAs(karyawan())->getJson('/sales/data-toko?note_no=0012')->assertOk()->assertJsonPath('store.id', $store->id)->assertJsonPath('store.name', 'OZORA CELL NGIJO')->assertJsonPath('store.district', 'Karangploso');
    $this->getJson('/sales/data-toko?note_no=00')->assertJsonPath('store', null);
    $this->getJson('/sales/data-toko?note_no=not-found')->assertJsonPath('store', null);
    $this->get('/admin/data-toko')->assertForbidden();
    $this->post('/admin/data-toko', storeInput())->assertForbidden();
    $store->update(['is_active' => false]);
    $this->getJson('/sales/data-toko?note_no=0012')->assertJsonPath('store', null);
});

it('nama dan alamat toko berasal dari kode nota di server serta menjadi snapshot laporan', function () {
    $store = Store::create(storeInput());
    $payload = revisionPayload();
    $payload['visits'][0]['note_no'] = '0012';
    $payload['visits'][0]['store_name'] = 'nama palsu';
    $this->actingAs(karyawan())->post('/sales/laporan', $payload)->assertSessionHasNoErrors();
    $report = FieldReport::sole();
    expect($report->payload['visits'][0]['store_name'])->toBe('OZORA CELL NGIJO')
        ->and($report->payload['visits'][0]['store_location']['district'])->toBe('Karangploso')
        ->and($report->payload['visits'][0]['store_id'])->toBe($store->id);
    $store->update(['name' => 'Nama baru', 'address' => 'Alamat baru']);
    $this->get("/sales/laporan/{$report->id}")->assertSee('OZORA CELL NGIJO')->assertSee('Jl. Raya Ngijo 12')->assertDontSee('Alamat baru');
});

it('kode tidak dikenal ditolak dan kode 00 masuk daftar admin untuk diberi nomor', function () {
    $payload = revisionPayload();
    $payload['visits'][0]['note_no'] = 'XYZ';
    $seller = karyawan();
    $this->actingAs($seller)->post('/sales/laporan', $payload)->assertSessionHasErrors('visits.0.note_no');
    expect(Store::count())->toBe(0);
    $payload['visits'][0]['note_no'] = '00';
    $this->post('/sales/laporan', $payload)->assertSessionHasNoErrors();
    $store = Store::sole();
    expect($store->note_no)->toBeNull()->and($store->name)->toBe('TOKO UJI HARGA');
    $this->actingAs(owner())->get('/admin/data-toko?pending=1')->assertOk()->assertSee('TOKO UJI HARGA');
    $this->put("/admin/data-toko/{$store->id}", storeInput(['name' => $store->name, 'note_no' => '9001']))->assertSessionHasNoErrors();
    $this->actingAs($seller)->getJson('/sales/data-toko?note_no=9001')->assertJsonPath('store.name', 'TOKO UJI HARGA');
    expect(FieldReport::sole()->payload['visits'][0]['note_no'])->toBe('00');
});

it('menolak harga di luar rentang kantor dan harga pecahan', function (string $code, float $price) {
    $payload = revisionPayload();
    $payload['visits'][0]['lines'][$code]['unit_price'] = $price;
    $this->actingAs(karyawan())->post('/sales/laporan', $payload)->assertSessionHasErrors("visits.0.lines.$code.unit_price");
    expect(FieldReport::count())->toBe(0)->and(Store::count())->toBe(0);
})->with([['R8', 6999], ['R8', 8001], ['SP20', 11999], ['SP20', 15001], ['SP30', 19999], ['SP30', 22001], ['R8', 7500.5]]);

it('harga per toko memengaruhi omzet setoran rekap insentif dan rumus Excel', function () {
    $seller = karyawan();
    $payload = revisionPayload();
    $second = $payload['visits'][0];
    $second['store_name'] = 'toko harga kantor';
    foreach (FieldProducts::TYPES as $code => $type) {
        $second['lines'][$code]['unit_price'] = $type['price'];
        if ($code !== 'R8') {
            $second['lines'][$code]['refill'] = 0;
        }
    }
    $payload['visits'][] = $second;
    $this->actingAs($seller)->post('/sales/laporan', $payload)->assertSessionHasNoErrors();
    $report = FieldReport::sole();
    // Toko pertama 169.000, toko kedua 146.000; 3 botol kosong = potongan 6.000.
    expect($report->summary['omzet'])->toBe(315000)->and($report->summary['settlement'])->toBe(309000);
    Cell::setValueBinder(new ReportSheet('Uji binder ekspor rekap', [], [], []));
    try {
        $response = $this->get("/sales/laporan/{$report->id}/excel")->assertOk();
    } finally {
        Cell::setValueBinder(new DefaultValueBinder);
    }
    $book = IOFactory::load($response->baseResponse->getFile()->getPathname());
    $sheet = $book->getActiveSheet();
    expect($sheet->getCell('D6')->getCalculatedValue())->toEqual(315000)
        ->and($sheet->getCell('D7')->getCalculatedValue())->toEqual(315000)
        ->and($sheet->getCell('N9')->getCalculatedValue())->toEqual(309000)
        ->and($sheet->getCell('B22')->getCalculatedValue())->toEqual(169000)
        ->and($sheet->getCell('F22')->getCalculatedValue())->toEqual(146000)
        ->and($book->getSheetByName('HARGA TITIP TOKO')->getCell('F8')->getCalculatedValue())->toEqual(315000);
    $this->get("/sales/laporan/{$report->id}/pdf")->assertOk();
    $this->actingAs(owner())->post("/admin/laporan-sales/{$report->id}/periksa", ['decision' => 'approve'])->assertSessionHasNoErrors();
    $report->refresh();
    expect($report->sale->items()->sum('subtotal'))->toEqual(315000)
        ->and($report->sale->items()->where('size_ml', 8)->orderBy('price')->pluck('price')->all())->toBe([7000, 8000]);
    $earning = (new Earnings)->forMonth($report->report_date->startOfMonth(), $seller->id)->get($seller->id);
    expect($earning['omzet'])->toBe(315000)->and($earning['commission'])->toBe(6300);
    $book->disconnectWorksheets();
});

it('refill tercatat per kunjungan dan terkumpul terpisah dari botol isi', function () {
    $payload = revisionPayload();
    $this->actingAs(karyawan())->post('/sales/laporan', $payload)->assertSessionHasNoErrors();
    $report = FieldReport::sole();
    expect($report->summary['visits'][0]['lines']['SP20']['empty_stock'])->toBe(2)
        ->and($report->summary['visits'][0]['lines']['SP30']['empty_stock'])->toBe(1)
        ->and(array_column($report->summary['types'], 'remaining'))->toBe([140, 57, 22]);
    $this->get("/sales/laporan/{$report->id}")->assertOk()->assertSee('Refill diterima')->assertSee('Kosong terkumpul')->assertSee('Total botol kosong');
});

it('draf kosong dengan harga bawaan tidak membuat toko kosong', function () {
    $payload = FieldProducts::emptyPayload();
    foreach (FieldProducts::TYPES as $code => $type) {
        $payload['visits'][0]['lines'][$code]['unit_price'] = $type['price'];
    }
    $this->actingAs(karyawan())->post('/sales/laporan', [...$payload, 'intent' => 'save'])->assertSessionHasNoErrors();
    expect(FieldReport::sole()->payload['visits'])->toBe([])->and(Store::count())->toBe(0);
});
