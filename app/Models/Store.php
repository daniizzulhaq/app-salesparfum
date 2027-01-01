<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    protected $fillable = ['note_no', 'name', 'address', 'village', 'district', 'city', 'is_active', 'remarks', 'coordinates'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected function name(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => mb_strtoupper(trim($value)));
    }

    protected function noteNo(): Attribute
    {
        return Attribute::make(set: fn (?string $value): ?string => filled($value) ? mb_strtoupper(trim($value)) : null);
    }

    public function location(): array
    {
        return $this->only(['address', 'village', 'district', 'city']);
    }

    public function workbooks(): HasMany
    {
        return $this->hasMany(StoreWorkbook::class);
    }
}
