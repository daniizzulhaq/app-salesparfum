<?php

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;

it('membuat Excel dengan semua rekap dan teks yang aman', function () {
    $this->travelTo('2026-12-21 10:00:00');
    $rina = karyawan(['name' => 'Rina']);
    sale($rina, variant(100_000), ['buyer_name' => '=1+1', 'buyer_phone' => '081234567890']);
    sale(karyawan(['name' => 'Budi']), variant(100_000, 30));

    $response = $this->actingAs(owner())->get("/admin/laporan/excel?period=month&user_id={$rina->id}")
        ->assertOk()
        ->assertDownload('laporan-penjualan-2026-12-01-2026-12-31.xlsx');

    // Binder ekspor bersifat global; kembalikan ke bawaan supaya pembacaan ulang tidak terpengaruh.
    Cell::setValueBinder(new DefaultValueBinder);
    $book = IOFactory::load($response->baseResponse->getFile()->getPathname());
    expect($book->getSheetNames())->toBe(['Ringkasan', 'Per hari', 'Per bulan', 'Per karyawan', 'Per parfum', 'Transaksi']);

    $summary = $book->getSheetByName('Ringkasan');
    expect($summary->getCell('B4')->getValue())->toEqual(200_000)
        ->and($summary->getCell('B6')->getValue())->toEqual(2)
        ->and($summary->getCell('B4')->getDataType())->toBe('n')
        ->and($book->getSheetByName('Per hari')->getHighestRow())->toBe(22);

    $sales = $book->getSheetByName('Transaksi');
    expect($sales->getHighestRow())->toBe(2)
        ->and($sales->getCell('D2')->getDataType())->toBe('s')
        ->and($sales->getCell('E2')->getValue())->toBe('081234567890')
        ->and($sales->getCell('I2')->getValue())->toEqual(200_000);
});

it('membuat PDF', function () {
    sale(karyawan());

    $response = $this->actingAs(owner())->get('/admin/laporan/pdf?period=today')->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($response->getContent())->toStartWith('%PDF');
});

it('memfilter daftar transaksi admin', function () {
    $rina = karyawan(['name' => 'Rina']);
    $oud = variant(name: 'Oud');
    sale($rina, $oud, ['payment_method' => 'qris']);
    sale(karyawan(['name' => 'Budi']), variant(name: 'Kopi'));

    // "oleh Nama" hanya muncul di daftar, bukan di pilihan filter.
    $this->actingAs(owner());
    foreach (["user_id={$rina->id}", "product_id={$oud->product_id}", 'payment_method=qris'] as $query) {
        $this->get("/admin/transaksi?{$query}")->assertOk()->assertSee('oleh Rina')->assertDontSee('oleh Budi');
    }
});
