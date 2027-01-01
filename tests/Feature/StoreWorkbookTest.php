<?php

use App\Actions\FieldReports\ReviewFieldReportAction;
use App\Actions\FieldReports\SaveFieldReportAction;
use App\Models\Store;
use App\Models\StoreWorkbook;
use App\Services\StoreLedger;
use App\Services\StoreWorkbookImport;
use App\Support\FieldProducts;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;

function storeWorkbookFixture(bool $duplicate = false): string
{
    Cell::setValueBinder(new DefaultValueBinder);
    $book = new Spreadsheet;
    $data = $book->getActiveSheet()->setTitle('DATA');
    $data->fromArray([
        ['NOTA', 'NAMA', 'ALAMAT', 'KELURAHAN', 'KEC', 'KOTA/KAB'],
        ['0012', 'TOKO BERKAH', 'Jl. Contoh 12', 'Ngijo', 'Karangploso', 'Malang'],
    ]);
    $data->setCellValueExplicit('A2', '0012', DataType::TYPE_STRING);
    $data->setCellValue('A4', 174)->setCellValue('F4', 'MALANG');
    if ($duplicate) {
        $data->setCellValueExplicit('A3', '0012', DataType::TYPE_STRING)->setCellValue('B3', 'DUPLIKAT');
    }
    $omset = $book->createSheet()->setTitle('OMSET');
    $omset->setCellValue('B1', 2027);
    $omset->setCellValueExplicit('A5', '0012', DataType::TYPE_STRING);
    $omset->setCellValue('B5', '=DATA!B2');
    $omset->setCellValue('E5', 0)->setCellValue('G5', 0)->setCellValue('I5', 0);
    $omset->setCellValue('DV5', 25)->setCellValue('DX5', 9)->setCellValue('DZ5', 3);
    $omset->setCellValue('F5', 2)->setCellValue('K5', '=F5*8000')->setCellValue('EG5', 1);
    $path = sys_get_temp_dir().'/casindo-workbook-'.bin2hex(random_bytes(8)).'.xls';
    (new Xls($book))->save($path);
    $book->disconnectWorksheets();

    return $path;
}

function workbookVisitPayload(string $date, int $sold = 4, int $drop = 20, string $type = 'existing'): array
{
    $payload = FieldProducts::emptyPayload();
    $payload['date'] = $date;
    foreach ($payload['stocks'] as &$stock) {
        $stock['initial'] = 100;
    }
    unset($stock);
    $visit = FieldProducts::emptyVisit();
    $visit['store_name'] = 'TOKO BERKAH';
    $visit['note_no'] = '0012';
    $visit['visit_type'] = $type;
    $visit['lines']['R8'] = ['store_qty' => $type === 'new' ? 0 : 25, 'sold' => $sold, 'drop' => $drop, 'bonus' => 1, 'unit_price' => 8000];
    $visit['lines']['SP20'] = ['store_qty' => $type === 'new' ? 0 : 9, 'sold' => 0, 'drop' => 7, 'refill' => $type === 'new' ? 0 : 1, 'unit_price' => 15000];
    $visit['lines']['SP30'] = ['store_qty' => $type === 'new' ? 0 : 3, 'sold' => 0, 'drop' => 2, 'refill' => 0, 'unit_price' => 22000];
    $payload['visits'] = [$visit];

    return [...$payload, 'intent' => 'submit'];
}

it('mengimpor kedua sheet, mempertahankan nol kode, dan mengambil stok terakhir tanpa menimpa saldo saat impor ulang', function () {
    $path = storeWorkbookFixture();
    try {
        $result = app(StoreWorkbookImport::class)->import($path, stockDate: '2027-01-01');
        expect($result)->toMatchArray(['created' => 1, 'imported' => 1, 'year' => 2027]);
        $store = Store::sole();
        expect($store->note_no)->toBe('0012')->and($store->district)->toBe('Karangploso');
        $balance = StoreWorkbook::sole();
        expect($balance->opening_stock)->toBe(['R8' => 25, 'SP20' => 9, 'SP30' => 3])
            ->and($balance->months[1]['sold']['R8'])->toBe(2)
            ->and($balance->months[1]['omzet']['R8'])->toBe(16000);
        $balance->update(['opening_stock' => ['R8' => 17, 'SP20' => 8, 'SP30' => 2]]);
        $result = app(StoreWorkbookImport::class)->import($path, stockDate: '2027-01-01');
        expect($result)->toMatchArray(['created' => 0, 'updated' => 1, 'imported' => 0, 'skipped' => 1]);
        expect(StoreWorkbook::sole()->opening_stock['R8'])->toBe(17)->and(Store::count())->toBe(1);
    } finally {
        unlink($path);
    }
});

