<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreWorkbook extends Model
{
    protected $fillable = ['store_id', 'year', 'stock_date', 'opening_stock', 'months'];

    protected function casts(): array
    {
        return ['year' => 'integer', 'stock_date' => 'immutable_date', 'opening_stock' => 'array', 'months' => 'array'];
    }
}
