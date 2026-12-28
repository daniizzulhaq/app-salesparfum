<?php

use App\Models\SalesTarget;

beforeEach(function () {
    $this->travelTo('2026-12-23 12:00:00'); // Rabu
});

it('menghitung omzet, botol, ranking, dan metode bayar', function () {
    $rina = karyawan(['name' => 'Rina']);
    $budi = karyawan(['name' => 'Budi']);
    $oud = variant(100_000, name: 'Oud');
    $kopi = variant(50_000, name: 'Kopi');
    SalesTarget::create(['user_id' => $rina->id, 'month' => '2026-12-01', 'amount' => 1_000_000]);

    sale($rina, $oud);
    sale($rina, $oud, ['payment_method' => 'qris']);
    sale($budi, $kopi, ['items' => [['product_variant_id' => $kopi->id, 'qty' => 5]], 'discount' => '50000']);
    sale($budi, $oud)->delete();

    $this->actingAs(owner())->getJson('/admin/dashboard/data?period=today')
        ->assertOk()
        ->assertJsonPath('totals', ['omzet' => 600_000, 'count' => 3, 'bottles' => 9])
        ->assertJsonPath('employees.0.name', 'Rina')
        ->assertJsonPath('employees.0.target.percent', 40)
        ->assertJsonPath('employees.1.omzet', 200_000)
        ->assertJsonPath('employees.1.target', null)
        ->assertJsonPath('products.0', ['name' => 'Kopi', 'size_ml' => null, 'qty' => 5, 'omzet' => 250_000])
        ->assertJsonPath('methods.2.omzet', 200_000)
        ->assertJsonCount(7, 'chart.days')
        ->assertJsonPath('chart.days.6.omzet', 600_000);
});

it('membatasi angka sesuai periode', function (string $query, int $count, int $days) {
    $seller = karyawan();
    $variant = variant();

    foreach (['2026-11-30', '2026-12-01', '2026-12-20', '2026-12-21', '2026-12-23'] as $date) {
        $this->travelTo("{$date} 09:00:00");
        sale($seller, $variant);
    }
    $this->travelTo('2026-12-23 12:00:00');

    $this->actingAs(owner())->getJson("/admin/dashboard/data?{$query}")
        ->assertJsonPath('totals.count', $count)
        ->assertJsonCount($days, 'chart.days');
})->with([
    ['period=today', 1, 7],
    ['period=week', 2, 3],
    ['period=month', 4, 23],
    ['period=custom&from=2026-11-30&to=2026-12-01', 2, 2],
]);

it('menolak periode custom yang tidak valid', function (string $query) {
    $this->actingAs(owner())->getJson("/admin/dashboard/data?{$query}")->assertUnprocessable();
})->with([
    'period=custom',
    'period=custom&from=2026-12-10&to=2026-12-01',
    'period=custom&from=2020-01-01&to=2026-12-01',
    'period=tahun',
]);

it('menjaga jumlah query tetap walau data bertambah', function () {
    $owner = owner();
    $variant = variant();
    $count = function () use ($owner): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($owner)->get('/admin/transaksi')->assertOk();
        $this->actingAs($owner)->get('/admin/dashboard')->assertOk();

        return count(DB::getQueryLog());
    };

    sale(karyawan(), $variant);
    $before = $count();
    foreach (range(1, 8) as $i) {
        sale(karyawan(), $variant);
    }

    expect($count())->toBe($before);
});