it('menolak kode ganda sebelum mengubah data dan menolak tanggal stok di luar tahun workbook', function () {
    $path = storeWorkbookFixture(true);
    try {
        expect(fn () => app(StoreWorkbookImport::class)->import($path, stockDate: '2027-01-01'))->toThrow(ValidationException::class);
        expect(Store::count())->toBe(0)->and(StoreWorkbook::count())->toBe(0);
        expect(fn () => app(StoreWorkbookImport::class)->import($path, stockDate: '2026-12-31'))->toThrow(ValidationException::class);
    } finally {
        unlink($path);
    }
});

it('pencarian satu kolom mengembalikan pilihan kode nama stok dan mengecualikan toko nonaktif', function () {
    $path = storeWorkbookFixture();
    try {
        app(StoreWorkbookImport::class)->import($path, stockDate: '2027-01-01');
        Store::create(['note_no' => '0013', 'name' => 'TOKO BERKAH NONAKTIF', 'is_active' => false]);
        $this->actingAs(karyawan())->getJson('/sales/data-toko?q=BERK&date=2027-01-01')
            ->assertOk()->assertJsonCount(1, 'stores')->assertJsonPath('store', null)
            ->assertJsonPath('stores.0.note_no', '0012')->assertJsonPath('stores.0.stocks', ['R8' => 25, 'SP20' => 9, 'SP30' => 3]);
        $this->getJson('/sales/data-toko?q=0012&date=2027-01-01')->assertJsonPath('store.name', 'TOKO BERKAH')->assertJsonPath('store.stock_known', true);
        $this->get('/sales/laporan/baru')->assertOk()->assertSee('Kode / nama toko')->assertDontSee('placeholder="Kode nota / 00"', false);
    } finally {
        unlink($path);
    }
});

it('stok dan interval hanya berubah setelah persetujuan serta mengikuti tanggal kunjungan walau urutan persetujuan terbalik', function () {
    $this->travelTo(now()->setDate(2027, 12, 31));
    $store = Store::create(['note_no' => '0012', 'name' => 'TOKO BERKAH']);
    StoreWorkbook::create(['store_id' => $store->id, 'year' => 2027, 'stock_date' => '2027-01-01', 'opening_stock' => ['R8' => 25, 'SP20' => 9, 'SP30' => 3], 'months' => []]);
    $seller = karyawan();
    $admin = owner();
    $save = app(SaveFieldReportAction::class);
    $review = app(ReviewFieldReportAction::class);
    $jan = $save->handle($seller, workbookVisitPayload('2027-01-10'));
    $june = $save->handle($seller, workbookVisitPayload('2027-06-10', 5, 12));
    expect(app(StoreLedger::class)->stock($store)['stocks']['R8'])->toBe(25);
    $review->handle($june, $admin, 'approve', null);
    $review->handle($jan, $admin, 'approve', null);
    $revision = $save->handle($seller, workbookVisitPayload('2027-07-10', 3, 99));
    $review->handle($revision, $admin, 'revision', 'Periksa jumlah');
    $new = $save->handle($seller, workbookVisitPayload('2027-08-10', 0, 15, 'new'));
    $review->handle($new, $admin, 'approve', null);
    $row = app(StoreLedger::class)->rows(2027)[$store->id];
    expect($row['months'][1]['interval'])->toBe(1)->and($row['months'][6]['interval'])->toBe(1)
        ->and(array_sum(array_column($row['months'], 'interval')))->toBe(2)
        ->and($row['months'][1]['stock']['R8'])->toBe(21)
        ->and($row['months'][6]['stock']['R8'])->toBe(13)
        ->and($row['stock']['R8'])->toBe(16)
        ->and(app(StoreLedger::class)->stock($store, '2027-01-01')['stocks']['R8'])->toBe(25)
        ->and(app(StoreLedger::class)->stock($store, '2027-02-01')['stocks']['R8'])->toBe(21);
    $next = app(StoreLedger::class)->rows(2028)[$store->id];
    expect(array_sum(array_column($next['months'], 'interval')))->toBe(0)->and($next['stock']['R8'])->toBe(16);
    expect(fn () => $review->handle($jan, $admin, 'approve', null))->toThrow(ValidationException::class);
});

