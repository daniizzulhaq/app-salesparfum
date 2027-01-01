<?php

namespace App\Services;

use App\Models\FieldReport;
use App\Models\Store;
use App\Support\FieldProducts;
use Carbon\CarbonImmutable;

class StoreLedger
{
    /** Global physical stock, with revenue and collection intervals scoped to the requested sales account. */
    public function rows(int $year, ?int $userId = null, ?string $asOf = null, array $storeIds = []): array
    {
        $until = $asOf ?? "$year-12-31";
        $zero = array_fill_keys(array_keys(FieldProducts::TYPES), 0);
        $rows = [];
        $stores = Store::query()->when($storeIds, fn ($q) => $q->whereIn('id', $storeIds))
            ->with(['workbooks' => fn ($q) => $q->where('year', '<=', $year)->orderByDesc('stock_date')])
            ->orderBy('id')->get();
        foreach ($stores as $store) {
            $baseline = $store->workbooks->first(fn ($item) => $item->stock_date->toDateString() <= $until);
            $annual = $store->workbooks->firstWhere('year', $year);
            $months = [];
            for ($month = 1; $month <= 12; $month++) {
                // Imported historical collections have no sales attribution; only Admin sees them.
                $imported = $userId === null ? ($annual?->months[$month] ?? []) : [];
                $months[$month] = ['stock' => $zero, 'sold' => $imported['sold'] ?? $zero, 'omzet' => $imported['omzet'] ?? $zero, 'interval' => $imported['interval'] ?? 0];
            }
            $rows[$store->id] = [
                'store' => $store, 'stock' => $baseline?->opening_stock ?? $zero,
                'stock_known' => $baseline !== null, 'stock_date' => $baseline?->stock_date->toDateString(),
                'months' => $months, 'events' => [],
            ];
        }
        foreach (FieldReport::query()->where('status', 'approved')->whereDate('report_date', '<=', $until)
            ->orderBy('report_date')->orderBy('id')->select(['id', 'user_id', 'report_date', 'summary'])->cursor() as $report) {
            $date = $report->report_date->toDateString();
            foreach ($report->summary['visits'] ?? [] as $visit) {
                $id = $visit['store_id'] ?? null;
                if (! isset($rows[$id])) {
                    continue;
                }
                $row = &$rows[$id];
                if ($row['stock_date'] && $date < $row['stock_date']) {
                    unset($row);

                    continue;
                }
                $stock = [];
                foreach ($zero as $code => $unused) {
                    $stock[$code] = (int) ($visit['lines'][$code]['drop'] ?? 0) + (int) ($visit['lines'][$code]['bonus'] ?? 0);
                }
                $row['events'][] = ['date' => $date, 'stock' => $stock];
                $row['stock_known'] = true;
                if ((int) $report->report_date->year === $year && ($userId === null || $report->user_id === $userId)) {
                    $month = (int) $report->report_date->month;
                    $soldTotal = 0;
                    foreach ($zero as $code => $unused) {
                        $line = $visit['lines'][$code];
                        $soldTotal += (int) $line['sold'];
                        $row['months'][$month]['sold'][$code] += (int) $line['sold'];
                        $row['months'][$month]['omzet'][$code] += (int) ($line['omzet'] ?? $line['sold'] * $line['unit_price']);
                    }
                    if (($visit['visit_type'] ?? 'existing') === 'existing' && $soldTotal > 0) {
                        $row['months'][$month]['interval']++;
                    }
                }
                unset($row);
            }
        }
        foreach ($rows as &$row) {
            $current = $row['stock'];
            $eventIndex = 0;
            for ($month = 1; $month <= 12; $month++) {
                $end = CarbonImmutable::create($year, $month, 1)->endOfMonth()->toDateString();
                while (isset($row['events'][$eventIndex]) && $row['events'][$eventIndex]['date'] <= $end) {
                    $current = $row['events'][$eventIndex++]['stock'];
                }
                $row['months'][$month]['stock'] = $row['stock_date'] && $row['stock_date'] > $end ? $zero : $current;
            }
            $row['stock'] = $current;
            unset($row['events']);
        }
        unset($row);

        return $rows;
    }

    public function stock(Store $store, ?string $date = null): array
    {
        $date ??= today()->toDateString();
        $row = $this->rows((int) substr($date, 0, 4), asOf: $date, storeIds: [$store->id])[$store->id];

        return ['stocks' => $row['stock'], 'stock_known' => $row['stock_known']];
    }
}
