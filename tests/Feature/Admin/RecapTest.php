<?php

use App\Services\SalesReport;
use App\Support\Period;
use Carbon\CarbonImmutable;

it('merekap omzet harian dan bulanan dengan total yang sama', function () {
    $seller = karyawan();
    $variant = variant(100_000);

    foreach (['2026-10-31 23:59:00', '2026-11-01 00:01:00', '2026-12-05 10:00:00', '2026-12-05 15:00:00'] as $time) {
        $this->travelTo($time);
        sale($seller, $variant, ['discount' => 20_000]);
    }
    $this->travelTo('2026-12-06 10:00:00');
    sale($seller, $variant);
    sale($seller, $variant)->delete();

    $december = CarbonImmutable::parse('2026-12-01');
    $daily = (new SalesReport(Period::month($december)))->daily();
    $monthly = (new SalesReport(new Period($december->startOfYear(), $december->endOfYear())))->monthly();

    expect($daily['2026-12-05'])->omzet->toBe(360_000)->count->toBe(2)->bottles->toBe(4)
        ->and($daily['2026-12-06'])->omzet->toBe(200_000)
        ->and($daily['2026-12-01']['omzet'])->toBe(0)
        ->and($monthly)->toHaveCount(12)
        ->and($monthly['2026-10']['omzet'])->toBe(180_000)
        ->and($monthly['2026-11']['omzet'])->toBe(180_000)
        ->and($monthly['2026-12']['omzet'])->toBe($daily->sum('omzet'))->toBe(560_000);
});

it('menampilkan halaman rekap dan membatasi ke satu karyawan', function () {
    $this->travelTo('2026-12-21 10:00:00');
    $rina = karyawan(['name' => 'Rina']);
    sale($rina, variant(100_000));
    sale(karyawan(['name' => 'Budi']), variant(300_000, 100));
    $this->actingAs(owner());

    $this->get('/admin/rekap')->assertOk()->assertSee("Rp\u{00A0}800.000");
    $this->get("/admin/rekap?mode=bulanan&user_id={$rina->id}")->assertOk()->assertSee("Rp\u{00A0}200.000")->assertDontSee("Rp\u{00A0}800.000");
    $this->get('/admin/rekap?bulan=2027-05')->assertOk()->assertSee('Belum ada data');
    $this->get('/admin/rekap?bulan=ngawur&user_id=999')->assertOk();
});
