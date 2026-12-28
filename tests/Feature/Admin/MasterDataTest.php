<?php

use App\Models\Product;
use App\Models\SalesTarget;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function productInput(array $overrides = []): array
{
    return [
        'name' => 'Cendana Malam',
        'category' => 'woody',
        'is_active' => '1',
        'variants' => [
            ['size_ml' => '30', 'price' => '125.000', 'is_active' => '1'],
            ['size_ml' => '50', 'price' => '195.000'],
        ],
        ...$overrides,
    ];
}

it('menambah parfum dengan varian', function () {
    $this->actingAs(owner())->post('/admin/produk', productInput())->assertRedirect('/admin/produk')->assertSessionHas('toast', 'Disimpan');

    expect(Product::sole()->variants)->sequence(
        fn ($variant) => $variant->price->toBe(125_000)->is_active->toBeTrue(),
        fn ($variant) => $variant->price->toBe(195_000)->is_active->toBeFalse(),
    );
});

it('menolak ukuran ganda, tanpa ukuran, dan nama yang sudah dipakai', function () {
    Product::create(['name' => 'Sudah Ada', 'category' => 'fresh']);
    $this->actingAs(owner());

    $this->post('/admin/produk', productInput(['variants' => [['size_ml' => 30, 'price' => 1000], ['size_ml' => 30, 'price' => 2000]]]))->assertSessionHasErrors('variants.0.size_ml');
    $this->post('/admin/produk', productInput(['variants' => []]))->assertSessionHasErrors('variants');
    $this->post('/admin/produk', productInput(['name' => 'Sudah Ada']))->assertSessionHasErrors('name');
    $this->get('/admin/produk/create')->assertOk();
});

it('menghapus ukuran yang belum terjual dan menonaktifkan yang sudah terjual', function () {
    $sold = variant(100_000, 30);
    $unsold = variant(150_000, 50);
    sale(karyawan(), $sold);

    $this->actingAs(owner())->get("/admin/produk/{$sold->product_id}/edit")->assertOk();
    $this->put("/admin/produk/{$sold->product_id}", productInput(['name' => 'Oud Nusantara', 'variants' => [['size_ml' => 100, 'price' => '300.000', 'is_active' => '1']]]))
        ->assertSessionHasNoErrors();

    expect($sold->fresh()->is_active)->toBeFalse()
        ->and($unsold->fresh())->toBeNull()
        ->and(Product::sole()->variants)->toHaveCount(2);
});

it('tidak menghapus parfum yang pernah terjual, termasuk dari transaksi terhapus', function () {
    $sold = variant(name: 'Terjual');
    $unsold = variant(name: 'Belum');
    sale(karyawan(), $sold)->delete();
    $this->actingAs(owner());

    $this->delete("/admin/produk/{$sold->product_id}")->assertSessionHas('toast_type', 'error');
    $this->delete("/admin/produk/{$unsold->product_id}")->assertSessionHas('toast', 'Dihapus');

    expect(Product::pluck('name')->all())->toBe(['Terjual']);
});

it('menambah dan mengubah karyawan tanpa bisa menaikkan role', function () {
    $this->actingAs(owner())->post('/admin/karyawan', [
        'name' => 'Dina', 'username' => 'Dina.S', 'password' => 'rahasia123', 'is_active' => '1', 'role' => 'super_admin',
    ])->assertRedirect('/admin/karyawan');

    $dina = User::firstWhere('username', 'dina.s');
    expect($dina)->isKaryawan()->toBeTrue()->is_active->toBeTrue();

    $this->get("/admin/karyawan/{$dina->id}/edit")->assertOk();
    $this->put("/admin/karyawan/{$dina->id}", ['name' => 'Dina Sari', 'username' => 'dina.s', 'is_active' => '0'])->assertSessionHasNoErrors();
    expect($dina->fresh())->name->toBe('Dina Sari')->is_active->toBeFalse();
});

it('tidak bisa mengubah akun super admin lewat menu karyawan', function () {
    $other = owner();

    $this->actingAs(owner())->get("/admin/karyawan/{$other->id}/edit")->assertForbidden();
    $this->put("/admin/karyawan/{$other->id}/password", ['new_password' => 'rahasia123'])->assertForbidden();
    $this->delete("/admin/karyawan/{$other->id}")->assertForbidden();
});

it('mengeluarkan karyawan dari perangkatnya setelah password direset', function () {
    $seller = karyawan();
    $this->post('/login', ['username' => $seller->username, 'password' => 'password']);
    $this->get('/sales')->assertOk();

    $seller->update(['password' => 'rahasia-baru']);
    $this->app['auth']->forgetGuards();

    $this->get('/sales')->assertRedirect('/login');
});

it('mereset password karyawan', function () {
    $seller = karyawan();

    $this->actingAs(owner())->put("/admin/karyawan/{$seller->id}/password", ['new_password' => 'rahasia-baru'])->assertSessionHas('toast', 'Password diganti');
    expect(Hash::check('rahasia-baru', $seller->fresh()->password))->toBeTrue();
});

it('hanya menghapus karyawan yang belum punya penjualan', function () {
    $busy = karyawan();
    $new = karyawan();
    sale($busy)->delete();
    $this->actingAs(owner());

    $this->delete("/admin/karyawan/{$busy->id}")->assertSessionHas('toast_type', 'error');
    $this->delete("/admin/karyawan/{$new->id}")->assertSessionHas('toast', 'Dihapus');

    expect($busy->fresh())->not->toBeNull()->and($new->fresh())->toBeNull();
});

it('menyimpan, mengubah, dan menghapus target bulanan', function () {
    $owner = owner();
    $seller = karyawan();
    $save = fn (?string $amount) => $this->actingAs($owner)
        ->put('/admin/target', ['month' => '2026-12', 'amounts' => [$seller->id => $amount, $owner->id => '1000']])
        ->assertRedirect('/admin/target?bulan=2026-12');

    $save('20.000.000');
    $save('25.000.000');
    expect(SalesTarget::sole())->amount->toBe(25_000_000)->month->toBe('2026-12-01')->user_id->toBe($seller->id);

    $save(null);
    expect(SalesTarget::count())->toBe(0);
});
