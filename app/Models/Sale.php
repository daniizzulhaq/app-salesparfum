<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Support\Period;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sale extends Model
{
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'invoice_no', 'user_id', 'sold_at', 'buyer_name', 'buyer_phone', 'payment_method',
        'subtotal', 'discount', 'total', 'note',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'sold_at' => 'datetime',
            'payment_method' => PaymentMethod::class,
            'subtotal' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<SaleItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function fieldReport(): HasOne
    {
        return $this->hasOne(FieldReport::class);
    }

    /** Contoh: "Rose Oud 50 ml x2, +1 lainnya". Relasi items harus sudah dimuat. */
    public function itemsSummary(): string
    {
        $first = $this->items->first();

        if (! $first) {
            return '';
        }

        $others = $this->items->count() - 1;

        return "{$first->label()} x{$first->qty}".($others > 0 ? ", +{$others} lainnya" : '');
    }

    /** @param Builder<Sale> $query */
    public function scopeForUser(Builder $query, User|int|null $user): void
    {
        $id = $user instanceof User ? $user->getKey() : $user;

        $query->when($id, fn (Builder $query) => $query->where('sales.user_id', $id));
    }

    /** @param Builder<Sale> $query */
    public function scopeForPeriod(Builder $query, Period $period): void
    {
        $query->whereBetween('sales.sold_at', [$period->start, $period->end]);
    }

    /**
     * Filter daftar transaksi; kunci yang kosong diabaikan.
     *
     * @param  Builder<Sale>  $query
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->where('sales.sold_at', '>=', $date.' 00:00:00'))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->where('sales.sold_at', '<=', $date.' 23:59:59'))
            ->when($filters['user_id'] ?? null, fn (Builder $query, $id) => $query->where('sales.user_id', $id))
            ->when($filters['payment_method'] ?? null, fn (Builder $query, string $method) => $query->where('sales.payment_method', $method))
            ->when($filters['product_id'] ?? null, fn (Builder $query, $id) => $query->whereHas(
                'items',
                fn (Builder $items) => $items->whereIn('product_variant_id', ProductVariant::query()->where('product_id', $id)->select('id')),
            ));
    }
}
