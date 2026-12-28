<?php

use App\Actions\Sales\CreateSaleAction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => $this->withoutVite())
    ->in('Feature');

function owner(): User
{
    return User::factory()->superAdmin()->create();
}

function karyawan(array $attributes = []): User
{
    return User::factory()->create($attributes);
}

function variant(int $price = 100_000, int $size = 50, string $name = 'Oud Nusantara'): ProductVariant
{
    return Product::firstOrCreate(['name' => $name], ['category' => 'oriental'])
        ->variants()->create(['size_ml' => $size, 'price' => $price])
        ->load('product');
}

/** Isi formulir penjualan yang valid. */
function saleInput(ProductVariant $variant, array $overrides = []): array
{
    return [
        'items' => [['product_variant_id' => $variant->id, 'qty' => 2]],
        'payment_method' => 'cash',
        ...$overrides,
    ];
}

function sale(User $seller, ?ProductVariant $variant = null, array $overrides = []): Sale
{
    return app(CreateSaleAction::class)->handle($seller, saleInput($variant ?? variant(), $overrides));
}
