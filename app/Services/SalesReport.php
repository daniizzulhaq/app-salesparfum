<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\Sale;
use App\Models\User;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Semua angka rekap penjualan untuk satu periode, bisa dibatasi ke satu karyawan. */
class SalesReport
{
    public function __construct(
        public readonly Period $period,
        public readonly ?int $userId = null,
    ) {}

    /** @return array{omzet: int, count: int, bottles: int} */
    public function totals(): array
    {
        $row = $this->aggregate($this->sales())->toBase()->first();
        $bottles = (int) $this->sales()->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')->sum('sale_items.qty');

        return [...$this->castRow($row), 'bottles' => $bottles];
    }

    /**
     * Satu baris per hari, termasuk hari tanpa penjualan, sampai hari ini.
     *
     * @return Collection<string, array{date: CarbonImmutable, omzet: int, count: int, bottles: int}>
     */
    public function daily(): Collection
    {
        $rows = $this->groupedBy('DATE(sales.sold_at)');
        $last = $this->period->end->min(CarbonImmutable::now());
        $days = collect();

        for ($day = $this->period->start; $day->lte($last); $day = $day->addDay()) {
            $days->put($day->toDateString(), ['date' => $day, ...($rows->get($day->toDateString()) ?? $this->emptyRow())]);
        }

        return $days;
    }

    /**
     * Satu baris per bulan, termasuk bulan tanpa penjualan, sampai bulan ini.
     *
     * @return Collection<string, array{date: CarbonImmutable, omzet: int, count: int, bottles: int}>
     */
    public function monthly(): Collection
    {
        // Kolom datetime dibaca sebagai teks "2026-12-21 ...", jadi 7 karakter pertama adalah bulannya.
        $rows = $this->groupedBy('SUBSTR(sales.sold_at, 1, 7)');
        $last = $this->period->end->min(CarbonImmutable::now());
        $months = collect();

        for ($month = $this->period->start->startOfMonth(); $month->lte($last); $month = $month->addMonth()) {
            $key = $month->format('Y-m');
            $months->put($key, ['date' => $month, ...($rows->get($key) ?? $this->emptyRow())]);
        }

        return $months;
    }

    /**
     * Ranking karyawan: yang aktif selalu tampil, yang nonaktif hanya jika punya penjualan di periode ini.
     *
     * @return Collection<int, array{id: int, name: string, omzet: int, count: int, bottles: int}>
     */
    public function byEmployee(): Collection
    {
        $rows = $this->groupedBy('sales.user_id');

        return User::query()
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $active) => $active->karyawan()->active())
                ->orWhereIn('id', $rows->keys()))
            ->when($this->userId, fn (Builder $query, int $id) => $query->whereKey($id))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->toBase()
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name, ...($rows->get($user->id) ?? $this->emptyRow())])
            ->sortByDesc('omzet')
            ->values();
    }

    /**
     * Penjualan per parfum. Omzet di sini sebelum diskon, karena diskon berlaku per transaksi.
     *
     * @return Collection<int, array{name: string, size_ml: int|null, qty: int, omzet: int}>
     */
    public function byProduct(bool $perSize = false, ?int $limit = null): Collection
    {
        return $this->sales()
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->join('product_variants', 'product_variants.id', '=', 'sale_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->select('products.id', 'products.name')
            ->selectRaw('SUM(sale_items.qty) AS qty_sold, SUM(sale_items.subtotal) AS omzet')
            ->when($perSize, fn (Builder $query) => $query->addSelect('sale_items.size_ml')->groupBy('sale_items.size_ml'))
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('qty_sold')
            ->orderByDesc('omzet')
            ->orderBy('products.name')
            ->when($limit, fn (Builder $query, int $limit) => $query->limit($limit))
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'name' => $row->name,
                'size_ml' => $perSize ? (int) $row->size_ml : null,
                'qty' => (int) $row->qty_sold,
                'omzet' => (int) $row->omzet,
            ]);
    }

    /** @return Collection<int, array{value: string, label: string, icon: string, omzet: int, count: int}> */
    public function byPaymentMethod(): Collection
    {
        $rows = $this->groupedBy('sales.payment_method');

        return collect(PaymentMethod::cases())->map(fn (PaymentMethod $method): array => [
            'value' => $method->value,
            'label' => $method->label(),
            'icon' => $method->icon(),
            'omzet' => $rows->get($method->value)['omzet'] ?? 0,
            'count' => $rows->get($method->value)['count'] ?? 0,
        ]);
    }

    /** @return Builder<Sale> */
    public function sales(): Builder
    {
        return Sale::query()->forPeriod($this->period)->forUser($this->userId);
    }

    /** @return Collection<array-key, array{omzet: int, count: int, bottles: int}> */
    private function groupedBy(string $expression): Collection
    {
        $bottles = $this->sales()
            ->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->selectRaw("{$expression} AS group_key, SUM(sale_items.qty) AS bottles")
            ->groupByRaw($expression)
            ->toBase()
            ->pluck('bottles', 'group_key');

        return $this->aggregate($this->sales())
            ->selectRaw("{$expression} AS group_key")
            ->groupByRaw($expression)
            ->toBase()
            ->get()
            ->keyBy('group_key')
            ->map(fn (object $row): array => [...$this->castRow($row), 'bottles' => (int) ($bottles[$row->group_key] ?? 0)]);
    }

    /**
     * @param  Builder<Sale>  $query
     * @return Builder<Sale>
     */
    private function aggregate(Builder $query): Builder
    {
        return $query->selectRaw('COUNT(*) AS sales_count, SUM(sales.total) AS omzet');
    }

    /** @return array{omzet: int, count: int} */
    private function castRow(object $row): array
    {
        return [
            'omzet' => (int) $row->omzet,
            'count' => (int) $row->sales_count,
        ];
    }

    /** @return array{omzet: int, count: int, bottles: int} */
    private function emptyRow(): array
    {
        return ['omzet' => 0, 'count' => 0, 'bottles' => 0];
    }
}
