<?php

use App\Models\Sale;

it('mencatat penjualan dengan beberapa parfum dan menghitung total di server', function () {
    $this->travelTo('2026-12-21 14:05:00');
    $seller = karyawan();
    $small = variant(100_000, 30);
    $large = variant(250_000, 100);

    $response = $this->actingAs($seller)->post('/sales/jual', [
        'items' => [
            ['product_variant_id' => $small->id, 'qty' => 2, 'price' => 1],
            ['product_variant_id' => $large->id, 'qty' => 1],
        ],
        'discount' => '50.000',
        'payment_method' => 'transfer',
        'buyer_name' => 'Toko Harum',
    ]);

    $sale = Sale::with('items')->sole();
    $response->assertRedirect("/sales/jual/{$sale->id}/berhasil");
    $this->get("/sales/jual/{$sale->id}/berhasil")->assertOk()->assertSee('PRF-20261221-0001');

    expect($sale)
        ->user_id->toBe($seller->id)
        ->subtotal->toBe(450_000)
        ->discount->toBe(50_000)
        ->total->toBe(400_000)
        ->and($sale->items->pluck('price')->all())->toBe([100_000, 250_000]);
});

it('menggabungkan parfum dan ukuran yang sama', function () {
    $variant = variant();
    $sale = sale(karyawan(), $variant, ['items' => [
        ['product_variant_id' => $variant->id, 'qty' => 1],
        ['product_variant_id' => $variant->id, 'qty' => 2],
    ]]);

    expect($sale->items()->sole()->qty)->toBe(3);
});

it('memberi nomor invoice berurutan dan mulai lagi tiap hari', function () {
    $seller = karyawan();
    $variant = variant();

    $this->travelTo('2026-12-21 23:50:00');
    $first = sale($seller, $variant);
    $second = sale($seller, $variant);
    $second->delete();
    $third = sale($seller, $variant);

    $this->travelTo('2026-12-22 00:10:00');
    $nextDay = sale($seller, $variant);

    expect([$first, $second, $third, $nextDay])->sequence(
        fn ($sale) => $sale->invoice_no->toBe('PRF-20261221-0001'),
        fn ($sale) => $sale->invoice_no->toBe('PRF-20261221-0002'),
        fn ($sale) => $sale->invoice_no->toBe('PRF-20261221-0003'),
        fn ($sale) => $sale->invoice_no->toBe('PRF-20261222-0001'),
    );
});

it('menyimpan harga snapshot walau harga master diubah', function () {
    $variant = variant(100_000);
    $sale = sale(karyawan(), $variant);

    $variant->update(['price' => 175_000]);
    $variant->product->update(['name' => 'Nama Baru']);

    expect($sale->fresh())->total->toBe(200_000)
        ->and($sale->items()->sole())
        ->price->toBe(100_000)
        ->product_name->toBe('Oud Nusantara');
});

it('tidak lagi menerima piutang', function () {
    $this->actingAs(karyawan())
        ->post('/sales/jual', saleInput(variant(), ['payment_method' => 'piutang']))
        ->assertSessionHasErrors('payment_method');

    expect(Sale::count())->toBe(0);
});

it('menolak diskon yang melebihi subtotal', function () {
    $this->actingAs(karyawan())
        ->post('/sales/jual', saleInput(variant(100_000), ['discount' => '200.001']))
        ->assertSessionHasErrors(['discount' => 'Diskon tidak boleh melebihi subtotal.']);

    expect(Sale::count())->toBe(0);

    $this->post('/sales/jual', saleInput(variant(100_000, 30), ['discount' => '200.000']))->assertSessionHasNoErrors();
    expect(Sale::sole()->total)->toBe(0);
});

it('menolak isian yang tidak valid', function (array $overrides, string $field) {
    $this->actingAs(karyawan())
        ->post('/sales/jual', saleInput(variant(), $overrides))
        ->assertSessionHasErrors($field);

    expect(Sale::count())->toBe(0);
})->with([
    'keranjang kosong' => [['items' => []], 'items'],
    'parfum tidak ada' => [['items' => [['product_variant_id' => 999, 'qty' => 1]]], 'items'],
    'qty nol' => [['items' => [['product_variant_id' => 1, 'qty' => 0]]], 'items.0.qty'],
    'diskon negatif' => [['discount' => '-5000'], 'discount'],
    'metode tidak dikenal' => [['payment_method' => 'kartu'], 'payment_method'],
]);

it('menolak parfum atau ukuran nonaktif', function (string $target) {
    $variant = variant();
    ($target === 'produk' ? $variant->product : $variant)->update(['is_active' => false]);

    $this->actingAs(karyawan())->post('/sales/jual', saleInput($variant))->assertSessionHasErrors('items');
    $this->get('/sales/jual')->assertOk()->assertDontSee('Oud Nusantara');
})->with(['produk', 'varian']);

it('tidak mencatat dua kali jika formulir yang sama dikirim ulang', function () {
    $input = saleInput(variant(), ['token' => 'abc-123']);

    $this->actingAs(karyawan())->post('/sales/jual', $input);
    $this->post('/sales/jual', $input)->assertRedirect('/sales/jual/'.Sale::sole()->id.'/berhasil');
});
