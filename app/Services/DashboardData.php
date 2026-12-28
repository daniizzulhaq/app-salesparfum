<?php

namespace App\Services;

use App\Support\Period;
use Carbon\CarbonImmutable;

/** Isi dashboard super admin; dipakai saat halaman dibuka dan oleh auto refresh JSON. */
class DashboardData
{
    public function __construct(private readonly TargetProgress $targets) {}

    /** @return array<string, mixed> */
    public function for(Period $period): array
    {
        $report = new SalesReport($period);
        $progress = $this->targets->forMonth($period->end);

        // Satu hari hanya menghasilkan satu batang, jadi grafiknya menampilkan 7 hari terakhir.
        $isSingleDay = $period->start->isSameDay($period->end);
        $chart = $isSingleDay
            ? new SalesReport(new Period($period->start->subDays(6), $period->end))
            : $report;

        return [
            'period' => [
                'key' => $period->key,
                'label' => $period->label(),
                'from' => $period->start->toDateString(),
                'to' => $period->end->toDateString(),
            ],
            'updated_at' => CarbonImmutable::now()->format('H:i:s'),
            'totals' => $report->totals(),
            'chart' => [
                'title' => $isSingleDay ? 'Omzet 7 hari terakhir' : 'Omzet per hari',
                'days' => $chart->daily()->map(fn (array $day): array => [
                    'label' => $day['date']->translatedFormat('j M'),
                    'full' => $day['date']->translatedFormat('l, j M Y'),
                    'omzet' => $day['omzet'],
                    'count' => $day['count'],
                ])->values(),
            ],
            'target_month' => $period->end->translatedFormat('F'),
            'employees' => $report->byEmployee()->map(fn (array $row): array => [
                'id' => $row['id'],
                'name' => $row['name'],
                'omzet' => $row['omzet'],
                'count' => $row['count'],
                'target' => $progress->get($row['id']),
            ]),
            'products' => $report->byProduct(limit: 5),
            'methods' => $report->byPaymentMethod(),
        ];
    }
}
