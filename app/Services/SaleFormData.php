<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Collection;

/** Data awal formulir penjualan: katalog parfum aktif dan isi keranjang. */
class SaleFormData
{
    /** @return Collection<int, array<string, mixed>> */
    public function catalog(): Collection
    {
        return Product::query()
            ->active()
            ->whereHas('variants', fn ($variants) => $variants->active())
            ->with(['variants' => fn ($variants) => $variants->active()])
            ->orderBy('name')
            ->get()
            ->toBase()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category->value,
                'category_label' => $product->category->label(),
                'variants' => $product->variants->map(fn (ProductVariant $variant): array => [
                    'id' => $variant->id,
                    'size' => $variant->size_ml,
                    'price' => $variant->price,
                ]),
            ]);
    }

    /**
     * Keranjang awal. Jika formulir kembali karena error, isian terakhir yang dipakai.
     *
     * @param  Collection<int, array<string, mixed>>  $catalog
     * @param  mixed  $oldItems  Nilai old('items')
     * @return list<array{variant: int, name: string, size: int, price: int, qty: int}>
     */
    public function cart(Collection $catalog, ?Sale $sale = null, mixed $oldItems = null): array
    {
        $lines = $catalog
            ->flatMap(fn (array $product): Collection => $product['variants']->map(fn (array $variant): array => [
                'variant' => $variant['id'],
                'name' => $product['name'],
                'size' => $variant['size'],
                'price' => $variant['price'],
                'qty' => 1,
            ]))
            ->keyBy('variant');

        $saved = collect($sale?->items)->map(fn (SaleItem $item): array => [
            'variant' => $item->product_variant_id,
            'name' => $item->product_name,
            'size' => $item->size_ml,
            'price' => $item->price,
            'qty' => $item->qty,
        ])->keyBy('variant');

        if (! is_array($oldItems)) {
            return $saved->values()->all();
        }

        // Harga transaksi lama didahulukan dari harga katalog.
        $known = $saved->union($lines);

        return collect($oldItems)
            ->filter(fn ($item): bool => is_array($item) && $known->has($item['product_variant_id'] ?? null))
            ->map(fn (array $item): array => [
                ...$known->get($item['product_variant_id']),
                'qty' => max(1, (int) ($item['qty'] ?? 1)),
            ])
            ->values()
            ->all();
    }
}
