<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\IncentiveScheme;
use App\Models\Sale;
use App\Models\User;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Take home pay (THP) sales per bulan, mengikuti file "Master Omset":
 * tiap hari masuk = omzet hari itu x rate tingkatnya + uang makan + uang bensin + produk.
 * Bonus dua bulanan (Jan-Feb, Mar-Apr, dan seterusnya) dibayar di bulan setelahnya.
 */
class Earnings
{
    /**
     * @return Collection<int, array{id: int, name: string, omzet: int, notes: int, days: int, commission: int, meal: int, fuel: int, product_count: int, product: int, thp: int, bonus: int, bonus_label: string|null, bonus_running: int, bonus_running_label: string, total: int, rows: Collection<int, array<string, mixed>>}> Kunci: id karyawan.
     */
    public function forMonth(CarbonImmutable $month, ?int $userId = null): Collection
    {
        $month = $month->startOfMonth();
        $period = Period::month($month);
        // Bonus yang cair di bulan ganjil berasal dari dua bulan sebelumnya.
        $history = new Period($month->subMonths(2), $period->end);

        $sales = Sale::query()->forPeriod($history)->forUser($userId)
            ->selectRaw('user_id, SUBSTR(sold_at, 1, 10) AS day, COUNT(*) AS notes, SUM(total) AS omzet')
            ->groupBy('user_id')->groupByRaw('SUBSTR(sold_at, 1, 10)')
            ->toBase()->get()
            ->groupBy('user_id')
            ->map(fn (Collection $days): Collection => $days->keyBy('day'));

        $attendances = Attendance::query()->forPeriod($period)
            ->when($userId, fn (Builder $query, int $id) => $query->where('user_id', $id))
            ->orderByDesc('date')->get()->groupBy('user_id');

        $schemes = IncentiveScheme::query()->orderBy('effective_from')->get();

        return User::query()->karyawan()
            ->when($userId, fn (Builder $query, int $id) => $query->whereKey($id))
            ->where(fn (Builder $query) => $query
                ->where('is_active', true)
                ->orWhereIn('id', $sales->keys()->merge($attendances->keys())))
            ->orderBy('name')->get(['id', 'name'])->toBase()->keyBy('id')
            ->map(fn (User $user): array => $this->summary(
                $user,
                $month,
                $sales->get($user->id, collect()),
                $attendances->get($user->id, collect()),
                $schemes,
            ));
    }

    /**
     * @param  Collection<string, object>  $sales  Per tanggal.
     * @param  Collection<int, Attendance>  $attendances
     * @param  Collection<int, IncentiveScheme>  $schemes
     * @return array<string, mixed>
     */
    private function summary(User $user, CarbonImmutable $month, Collection $sales, Collection $attendances, Collection $schemes): array
    {
        $rows = $attendances->toBase()->map(fn (Attendance $attendance): array => $this->day(
            $attendance,
            (int) ($sales->get($attendance->date)->omzet ?? 0),
            (int) ($sales->get($attendance->date)->notes ?? 0),
            $this->schemeAt($schemes, $attendance->date),
        ))->values();

        $isPayout = $month->month % 2 === 1;
        $pairStart = $isPayout ? $month : $month->subMonth();
        $thp = $rows->sum('thp');
        $bonus = $isPayout ? $this->bonus($sales, $month->subMonths(2), $schemes) : 0;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'omzet' => (int) $sales->filter(fn (object $day): bool => $day->day >= $month->toDateString())->sum('omzet'),
            'notes' => $rows->sum('notes'),
            'days' => $rows->count(),
            'commission' => $rows->sum('commission'),
            'meal' => $rows->sum('meal'),
            'fuel' => $rows->sum('fuel'),
            'product_count' => $rows->sum('product_count'),
            'product' => $rows->sum('product'),
            'thp' => $thp,
            'bonus' => $bonus,
            'bonus_label' => $isPayout ? $this->pairLabel($month->subMonths(2)) : null,
            'bonus_running' => $this->bonus($sales, $pairStart, $schemes),
            'bonus_running_label' => $this->pairLabel($pairStart),
            'total' => $thp + $bonus,
            'rows' => $rows,
        ];
    }

    /** @return array<string, mixed> */
    private function day(Attendance $attendance, int $omzet, int $notes, IncentiveScheme $scheme): array
    {
        $tier = $scheme->tierFor($omzet);
        $commission = intdiv($omzet * ($attendance->rate_bp ?? $tier['rate_bp']), 10_000);
        $meal = $attendance->meal_amount ?? $tier['meal'];
        $fuel = $attendance->fuel_amount ?? $scheme->fuel_amount;
        $product = $attendance->product_count * $scheme->product_amount;

        return [
            'id' => $attendance->id,
            'date' => CarbonImmutable::parse($attendance->date),
            'omzet' => $omzet,
            'notes' => $notes,
            'rate_bp' => $attendance->rate_bp ?? $tier['rate_bp'],
            'commission' => $commission,
            'meal' => $meal,
            'fuel' => $fuel,
            'product_count' => $attendance->product_count,
            'product' => $product,
            'thp' => $commission + $meal + $fuel + $product,
            'auto' => ['rate_bp' => $tier['rate_bp'], 'meal' => $tier['meal'], 'fuel' => $scheme->fuel_amount],
            'manual' => ['rate_bp' => $attendance->rate_bp, 'meal' => $attendance->meal_amount, 'fuel' => $attendance->fuel_amount],
        ];
    }

    /** Bonus dari omzet dua bulan mulai $start, dihitung per hari seperti di file owner. */
    private function bonus(Collection $sales, CarbonImmutable $start, Collection $schemes): int
    {
        $from = $start->toDateString();
        $until = $start->addMonth()->endOfMonth()->toDateString();

        return $sales
            ->filter(fn (object $day): bool => $day->day >= $from && $day->day <= $until)
            ->sum(fn (object $day): int => intdiv((int) $day->omzet * $this->schemeAt($schemes, $day->day)->bonus_bp, 10_000));
    }

    /** @param Collection<int, IncentiveScheme> $schemes Urut dari yang terlama. */
    private function schemeAt(Collection $schemes, string $date): IncentiveScheme
    {
        return $schemes->last(fn (IncentiveScheme $scheme): bool => $scheme->effective_from <= $date) ?? $schemes->firstOrFail();
    }

    private function pairLabel(CarbonImmutable $start): string
    {
        return $start->translatedFormat('M').'-'.$start->addMonth()->translatedFormat('M Y');
    }
}
