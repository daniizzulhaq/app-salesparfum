<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Support\FieldProducts;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        foreach (FieldProducts::TYPES as $code => $type) {
            $product = Product::firstOrCreate(['field_code' => $code], ['name' => $type['product_name'], 'category' => 'lainnya', 'is_active' => true]);
            $product->variants()->firstOrCreate(['size_ml' => $type['size']], ['price' => $type['price'], 'cash_price' => $type['cash_price'], 'is_active' => true]);
        }
    }
}
