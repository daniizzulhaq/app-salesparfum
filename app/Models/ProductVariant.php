<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    /** @var list<string> */
    protected $fillable = ['product_id', 'size_ml', 'price', 'cash_price', 'is_active'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'size_ml' => 'integer',
            'price' => 'integer',
            'cash_price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return HasMany<SaleItem, $this> */
    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /** @param Builder<ProductVariant> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
