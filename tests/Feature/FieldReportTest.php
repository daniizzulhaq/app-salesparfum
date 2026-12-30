<?php

use App\Actions\FieldReports\SaveFieldReportAction;
use App\Models\FieldReport;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Store;
use App\Models\User;
use App\Services\FieldReportCalculator;
use App\Services\FieldReportExcel;
use App\Support\FieldProducts;
use Database\Seeders\EmployeeSeeder;
use Database\Seeders\ExampleFieldReportSeeder;
use Database\Seeders\ProductSeeder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;

function fieldPayload(array $overrides = []): array
{
    Store::query()->firstOrCreate(['note_no' => 'SO-001'], ['name' => 'TOKO CONTOH']);
    $payload = FieldProducts::emptyPayload();
    foreach (['R8' => 125, 'SP20' => 48, 'SP30' => 24] as $code => $qty) {
        $payload['stocks'][$code]['initial'] = $qty;
    }
    $payload['stocks']['R8']['cash_qty'] = 2;
    $payload['stocks']['SP20']['cash_qty'] = 1;
    $payload['visits'][0] = [
        'store_name' => 'Toko Contoh', 'note_no' => 'SO-001',
        'lines' => [
            'R8' => ['store_qty' => 10, 'sold' => 4, 'drop' => 8, 'bonus' => 1, 'refill' => 0],
            'SP20' => ['store_qty' => 6, 'sold' => 2, 'drop' => 5, 'bonus' => 0, 'refill' => 1],
            'SP30' => ['store_qty' => 4, 'sold' => 1, 'drop' => 4, 'bonus' => 0, 'refill' => 0],
        ],
    ];

    return [...$payload, 'intent' => 'submit', ...$overrides];
}

it('menyimpan draf stok sebelum kunjungan dan menerima laporan cash tanpa toko', function () {
    $seller = karyawan();
    $this->actingAs($seller);
    $payload = FieldProducts::emptyPayload();
    $payload['stocks']['R8']['initial'] = 5;
    $this->post('/sales/laporan', [...$payload, 'intent' => 'save'])->assertRedirect();
    $report = FieldReport::sole();
    expect($report->status)->toBe('draft')->and($report->payload['visits'])->toBe([]);
    unset($payload['visits']);
    $payload['stocks']['R8']['cash_qty'] = 2;
    $this->put('/sales/laporan/'.$report->id, [...$payload, 'intent' => 'submit'])->assertRedirect();
    expect($report->fresh()->status)->toBe('submitted')
        ->and($report->fresh()->summary['settlement'])->toBe(10000)
        ->and($report->fresh()->summary['stores'])->toBe(0);
});

it('menghitung titip jual sesuai rumus Excel dan menunggu owner sebelum masuk omzet', function () {
    $seller = karyawan();
    $this->actingAs($seller)->post('/sales/laporan', fieldPayload())->assertRedirect();
    $report = FieldReport::sole();
    expect($report->status)->toBe('submitted')
        ->and($report->summary['omzet'])->toBe(72000)
        ->and($report->summary['value'])->toBe(72000)
        ->and($report->summary['cash'])->toBe(20000)
        ->and($report->summary['bottle_credit'])->toBe(2000)
        ->and($report->summary['settlement'])->toBe(90000)
        ->and($report->summary['types']['R8']['end_stock'])->toBe(120)
        ->and($report->summary['types']['R8']['stock_out'])->toBe(-3)
        ->and($report->summary['bottles'])->toBe(10)
        ->and(Sale::count())->toBe(0);
    $this->get('/sales/laporan/'.$report->id)->assertOk()->assertSee('TOKO CONTOH');
});

it('meminta revisi, memperbaiki, mengajukan ulang, dan menyetujui satu kali tanpa transaksi ganda', function () {
    $seller = karyawan();
    $owner = owner();
    $report = app(SaveFieldReportAction::class)->handle($seller, fieldPayload());
    $this->actingAs($owner)->post("/admin/laporan-sales/{$report->id}/periksa", ['decision' => 'revision'])->assertSessionHasErrors('review_note');
    $this->post("/admin/laporan-sales/{$report->id}/periksa", ['decision' => 'revision', 'review_note' => 'Periksa nota toko'])->assertRedirect();
    expect($report->fresh()->status)->toBe('revision');
    $this->actingAs($seller)->put("/sales/laporan/{$report->id}", fieldPayload())->assertRedirect();
    $this->actingAs($owner)->post("/admin/laporan-sales/{$report->id}/periksa", ['decision' => 'approve'])->assertRedirect();
    $report->refresh();
    expect($report->status)->toBe('approved')->and(Sale::count())->toBe(1)
        ->and($report->sale->total)->toBe(92000)->and((int) $report->sale->items()->sum('qty'))->toBe(10);
    $this->post("/admin/laporan-sales/{$report->id}/periksa", ['decision' => 'approve'])->assertForbidden();
    expect(Sale::count())->toBe(1);
    $this->actingAs($seller)->put("/sales/laporan/{$report->id}", fieldPayload())->assertForbidden();
    $this->actingAs($owner)->delete('/admin/transaksi/'.$report->sale_id)->assertForbidden();
});

