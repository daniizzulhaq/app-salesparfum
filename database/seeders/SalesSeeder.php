<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Models\Attendance;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SalesTarget;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Penjualan rekaan 60 hari terakhir dan target bulan ini. Hanya untuk demo. */
class SalesSeeder extends Seeder
{
    private const DAYS = 60;

    private const BUYERS = ['Toko Harum Jaya', 'Butik Kirana', 'Bu Ratna', 'Pak Hendra', 'Salon Ayu', 'Toko Berkah', 'Mbak Dewi', 'Kios Anggun'];

    public function run(): void
    {
        if (Sale::withTrashed()->exists()) {
            $this->command?->warn('Sudah ada data penjualan, data demo dilewati.');

            return;
        }

        mt_srand(20261221);

        $now = CarbonImmutable::now();
        $variants = ProductVariant::query()->with('product')->get();
        // Bobot membuat ranking karyawan tidak seragam.
        $sellers = User::query()->karyawan()->active()->orderBy('id')->pluck('id')->values();
        $weighted = $sellers->flatMap(fn (int $id, int $index): array => array_fill(0, max(1, 5 - $index), $id))->all();

        DB::transaction(function () use ($now, $variants, $weighted, $sellers): void {
            for ($day = $now->subDays(self::DAYS - 1)->startOfDay(); $day->lte($now); $day = $day->addDay()) {
                // Untuk hari ini, jam penjualan dibatasi sampai sekarang.
                $lastMinute = $day->isSameDay($now) ? (int) $day->diffInMinutes($now) : 20 * 60;
                $times = collect(range(1, mt_rand($day->isWeekend() ? 6 : 3, $day->isWeekend() ? 12 : 8)))
                    ->map(fn (): CarbonImmutable => $day->addMinutes(mt_rand(min(9 * 60, $lastMinute), $lastMinute)))
                    ->sort()
                    ->values();

                foreach ($times as $index => $time) {
                    $this->createSale($time, $index + 1, $this->pick($weighted), $variants);
                }

                DB::table('invoice_sequences')->insert(['date' => $day->toDateString(), 'last_number' => $times->count()]);

                // Hari Minggu libur kecuali yang tetap jualan.
                foreach ($sellers as $sellerId) {
                    if (! $day->isSunday() || Sale::query()->forUser($sellerId)->whereDate('sold_at', $day)->exists()) {
                        Attendance::create(['user_id' => $sellerId, 'date' => $day->toDateString(), 'product_count' => $this->pick([0, 0, 0, 1, 2])]);
                    }
                }
            }
        });

        foreach ($sellers as $index => $id) {
            SalesTarget::firstOrCreate(
                ['user_id' => $id, 'month' => $now->startOfMonth()->toDateString()],
                ['amount' => [25_000_000, 20_000_000, 18_000_000][$index] ?? 15_000_000],
            );
        }
    }

    /** @param Collection<int, ProductVariant> $variants */
    private function createSale(CarbonImmutable $time, int $number, int $sellerId, Collection $variants): void
    {
        $items = [];

        for ($line = mt_rand(1, 10) > 7 ? 2 : 1; $line > 0; $line--) {
            $variant = $variants[mt_rand(0, $variants->count() - 1)];
            $qty = $this->pick([1, 1, 1, 2, 2, 3]);
            $items[$variant->id] = [
                'product_variant_id' => $variant->id,
                'product_name' => $variant->product->name,
                'size_ml' => $variant->size_ml,
                'qty' => $qty,
                'price' => $variant->price,
                'subtotal' => $variant->price * $qty,
            ];
        }

        $subtotal = array_sum(array_column($items, 'subtotal'));
        $discount = mt_rand(1, 10) > 8 ? 10_000 : 0;
        $method = $this->pick([PaymentMethod::Cash, PaymentMethod::Cash, PaymentMethod::Transfer, PaymentMethod::Qris, PaymentMethod::Qris]);
        $hasBuyer = mt_rand(1, 10) > 6;

        $sale = Sale::forceCreate([
            'invoice_no' => sprintf('PRF-%s-%04d', $time->format('Ymd'), $number),
            'user_id' => $sellerId,
            'sold_at' => $time,
            'buyer_name' => $hasBuyer ? $this->pick(self::BUYERS) : null,
            'buyer_phone' => $hasBuyer ? '0812000'.mt_rand(10000, 99999) : null,
            'payment_method' => $method,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $subtotal - $discount,
            'created_at' => $time,
            'updated_at' => $time,
        ]);

        $sale->items()->createMany(array_values($items));
    }

    /**
     * @template T
     *
     * @param  list<T>  $options
     * @return T
     */
    private function pick(array $options): mixed
    {
        return $options[mt_rand(0, count($options) - 1)];
    }
}
