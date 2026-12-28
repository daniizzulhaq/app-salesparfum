<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\SalesTarget;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Pencapaian target bulanan: omzet sebulan penuh dibanding target karyawan. */
class TargetProgress
{
    /** @return Collection<int, array{target: int, omzet: int, percent: int}> Kunci: id karyawan yang punya target. */
    public function forMonth(CarbonImmutable $month, ?int $userId = null): Collection
    {
        $omzet = Sale::query()
            ->forPeriod(Period::month($month))
            ->forUser($userId)
            ->groupBy('user_id')
            ->selectRaw('user_id, SUM(total) AS omzet')
            ->toBase()
            ->pluck('omzet', 'user_id');

        return SalesTarget::query()
            ->where('month', $month->startOfMonth()->toDateString())
            ->when($userId, fn ($query, int $id) => $query->where('user_id', $id))
            ->pluck('amount', 'user_id')
            ->map(function (int $target, int $id) use ($omzet): array {
                $achieved = (int) ($omzet[$id] ?? 0);

                return ['target' => $target, 'omzet' => $achieved, 'percent' => intdiv($achieved * 100, $target)];
            });
    }
}
