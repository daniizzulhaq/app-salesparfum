<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    /** @var list<string> */
    protected $fillable = ['product_variant_id', 'product_name', 'size_ml', 'qty', 'price', 'subtotal'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'product_variant_id' => 'integer',
            'size_ml' => 'integer',
            'qty' => 'integer',
            'price' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function label(): string
    {
        return "{$this->product_name} {$this->size_ml} ml";
    }
}
