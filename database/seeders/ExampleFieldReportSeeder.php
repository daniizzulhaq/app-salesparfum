<?php

namespace Database\Seeders;

use App\Actions\FieldReports\SaveFieldReportAction;
use App\Models\FieldReport;
use App\Models\Store;
use App\Models\User;
use App\Support\FieldProducts;
use Illuminate\Database\Seeder;

class ExampleFieldReportSeeder extends Seeder
{
    public function run(): void
    {
        if (FieldReport::exists()) {
            return;
        }
        $seller = User::query()->where('username', 'sales')->firstOrFail();
        Store::query()->firstOrCreate(['note_no' => 'CONTOH-001'], ['name' => 'TOKO CONTOH', 'address' => 'Alamat contoh', 'village' => 'Kelurahan contoh', 'district' => 'Kecamatan contoh', 'city' => 'Kota contoh']);
        $payload = FieldProducts::emptyPayload();
        // Contoh tidak menghalangi sales membuat laporan hari ini.
        $payload['date'] = today()->subDay()->toDateString();
        foreach (['R8' => 125, 'SP20' => 48, 'SP30' => 24] as $code => $qty) {
            $payload['stocks'][$code]['initial'] = $qty;
        }
        $payload['stocks']['R8']['cash_qty'] = 2;
        $payload['stocks']['SP20']['cash_qty'] = 1;
        $payload['visits'][0] = [
            'store_name' => 'Toko Contoh', 'note_no' => 'CONTOH-001',
            'lines' => [
                'R8' => ['store_qty' => 10, 'sold' => 4, 'drop' => 8, 'bonus' => 1, 'refill' => 0],
                'SP20' => ['store_qty' => 6, 'sold' => 2, 'drop' => 5, 'bonus' => 0, 'refill' => 1],
                'SP30' => ['store_qty' => 4, 'sold' => 1, 'drop' => 4, 'bonus' => 0, 'refill' => 0],
            ],
        ];
        $payload['memo'] = 'Laporan contoh: satu kunjungan toko, tiga jenis parfum, dan penjualan cash. Silakan owner memeriksa lalu menyetujui.';
        app(SaveFieldReportAction::class)->handle($seller, [...$payload, 'intent' => 'submit']);
    }
}
