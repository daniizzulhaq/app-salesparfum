<?php

use App\Actions\Attendances\RecordAttendanceAction;
use App\Models\Attendance;
use App\Models\IncentiveScheme;
use App\Services\Earnings;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo('2026-12-21 10:00:00');
    $this->seller = karyawan(['name' => 'Rina']);
    $this->unit = variant(1_000);
    $this->earning = fn (string $month = '2026-12'): array => (new Earnings)->forMonth(CarbonImmutable::parse("{$month}-01"))->get($this->seller->id);
    // Penjualan dengan total tertentu di tanggal tertentu.
    $this->sell = function (string $date, int $thousands): void {
        $this->travelTo("{$date} 10:00:00");
        while ($thousands > 0) {
            $qty = min(500, $thousands);
            sale($this->seller, $this->unit, ['items' => [['product_variant_id' => $this->unit->id, 'qty' => $qty]]]);
            $thousands -= $qty;
        }
    };
    $this->schemeInput = fn (array $overrides = []): array => [
        'effective_from' => '2026-12-22', 'fuel_amount' => '20.000', 'product_amount' => '5.000', 'product_max' => '2', 'bonus' => '1',
        'tiers' => [['min' => '500.000', 'rate' => '6,5', 'meal' => '40.000'], ['min' => '0', 'rate' => '0', 'meal' => '0'], ['min' => '', 'rate' => '', 'meal' => '']],
        ...$overrides,
    ];
});

it('memakai tingkat rate dan uang makan sesuai omzet sehari', function (int $omzet, int $rate, int $meal) {
    expect(IncentiveScheme::latestScheme()->tierFor($omzet))->rate_bp->toBe($rate)->meal->toBe($meal);
})->with([
    [0, 0, 0],
    [100_999, 0, 0],
    [101_000, 100, 5_000],
    [251_000, 200, 10_000],
    [750_999, 300, 15_000],
    [751_000, 400, 25_000],
    [999_999, 400, 25_000],
    [1_000_000, 500, 35_000],
    [5_000_000, 500, 35_000],
]);

it('menghitung THP sebulan dari omzet tiap hari', function () {
    ($this->sell)('2026-12-03', 612); // 3% = 18.360, makan 15.000
    ($this->sell)('2026-12-10', 1_101); // 5% = 55.050, makan 35.000
    app(RecordAttendanceAction::class)->handle($this->seller, CarbonImmutable::parse('2026-12-11')); // hanya bensin
    Attendance::where('date', '2026-12-03')->update(['product_count' => 2]);

    expect(($this->earning)())->toMatchArray([
        'omzet' => 1_713_000, 'days' => 3, 'commission' => 73_410, 'meal' => 50_000, 'fuel' => 36_000, 'product' => 10_000, 'thp' => 169_410, 'bonus' => 0, 'total' => 169_410,
    ]);
});

it('membayar bonus dua bulanan di bulan setelahnya', function () {
    ($this->sell)('2026-08-31', 300);
    ($this->sell)('2026-09-01', 300);
    ($this->sell)('2026-10-31', 200);
    ($this->sell)('2026-11-02', 100);

    expect(($this->earning)('2026-10'))->bonus->toBe(0)->bonus_running->toBe(5_000)->bonus_running_label->toBe('Sep-Okt 2026')
        ->and(($this->earning)('2026-11'))->bonus->toBe(5_000)->bonus_label->toBe('Sep-Okt 2026')->bonus_running->toBe(1_000)
        ->and(($this->earning)('2026-11')['total'])->toBe(12_000 + 5_000);
});

it('menimpa angka satu hari dan mengembalikannya ke aturan', function () {
    ($this->sell)('2026-12-20', 810);
    $day = Attendance::sole();
    $other = app(RecordAttendanceAction::class)->handle(karyawan(), now());
    $url = "/admin/insentif/{$this->seller->id}";
    $this->actingAs(owner());

    $this->put($url, ['days' => [$day->id => ['rate' => '8', 'meal' => '30.000', 'fuel' => '0', 'products' => '1'], $other->id => ['rate' => '99']]])->assertSessionHasNoErrors();
    expect(($this->earning)())->commission->toBe(64_800)->meal->toBe(30_000)->fuel->toBe(0)->product->toBe(5_000)
        ->and($other->fresh()->rate_bp)->toBeNull();
    $this->get($url)->assertOk()->assertSee('diubah');

    $this->put($url, ['days' => [$day->id => ['rate' => '', 'meal' => '', 'fuel' => '', 'products' => '']]])->assertSessionHasNoErrors();
    expect(($this->earning)())->commission->toBe(32_400)->meal->toBe(25_000)->fuel->toBe(12_000)->product->toBe(0);

    $this->put($url, ['days' => [$day->id => ['rate' => '101', 'products' => '3']]])->assertSessionHasErrors(["days.{$day->id}.rate", "days.{$day->id}.products"]);
});

