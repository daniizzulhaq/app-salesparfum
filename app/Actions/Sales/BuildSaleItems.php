<?php

namespace App\Actions\Sales;

use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** Menyusun baris keranjang dengan harga dari server, bukan dari browser. */
class BuildSaleItems
{
    /**
     * @param  list<array{product_variant_id: int|string, qty: int|string}>  $items
     * @param  Sale|null  $sale  Transaksi yang sedang diubah; parfum yang sudah ada di dalamnya memakai harga lama.
     * @return Collection<int, SaleItem>
     */
    public function handle(array $items, ?Sale $sale = null): Collection
    {
        $quantities = collect($items)
            ->groupBy('product_variant_id')
            ->map(fn (Collection $rows): int => (int) $rows->sum('qty'));

        $existing = $sale ? $sale->items()->get()->keyBy('product_variant_id') : collect();

        $variants = ProductVariant::query()
            ->active()
            ->whereHas('product', fn ($product) => $product->active())
            ->with('product')
            ->findMany($quantities->keys()->diff($existing->keys()))
            ->keyBy('id');

        return $quantities->map(function (int $qty, int $variantId) use ($existing, $variants): SaleItem {
            $source = $existing->get($variantId) ?? $variants->get($variantId);

            if (! $source) {
                throw ValidationException::withMessages([
                    'items' => 'Ada parfum di keranjang yang sudah tidak dijual. Hapus dari keranjang, lalu simpan lagi.',
                ]);
            }

            return new SaleItem([
                'product_variant_id' => $variantId,
                'product_name' => $source instanceof SaleItem ? $source->product_name : $source->product->name,
                'size_ml' => $source->size_ml,
                'qty' => $qty,
                'price' => $source->price,
                'subtotal' => $source->price * $qty,
            ]);
        })->values();
    }

    /**
     * @param  Collection<int, SaleItem>  $items
     * @return array{subtotal: int, discount: int, total: int}
     */
    public function totals(Collection $items, int $discount): array
    {
        $subtotal = (int) $items->sum('subtotal');

        if ($discount > $subtotal) {
            throw ValidationException::withMessages(['discount' => 'Diskon tidak boleh melebihi subtotal.']);
        }

        return ['subtotal' => $subtotal, 'discount' => $discount, 'total' => $subtotal - $discount];
    }
}