it('membatasi laporan ke pemilik dan menolak pemeriksaan oleh sesama sales', function () {
    $seller = karyawan();
    $other = karyawan();
    $report = app(SaveFieldReportAction::class)->handle($seller, fieldPayload(['intent' => 'save']));
    $this->actingAs($other)->get("/sales/laporan/{$report->id}")->assertForbidden();
    $this->get("/sales/laporan/{$report->id}/excel")->assertForbidden();
    $this->put("/sales/laporan/{$report->id}", fieldPayload())->assertForbidden();
    $this->post("/admin/laporan-sales/{$report->id}/periksa", ['decision' => 'approve'])->assertForbidden();
    $this->get('/sales/laporan?user_id='.$seller->id)->assertOk()->assertDontSee('TOKO CONTOH');
});

it('menolak stok laku berlebih, sisa negatif, tanggal ganda, dan angka pecahan', function () {
    $seller = karyawan();
    $payload = fieldPayload();
    $this->actingAs($seller);
    $bad = $payload;
    $bad['intent'] = 'save';
    $bad['visits'][0]['store_name'] = '';
    $bad['visits'][0]['note_no'] = '';
    $bad['visits'][0]['lines'] = 'invalid';
    $this->post('/sales/laporan', $bad)->assertSessionHasErrors('visits.0.lines');
    $bad = $payload;
    $bad['visits'][0]['lines']['R8']['sold'] = 11;
    $this->post('/sales/laporan', $bad)->assertSessionHasErrors('visits.0.lines.R8.sold');
    $bad = $payload;
    $bad['stocks']['R8']['initial'] = 0;
    $this->post('/sales/laporan', $bad)->assertSessionHasErrors('stocks.R8.initial');
    $bad = $payload;
    $bad['stocks']['R8']['initial'] = 1.5;
    $this->post('/sales/laporan', $bad)->assertSessionHasErrors('stocks.R8.initial');
    $this->post('/sales/laporan', $payload)->assertRedirect();
    $this->post('/sales/laporan', $payload)->assertSessionHasErrors('date');
    expect(FieldReport::count())->toBe(1);
});