it('memakai aturan baru hanya mulai tanggal berlakunya', function () {
    ($this->sell)('2026-12-21', 600);
    ($this->sell)('2026-12-22', 600);
    expect(($this->earning)()['commission'])->toBe(36_000);

    $this->actingAs(owner())->put('/admin/insentif/aturan', ($this->schemeInput)())->assertSessionHasNoErrors()->assertRedirect('/admin/insentif');
    expect(($this->earning)())->commission->toBe(18_000 + 39_000)->meal->toBe(15_000 + 40_000)->fuel->toBe(12_000 + 20_000)
        ->and(IncentiveScheme::latestScheme()->tiers)->toBe([['min' => 0, 'rate_bp' => 0, 'meal' => 0], ['min' => 500_000, 'rate_bp' => 650, 'meal' => 40_000]]);

    // Tanggal yang sama memperbaiki aturan itu, bukan menambah.
    $this->put('/admin/insentif/aturan', ($this->schemeInput)(['fuel_amount' => '15.000']));
    expect(IncentiveScheme::count())->toBe(2)->and(($this->earning)()['fuel'])->toBe(27_000);
    $this->get('/admin/insentif/aturan')->assertOk()->assertSee('Riwayat aturan');

    $this->put('/admin/insentif/aturan', ($this->schemeInput)(['effective_from' => '2026-12-01']))->assertSessionHasErrors('effective_from');
    $this->put('/admin/insentif/aturan', ($this->schemeInput)(['tiers' => []]))->assertSessionHasErrors('tiers');
});

it('mencatat hari masuk sekali sehari walau tanpa penjualan', function () {
    $this->actingAs($this->seller)->get('/sales')->assertSee('Masuk kerja');
    $this->post('/sales/masuk')->assertRedirect('/sales');
    $this->post('/sales/masuk');
    sale($this->seller, $this->unit);

    expect(Attendance::sole()->date)->toBe('2026-12-21');
    $this->get('/sales')->assertDontSee('Belum tercatat masuk');
    $this->actingAs(owner())->post('/sales/masuk')->assertForbidden();
});

it('menambah hari masuk dan hanya menghapus yang tanpa penjualan', function () {
    ($this->sell)('2026-12-21', 100);
    $url = "/admin/insentif/{$this->seller->id}";
    $this->actingAs(owner());

    $this->post("{$url}/hari", ['date' => '2026-12-22'])->assertSessionHasErrors('date');
    $this->post("{$url}/hari", ['date' => '2026-12-19'])->assertRedirect("{$url}?bulan=2026-12");
    expect(($this->earning)()['days'])->toBe(2);

    foreach (Attendance::pluck('id') as $id) {
        $this->delete("/admin/insentif/hari/{$id}");
    }
    expect(Attendance::sole()->date)->toBe('2026-12-21');
});

it('membatasi karyawan ke pendapatannya sendiri', function () {
    $day = app(RecordAttendanceAction::class)->handle($this->seller, now());
    $url = "/admin/insentif/{$this->seller->id}";
    $this->actingAs($this->seller);

    $this->get('/sales/pendapatan')->assertOk();
    $this->get($url)->assertForbidden();
    $this->put($url, ['days' => [$day->id => ['meal' => '999999']]])->assertForbidden();
    $this->post("{$url}/hari", ['date' => '2026-12-20'])->assertForbidden();
    $this->delete("/admin/insentif/hari/{$day->id}")->assertForbidden();
    $this->put('/admin/insentif/aturan', ($this->schemeInput)())->assertForbidden();
    expect($day->fresh()->meal_amount)->toBeNull();
});
