<?php

namespace App\Models;

use App\Enums\ProductCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Product extends Model
{
    /** @var list<string> */
    protected $fillable = ['name', 'field_code', 'category', 'description', 'is_active'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'category' => ProductCategory::class,
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('size_ml');
    }

    /** @return HasManyThrough<SaleItem, ProductVariant, $this> */
    public function saleItems(): HasManyThrough
    {
        return $this->hasManyThrough(SaleItem::class, ProductVariant::class);
    }

    /** Termasuk penjualan yang sudah dihapus (soft delete), karena riwayatnya masih merujuk ke parfum ini. */
    public function hasBeenSold(): bool
    {
        return $this->saleItems()->exists();
    }

    /** @param Builder<Product> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