it('mengekspor worksheet asli MASTER SO dengan rumus, format, dan teks pengguna yang aman', function () {
    $seller = karyawan(['name' => 'Sales Excel']);
    $payload = fieldPayload();
    $payload['visits'][0]['store_name'] = '=1+1';
    $payload['visits'][0]['note_no'] = '';
    $report = app(SaveFieldReportAction::class)->handle($seller, $payload);
    $this->actingAs($seller);
    $response = $this->get("/sales/laporan/{$report->id}/excel")->assertOk()->assertDownload();
    Cell::setValueBinder(new DefaultValueBinder);
    $book = IOFactory::load($response->baseResponse->getFile()->getPathname());
    $sheet = $book->getActiveSheet();
    expect($book->getSheetNames())->toBe(['MASTER SO'])
        ->and($sheet->getHighestColumn())->toBe('T')
        ->and($sheet->getCell('E3')->getValue())->toBe('Sales Excel')
        ->and($sheet->getCell('B10')->getValue())->toEqual(125)
        ->and($sheet->getCell('B16')->getValue())->toEqual(4)
        ->and($sheet->getCell('D6')->getCalculatedValue())->toEqual(72000)
        ->and($sheet->getCell('N5')->getCalculatedValue())->toEqual(20000)
        ->and($sheet->getCell('P8')->getCalculatedValue())->toEqual(2000)
        ->and($sheet->getCell('N9')->getCalculatedValue())->toEqual(90000)
        ->and($sheet->getCell('F10')->getCalculatedValue())->toEqual(120)
        ->and($sheet->getCell('B13')->getDataType())->toBe('s')
        ->and($sheet->getCell('B13')->getValue())->toBe('00 · =1+1')
        ->and($sheet->getCell('A13')->getValue())->toBe('NOTA/TOKO')
        ->and($sheet->getMergeCells())->toHaveKey('B13:D13');
    $this->get("/sales/laporan/{$report->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
});

it('mempertahankan harga laporan lama saat harga jenis diubah owner', function () {
    $seller = karyawan();
    $report = app(SaveFieldReportAction::class)->handle($seller, fieldPayload(['intent' => 'save']));
    $this->seed(ProductSeeder::class);
    Product::where('field_code', 'R8')->firstOrFail()->variants()->update(['price' => 99000]);
    $this->actingAs($seller)->put("/sales/laporan/{$report->id}", fieldPayload())->assertRedirect();
    expect($report->fresh()->summary['omzet'])->toBe(72000);

    $newReport = app(SaveFieldReportAction::class)->handle($seller, fieldPayload(['date' => today()->subDay()->toDateString()]));
    $path = app(FieldReportExcel::class)->save($newReport->load(['user', 'reviewer']));
    Cell::setValueBinder(new DefaultValueBinder);
    $sheet = IOFactory::load($path)->getActiveSheet();
    expect($newReport->summary['omzet'])->toBe(440000)
        ->and($sheet->getCell('D6')->getCalculatedValue())->toEqual(440000)
        ->and($sheet->getCell('D7')->getCalculatedValue())->toEqual(440000)
        ->and($sheet->getCell('N9')->getCalculatedValue())->toEqual(458000);
});

it('menyediakan satu contoh kemarin dan formulir kosong untuk laporan hari ini', function () {
    $this->seed([ProductSeeder::class, EmployeeSeeder::class, ExampleFieldReportSeeder::class]);
    $report = FieldReport::sole();
    expect($report->report_date->toDateString())->toBe(today()->subDay()->toDateString())
        ->and($report->format_version)->toBe(2027);
    $seller = User::where('username', 'sales')->firstOrFail();
    $this->actingAs($seller)->get('/sales/laporan/baru')->assertOk()->assertSee('Laporan harian sales lapangan');
});

function masterSo2027Payload(): array
{
    $payload = FieldProducts::emptyPayload();
    foreach (['R8' => 150, 'SP20' => 36, 'SP30' => 24] as $code => $qty) {
        $payload['stocks'][$code]['initial'] = $qty;
    }
    $first = FieldProducts::emptyVisit();
    $first['store_name'] = '01. TOKO ABC';
    $first['lines']['R8'] = ['store_qty' => 25, 'sold' => 10, 'drop' => 25, 'bonus' => 1];
    $second = FieldProducts::emptyVisit();
    $second['store_name'] = '4. TOKO DEF';
    $second['lines']['SP20'] = ['store_qty' => 9, 'sold' => 7, 'drop' => 12, 'refill' => 1];
    $payload['visits'] = [$first, $second];

    return [...$payload, 'intent' => 'submit'];
}

it('mengikuti angka contoh MASTER SO 2027 dan meniadakan seluruh sel hitam', function () {
    $seller = karyawan();
    $this->actingAs($seller)->post('/sales/laporan', masterSo2027Payload())->assertRedirect();
    $report = FieldReport::sole();
    expect($report->format_version)->toBe(2027)
        ->and($report->summary['omzet'])->toBe(154000)
        ->and($report->summary['settlement'])->toBe(152000)
        ->and($report->summary['types']['R8']['stock_in'])->toBe(15)
        ->and($report->summary['types']['R8']['stock_out'])->toBe(-11)
        ->and($report->summary['types']['R8']['end_stock'])->toBe(139)
        ->and($report->summary['types']['SP20']['stock_in'])->toBe(2)
        ->and($report->summary['types']['SP20']['stock_out'])->toBe(-10)
        ->and($report->summary['types']['SP20']['end_stock'])->toBe(26)
        ->and($report->summary['types']['SP30']['end_stock'])->toBe(24)
        ->and($report->summary['types']['R8']['bonus'])->toBe(1)
        ->and($report->summary['types']['R8']['empty_return'])->toBe(0)
        ->and($report->payload['visits'][0]['lines']['SP20'])->not->toHaveKey('bonus')
        ->and($report->payload['visits'][0]['lines']['R8'])->not->toHaveKey('refill')
        ->and($report->payload['stocks']['R8'])->not->toHaveKey('empty_return');
    $form = $this->get('/sales/laporan/baru?new_date=1')->assertOk();
    $form->assertSee('Bonus hanya R8')->assertSee('Refill hanya SP20/SP30')
        ->assertDontSee('visit.lines.SP20.bonus', false)
        ->assertDontSee('visit.lines.SP30.bonus', false)
        ->assertDontSee('visit.lines.R8.refill', false)
        ->assertDontSee('name="stocks[R8][empty_return]"', false);
});

it('menolak input bonus spray, refill R8, dan botol kosong manual', function (string $path) {
    $payload = masterSo2027Payload();
    data_set($payload, $path, 1);
    $this->actingAs(karyawan())->post('/sales/laporan', $payload)->assertSessionHasErrors($path);
    expect(FieldReport::count())->toBe(0);
})->with([
    'visits.0.lines.SP20.bonus',
    'visits.0.lines.SP30.bonus',
    'visits.0.lines.R8.refill',
    'stocks.R8.empty_return',
    'stocks.SP20.empty_return',
]);

it('menghitung kunjungan ke-30 pada seluruh ringkasan web dan Excel', function () {
    $seller = karyawan();
    $payload = masterSo2027Payload();
    while (count($payload['visits']) < 30) {
        $visit = FieldProducts::emptyVisit();
        $visit['store_name'] = 'Toko '.(count($payload['visits']) + 1);
        $payload['visits'][] = $visit;
    }
    $payload['visits'][29]['lines']['SP30'] = ['store_qty' => 3, 'sold' => 2, 'drop' => 4, 'refill' => 0];
    $this->actingAs($seller)->post('/sales/laporan', $payload)->assertRedirect();
    $report = FieldReport::sole();
    expect($report->summary['stores'])->toBe(30)
        ->and($report->summary['omzet'])->toBe(194000)
        ->and($report->summary['settlement'])->toBe(192000)
        ->and($report->summary['types']['SP30']['end_stock'])->toBe(21);
    $response = $this->get('/sales/laporan/'.$report->id.'/excel')->assertOk();
    Cell::setValueBinder(new DefaultValueBinder);
    $book = IOFactory::load($response->baseResponse->getFile()->getPathname());
    $sheet = $book->getActiveSheet();
    expect($sheet->getHighestDataRow())->toBe(72)
        ->and($sheet->getCell('D6')->getCalculatedValue())->toEqual(194000)
        ->and($sheet->getCell('D7')->getCalculatedValue())->toEqual(194000)
        ->and($sheet->getCell('N9')->getCalculatedValue())->toEqual(192000)
        ->and($sheet->getCell('F12')->getCalculatedValue())->toEqual(21)
        ->and($sheet->getCell('R63')->getValue())->toBe('00 · TOKO 30')
        ->and($sheet->getCell('R72')->getCalculatedValue())->toEqual(40000);
    foreach (['C19', 'D19', 'B20', 'H10', 'S69', 'T69', 'R70'] as $coord) {
        expect($sheet->getCell($coord)->getValue())->toBeNull()
            ->and($sheet->getStyle($coord)->getFill()->getFillType())->toBe('solid')
            ->and($sheet->getStyle($coord)->getFill()->getStartColor()->getARGB())->toBe('FF000000');
    }
    $this->get('/sales/laporan/'.$report->id.'/pdf')->assertOk();
    $payload['date'] = today()->subDay()->toDateString();
    $payload['visits'][] = $payload['visits'][0];
    $this->post('/sales/laporan', $payload)->assertSessionHasErrors('visits');
});

it('menjaga workbook laporan 2026 dan potongan botolnya tetap sama', function () {
    $seller = karyawan();
    $payload = fieldPayload();
    $payload['stocks']['R8']['empty_return'] = 1;
    $report = FieldReport::create([
        'user_id' => $seller->id, 'report_date' => $payload['date'], 'status' => 'approved', 'format_version' => 2026,
        'payload' => $payload, 'prices' => FieldProducts::TYPES,
        'bottle_credit_rate' => 2000,
        'summary' => app(FieldReportCalculator::class)->calculate($payload, FieldProducts::TYPES, 2000, 2026),
    ]);
    $response = $this->actingAs($seller)->get('/sales/laporan/'.$report->id.'/excel')->assertOk();
    Cell::setValueBinder(new DefaultValueBinder);
    $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet();
    expect($sheet->getPageSetup()->getPrintArea())->toBe('A1:T52')
        ->and($sheet->getCell('H10')->getValue())->toEqual(1)
        ->and($sheet->getCell('N9')->getCalculatedValue())->toEqual(88000)
        ->and($sheet->getMergeCells())->toHaveKey('A13:D13');
});

it('mengakumulasi bonus R8 hanya dari laporan disetujui sampai tanggal laporan pada tahun yang sama', function () {
    $seller = karyawan();
    $other = karyawan();
    $base = masterSo2027Payload();
    $make = function ($user, string $date, string $status, int $bonus) use ($base) {
        $data = $base;
        $data['date'] = $date;
        $data['visits'][0]['lines']['R8']['bonus'] = $bonus;
        $report = app(SaveFieldReportAction::class)->handle($user, $data);
        $report->update(['status' => $status]);

        return $report;
    };
    $make($seller, '2025-12-31', 'approved', 20);
    $make($seller, '2026-12-01', 'approved', 3);
    $make($seller, '2026-12-02', 'submitted', 9);
    $make($other, '2026-12-01', 'approved', 30);
    $make($seller, '2026-12-22', 'approved', 6);
    $current = $make($seller, '2026-12-21', 'submitted', 1);
    expect($current->bonusYearToDate())->toBe(4);
});
