<?php

use App\Models\Sale;

it('tidak mengizinkan karyawan melihat atau mengubah transaksi karyawan lain', function () {
    $variant = variant();
    $sale = sale(karyawan(['name' => 'Budi']), $variant);
    $this->actingAs(karyawan());

    $this->get("/sales/riwayat/{$sale->id}")->assertForbidden();
    $this->get("/sales/jual/{$sale->id}/berhasil")->assertForbidden();
    $this->get("/sales/riwayat/{$sale->id}/ubah")->assertForbidden();
    $this->put("/sales/riwayat/{$sale->id}", saleInput($variant))->assertForbidden();
    $this->delete("/sales/riwayat/{$sale->id}")->assertForbidden();
    $this->get('/sales/riwayat')->assertOk()->assertDontSee('Oud Nusantara');
    $this->get("/sales/riwayat?user_id={$sale->user_id}")->assertDontSee('Oud Nusantara');

    expect($sale->fresh()->trashed())->toBeFalse();
});

it('mengizinkan karyawan mengubah dan menghapus transaksinya sampai 23:59', function () {
    $this->travelTo('2026-12-21 08:00:00');
    $seller = karyawan();
    $variant = variant();
    $sale = sale($seller, $variant);

    $this->travelTo('2026-12-21 23:59:30');
    $this->actingAs($seller)->get("/sales/riwayat/{$sale->id}/ubah")->assertOk();
    $this->put("/sales/riwayat/{$sale->id}", saleInput($variant, ['items' => [['product_variant_id' => $variant->id, 'qty' => 5]]]))
        ->assertRedirect("/sales/riwayat/{$sale->id}")
        ->assertSessionHas('toast', 'Disimpan');
    expect($sale->fresh()->total)->toBe(500_000);

    $this->delete("/sales/riwayat/{$sale->id}")->assertSessionHas('toast', 'Dihapus');
    expect(Sale::count())->toBe(0)->and(Sale::withTrashed()->count())->toBe(1);
});

it('mengunci transaksi kemarin untuk karyawan tetapi tidak untuk super admin', function () {
    $this->travelTo('2026-12-21 23:59:00');
    $seller = karyawan();
    $variant = variant();
    $sale = sale($seller, $variant);

    $this->travelTo('2026-12-22 00:00:00');
    $this->actingAs($seller)->get("/sales/riwayat/{$sale->id}")->assertOk()->assertSee('terkunci');
    $this->get("/sales/riwayat/{$sale->id}/ubah")->assertForbidden();
    $this->put("/sales/riwayat/{$sale->id}", saleInput($variant))->assertForbidden();
    $this->delete("/sales/riwayat/{$sale->id}")->assertForbidden();

    $this->actingAs(owner())->get("/admin/transaksi/{$sale->id}/edit")->assertOk();
    $this->put("/admin/transaksi/{$sale->id}", saleInput($variant, ['discount' => '10.000']))->assertRedirect("/admin/transaksi/{$sale->id}");
    expect($sale->fresh())->total->toBe(190_000)->user_id->toBe($seller->id);

    $this->delete("/admin/transaksi/{$sale->id}")->assertRedirect('/admin/transaksi');
    $this->assertSoftDeleted($sale);
});

it('mempertahankan harga lama untuk parfum yang sudah ada saat transaksi diubah', function () {
    $seller = karyawan();
    $old = variant(100_000, 50);
    $new = variant(300_000, 100);
    $sale = sale($seller, $old);

    $old->update(['price' => 150_000, 'is_active' => false]);

    $this->actingAs($seller)->put("/sales/riwayat/{$sale->id}", saleInput($old, ['items' => [
        ['product_variant_id' => $old->id, 'qty' => 1],
        ['product_variant_id' => $new->id, 'qty' => 1],
    ]]))->assertSessionHasNoErrors();

    expect($sale->fresh()->total)->toBe(400_000)->and($sale->items()->count())->toBe(2);
});

it('memfilter riwayat berdasarkan tanggal dan metode bayar', function () {
    $seller = karyawan();
    $this->travelTo('2026-12-20 10:00:00');
    sale($seller, variant(name: 'Parfum Lama'));
    $this->travelTo('2026-12-21 10:00:00');
    sale($seller, variant(name: 'Parfum Baru'), ['payment_method' => 'qris']);

    $this->actingAs($seller);
    $this->get('/sales/riwayat?from=2026-12-21&to=2026-12-21')->assertSee('Parfum Baru')->assertDontSee('Parfum Lama');
    $this->get('/sales/riwayat?payment_method=cash')->assertSee('Parfum Lama')->assertDontSee('Parfum Baru');
    $this->get('/sales/riwayat?from=salah')->assertRedirect('/sales/riwayat')->assertSessionHasErrors('from');
});
