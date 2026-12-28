<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Aturan insentif yang berlaku mulai tanggal tertentu. Aturan lama disimpan supaya hitungan lama tidak berubah.
 *
 * @property string $effective_from Format Y-m-d.
 * @property list<array{min: int, rate_bp: int, meal: int}> $tiers Urut dari omzet terkecil.
 */
class IncentiveScheme extends Model
{
    /** @var list<string> */
    protected $fillable = ['effective_from', 'tiers', 'fuel_amount', 'product_amount', 'product_max', 'bonus_bp'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tiers' => 'array',
            'fuel_amount' => 'integer',
            'product_amount' => 'integer',
            'product_max' => 'integer',
            'bonus_bp' => 'integer',
        ];
    }

    public static function latestScheme(): self
    {
        return self::query()->orderByDesc('effective_from')->firstOrFail();
    }

    /** @return array{min: int, rate_bp: int, meal: int} Tingkat tertinggi yang tercapai oleh omzet sehari. */
    public function tierFor(int $omzet): array
    {
        return collect($this->tiers)->last(
            fn (array $tier): bool => $omzet >= $tier['min'],
            ['min' => 0, 'rate_bp' => 0, 'meal' => 0],
        );
    }
}
