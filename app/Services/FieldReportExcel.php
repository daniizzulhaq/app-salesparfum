<?php

namespace App\Services;

use App\Models\FieldReport;
use App\Support\FieldProducts;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class FieldReportExcel
{
    /** Memakai worksheet asli MASTER SO, dengan format dan rumus yang sama. */
    public function save(FieldReport $report): string
    {
        $upgraded = $report->format_version >= 2027;
        $book = IOFactory::load(resource_path($upgraded ? 'templates/master-so-2027.xlsx' : 'templates/master-so.xlsx'));
        $sheet = $book->getActiveSheet();
        $sheet->setCellValue('E1', Date::PHPToExcel($report->report_date));
        $sheet->setCellValueExplicit('E3', $report->user->name, DataType::TYPE_STRING);
        $sheet->setCellValue('O8', $report->bottle_credit_rate);
        foreach (array_values($report->prices) as $index => $type) {
            $sheet->setCellValue('C'.($index + 3), $type['price']);
            $sheet->setCellValue('O'.($index + 2), $type['cash_price']);
        }
        foreach (array_keys($report->prices) as $index => $code) {
            $stock = $report->payload['stocks'][$code];
            $row = $index + 10;
            $sheet->setCellValue('B'.$row, $stock['initial']);
            $sheet->setCellValue('G'.$row, $stock['full_return']);
            $sheet->setCellValue('J'.$row, $stock['extra']);
            $sheet->setCellValue('N'.($index + 2), $stock['cash_qty']);
            if ($code === 'R8' && ! $upgraded) {
                $sheet->setCellValue('H'.$row, $stock['empty_return'] ?? 0);
            }
        }
        if ($upgraded) {
            $sheet->setCellValue('K2', $report->bonusYearToDate());
        }
        $salesTerms = array_fill_keys(array_keys($report->prices), []);
        $hasMarkup = false;
        for ($index = 0; $index < ($upgraded ? 30 : 20); $index++) {
            $start = 13 + intdiv($index, 5) * 10;
            $col = 1 + ($index % 5) * 4;
            $visit = $report->payload['visits'][$index] ?? null;
            $heading = $visit ? trim(($visit['note_no'] ? $visit['note_no'].' · ' : '').$visit['store_name']) : '';
            if (($visit['visit_type'] ?? null) === 'new') {
                $heading .= ' (BARU)';
            }
            $headingCol = $upgraded ? $col + 1 : $col;
            $sheet->getCell([$headingCol, $start])->setValueExplicit($heading, DataType::TYPE_STRING);
            $sheet->getStyle([$headingCol, $start])->getAlignment()->setWrapText(true);
            foreach (array_keys($report->prices) as $typeIndex => $code) {
                $unitPrice = (int) ($visit['lines'][$code]['unit_price'] ?? $report->prices[$code]['price']);
                $qtyCell = Coordinate::stringFromColumnIndex($col + $typeIndex + 1).($start + 3);
                $salesTerms[$code][] = $qtyCell.'*'.$unitPrice;
                $hasMarkup = $hasMarkup || $unitPrice !== $report->prices[$code]['price'];
                foreach (['store_qty' => 2, 'sold' => 3, 'drop' => 5, 'bonus' => 6, 'refill' => 7] as $key => $offset) {
                    $value = $upgraded && ! FieldProducts::supports($code, $key) ? null : ($visit['lines'][$code][$key] ?? 0);
                    $sheet->getCell([$col + $typeIndex + 1, $start + $offset])->setValue($value);
                }
            }
            if ($upgraded) {
                $terms = [];
                foreach (array_keys($report->prices) as $code) {
                    $terms[] = end($salesTerms[$code]);
                }
                $sheet->getCell([$col + 1, $start + 9])->setValueExplicit('='.implode('+', $terms), DataType::TYPE_FORMULA);
            }
        }
        if ($upgraded) {
            foreach (array_keys($report->prices) as $i => $code) {
                $sheet->setCellValueExplicit('D'.($i + 3), '='.implode('+', $salesTerms[$code]), DataType::TYPE_FORMULA);
            }
        }
        if ($upgraded && $hasMarkup) {
            $sheet->setCellValue('C2', 'MIN KANTOR');
            $detail = $book->createSheet()->setTitle('HARGA TITIP TOKO');
            $detail->fromArray([['KODE NOTA', 'NAMA TOKO', 'PRODUK', 'LAKU', 'HARGA TITIP', 'OMZET']]);
            $detail->getStyle('A1:F1')->getFont()->setBold(true);
            $row = 2;
            foreach ($report->summary['visits'] as $visit) {
                foreach ($report->prices as $code => $price) {
                    $detail->setCellValueExplicit('A'.$row, $visit['note_no'] ?: '00', DataType::TYPE_STRING);
                    $detail->setCellValueExplicit('B'.$row, $visit['store_name'], DataType::TYPE_STRING);
                    $detail->setCellValueExplicit('C'.$row, $code, DataType::TYPE_STRING);
                    $detail->setCellValue('D'.$row, $visit['lines'][$code]['sold']);
                    $detail->setCellValue('E'.$row, $visit['lines'][$code]['unit_price'] ?? $price['price']);
                    $detail->setCellValueExplicit('F'.$row, '=D'.$row.'*E'.$row, DataType::TYPE_FORMULA);
                    $row++;
                }
            }
            $detail->setCellValue('E'.$row, 'TOTAL');
            $detail->setCellValueExplicit('F'.$row, '=SUM(F2:F'.($row - 1).')', DataType::TYPE_FORMULA);
            $detail->getStyle('E2:F'.$row)->getNumberFormat()->setFormatCode('#,##0');
            foreach (range('A', 'F') as $column) {
                $detail->getColumnDimension($column)->setAutoSize(true);
            }
        }
        foreach (['Q1:T1', 'Q2:T3', 'Q4:T4', 'Q5:T7', 'Q8:T12'] as $range) {
            $sheet->mergeCells($range);
            $sheet->getStyle($range)->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        }
        foreach ([
            'Q1' => 'CASINDO · LAPORAN SALES',
            'Q2' => $report->statusLabel(),
            'Q4' => 'Admin: '.($report->reviewer?->name ?? 'Belum diperiksa'),
            'Q5' => $report->review_note ?: 'Isi di web, hasil Excel mengikuti template MASTER SO.',
            'Q8' => $report->payload['memo'] ?: '',
        ] as $coord => $text) {
            $sheet->setCellValueExplicit($coord, $text, DataType::TYPE_STRING);
        }
        $sheet->getStyle('Q1:T1')->getFont()->setBold(true)->setSize(10);
        $sheet->getHeaderFooter()->setOddFooter('&LCASINDO · '.$report->report_date->format('d/m/Y').'&R&P / &N');
        $book->getProperties()->setCreator('CASINDO')->setTitle('MASTER SO '.$report->user->name);
        $directory = storage_path('app/private/report-exports');
        File::ensureDirectoryExists($directory);
        $path = $directory.'/'.bin2hex(random_bytes(12)).'.xlsx';
        (new Xlsx($book))->save($path);
        $book->disconnectWorksheets();

        return $path;
    }
}
