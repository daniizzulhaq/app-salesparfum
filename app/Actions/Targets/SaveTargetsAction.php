<?php

namespace App\Actions\Targets;

use App\Models\SalesTarget;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class SaveTargetsAction
{
    /** @param array<int, int|string|null> $amounts Target per id karyawan; kosong berarti tanpa target. */
    public function handle(CarbonImmutable $month, array $amounts): void
    {
        $date = $month->startOfMonth()->toDateString();

        DB::transaction(function () use ($date, $amounts): void {
            foreach ($amounts as $userId => $amount) {
                $key = ['user_id' => $userId, 'month' => $date];

                (int) $amount === 0
                    ? SalesTarget::query()->where($key)->delete()
                    : SalesTarget::query()->updateOrCreate($key, ['amount' => (int) $amount]);
            }
        });
    }
}
