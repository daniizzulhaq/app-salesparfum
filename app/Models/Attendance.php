<?php

namespace App\Models;

use App\Support\Period;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu hari masuk kerja. Rate, makan, dan bensin yang kosong mengikuti aturan insentif.
 *
 * @property string $date Format Y-m-d.
 */
class Attendance extends Model
{
    /** @var list<string> */
    protected $fillable = ['user_id', 'date', 'product_count', 'rate_bp', 'meal_amount', 'fuel_amount'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'product_count' => 'integer',
            'rate_bp' => 'integer',
            'meal_amount' => 'integer',
            'fuel_amount' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @param Builder<Attendance> $query */
    public function scopeForPeriod(Builder $query, Period $period): void
    {
        $query->whereBetween('date', [$period->start->toDateString(), $period->end->toDateString()]);
    }
}
