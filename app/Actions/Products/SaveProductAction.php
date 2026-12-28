<?php

namespace App\Actions\Products;

use App\Models\Product;
use Illuminate\Support\Facades\DB;

class SaveProductAction
{
    /**
     * Varian dicocokkan berdasarkan ukuran. Ukuran yang dihapus dari formulir
     * dihapus permanen, kecuali sudah pernah terjual: itu hanya dinonaktifkan.
     *
     * @param  array<string, mixed>  $data  Data tervalidasi dari SaveProductRequest.
     */
    public function handle(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
            $product->fill([
                'name' => $data['name'],
                'category' => $data['category'],
                'description' => $data['description'] ?? null,
                'is_active' => $data['is_active'],
            ])->save();

            foreach ($data['variants'] as $variant) {
                $product->variants()->updateOrCreate(
                    ['size_ml' => (int) $variant['size_ml']],
                    ['price' => (int) $variant['price'], 'cash_price' => $variant['cash_price'] ?? null, 'is_active' => (bool) $variant['is_active']],
                );
            }

            $removed = fn () => $product->variants()->whereNotIn('size_ml', array_column($data['variants'], 'size_ml'));
            $removed()->whereDoesntHave('saleItems')->delete();
            $removed()->update(['is_active' => false]);

            return $product;
        });
    }
}