it('mengunduh tepat dua sheet dengan interval Januari Juni total dua, harga aktual dan isolasi omzet antar sales', function () {
    $this->travelTo(now()->setDate(2027, 12, 31));
    $store = Store::create(['note_no' => '0012', 'name' => '=1+1', 'district' => 'Ngijo']);
    $seller = karyawan();
    $other = karyawan();
    $admin = owner();
    foreach ([[$seller, '2027-01-10', 4], [$seller, '2027-06-10', 5], [$other, '2027-06-11', 2]] as [$user, $date, $sold]) {
        $report = app(SaveFieldReportAction::class)->handle($user, workbookVisitPayload($date, $sold));
        app(ReviewFieldReportAction::class)->handle($report, $admin, 'approve', null);
    }
    $this->actingAs($seller);
    $response = $this->get('/sales/data-toko/excel?year=2027')->assertOk()->assertDownload('DATA-TOKO-OMSET-2027.xlsx');
    Cell::setValueBinder(new DefaultValueBinder);
    $book = IOFactory::load($response->baseResponse->getFile()->getPathname());
    try {
        $sheet = $book->getSheetByName('OMSET');
        expect($book->getSheetNames())->toBe(['DATA', 'OMSET'])
            ->and($book->getSheetByName('DATA')->getCell('A2')->getValue())->toBe('0012')
            ->and($sheet->getCell('B5')->getValue())->toBe('=1+1')->and($sheet->getCell('B5')->getDataType())->toBe('s')
            ->and($sheet->getCell('EG5')->getValue())->toBe(1)->and($sheet->getCell('EL5')->getValue())->toBe(1)
            ->and($sheet->getCell('ES5')->getCalculatedValue())->toEqual(2)
            ->and($sheet->getCell('EU5')->getValue())->toBe(72000)
            ->and($sheet->getCell('EZ5')->getValue())->toBe(9);
    } finally {
        $book->disconnectWorksheets();
    }
    $this->actingAs($admin);
    $response = $this->get('/admin/data-toko/excel?year=2027')->assertOk();
    $book = IOFactory::load($response->baseResponse->getFile()->getPathname());
    expect($book->getSheetByName('OMSET')->getCell('ES5')->getCalculatedValue())->toEqual(3)
        ->and($book->getSheetByName('OMSET')->getCell('EU5')->getValue())->toBe(88000);
    $book->disconnectWorksheets();
    $this->get('/admin/data-toko?year=2027')->assertOk()->assertSee('3 kali');
});

it('impor dari halaman admin terlindungi dan memberi stok awal yang sama dengan Excel', function () {
    $path = storeWorkbookFixture();
    try {
        $file = fn () => new UploadedFile($path, 'DATA TOKO.xls', 'application/vnd.ms-excel', null, true);
        $this->actingAs(karyawan())->post('/admin/data-toko/import', ['file' => $file(), 'stock_date' => '2027-01-01'])->assertForbidden();
        $this->actingAs(owner())->post('/admin/data-toko/import', ['file' => $file(), 'stock_date' => '2027-01-01'])->assertSessionHasNoErrors()->assertRedirect('/admin/data-toko');
        expect(Store::count())->toBe(1)->and(StoreWorkbook::sole()->opening_stock['SP30'])->toBe(3);
    } finally {
        if (is_file($path)) {
            unlink($path);
        }
    }
});
