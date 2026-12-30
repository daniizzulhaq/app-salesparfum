<?php

namespace App\Services;

use App\Support\FieldProducts;

class FieldReportCalculator
{
    /** Rumus mengikuti Sheet0 MASTER SO, termasuk STOK OUT yang merupakan mutasi bersih. */
    public function calculate(array $payload, array $prices = FieldProducts::TYPES, int $bottleCredit = FieldProducts::BOTTLE_CREDIT, int $formatVersion = FieldProducts::FORMAT_VERSION): array
    {
        $types = [];
        $visits = [];
        $runningStock = array_map(fn (array $stock): int => (int) $stock['initial'], $payload['stocks']);
        $runningEmpty = array_fill_keys(array_keys($prices), 0);
        foreach ($payload['visits'] ?? [] as $visit) {
            $value = 0;
            $lines = [];
            foreach ($prices as $code => $price) {
                $line = ['bonus' => 0, 'refill' => 0, 'unit_price' => $price['price'], ...$visit['lines'][$code]];
                if ($formatVersion >= 2027) {
                    $line[$code === 'R8' ? 'refill' : 'bonus'] = 0;
                }
                $line['stock_in'] = $line['store_qty'] - $line['sold'];
                $line['stock_out'] = $line['stock_in'] - $line['drop'] - $line['bonus'];
                $runningStock[$code] += $line['stock_out'];
                $line['sales_stock'] = $runningStock[$code];
                $runningEmpty[$code] += $code === 'R8' ? 0 : $line['refill'];
                $line['empty_stock'] = $runningEmpty[$code];
                $line['omzet'] = $line['sold'] * $line['unit_price'];
                $value += $line['omzet'];
                $lines[$code] = $line;
            }
            $visits[] = [...$visit, 'visit_type' => $visit['visit_type'] ?? 'existing', 'lines' => $lines, 'value' => $value];
        }
        foreach ($prices as $code => $price) {
            $stock = $payload['stocks'][$code];
            $sums = [];
            foreach (['store_qty', 'sold', 'stock_in', 'drop', 'bonus', 'refill', 'stock_out'] as $key) {
                $sums[$key] = array_sum(array_map(fn (array $visit): int => $visit['lines'][$code][$key], $visits));
            }
            $totalStock = $stock['initial'] + $sums['stock_in'];
            $endStock = $totalStock - $sums['drop'] - $sums['bonus'] - $stock['cash_qty'];
            $emptyReturn = $code === 'R8' ? ($formatVersion >= 2027 ? 0 : ($stock['empty_return'] ?? 0)) : $sums['refill'];
            $types[$code] = [
                ...$stock, ...$sums, 'empty_return' => $emptyReturn,
                'total_stock' => $totalStock, 'end_stock' => $endStock,
                'remaining' => $endStock - $stock['full_return'],
                'order_stock' => $endStock - $stock['full_return'] + $stock['extra'],
                'omzet' => array_sum(array_map(fn (array $visit): int => $visit['lines'][$code]['omzet'], $visits)),
                'cash_total' => $stock['cash_qty'] * $price['cash_price'],
            ];
        }
        $omzet = array_sum(array_column($types, 'omzet'));
        $cash = array_sum(array_column($types, 'cash_total'));
        $credit = array_sum(array_column($types, 'empty_return')) * $bottleCredit;

        return [
            'types' => $types, 'visits' => $visits, 'omzet' => $omzet, 'value' => array_sum(array_column($visits, 'value')),
            'cash' => $cash, 'bottle_credit' => $credit, 'settlement' => $omzet + $cash - $credit,
            'sales_total' => $omzet + $cash,
            'bottles' => array_sum(array_column($types, 'sold')) + array_sum(array_column($types, 'cash_qty')),
            'stores' => count($visits),
        ];
    }
}
