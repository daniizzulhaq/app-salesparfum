<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StoreWorkbookExcel
{
    public const MONTHS = ['JANUARI', 'FEBRUARI', 'MARET', 'APRIL', 'MEI', 'JUNI', 'JULI', 'AGUSTUS', 'SEPTEMBER', 'OKTOBER', 'NOVEMBER', 'DESEMBER'];

    public function __construct(private readonly StoreLedger $ledger) {}

    public function save(int $year, ?int $userId = null): string
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($limit > 0 && $limit < 512 * 1024 * 1024) {
            @ini_set('memory_limit', '512M');
        }
        $rows = $this->ledger->rows($year, $userId);
        $book = new Spreadsheet;
        $book->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);
        $data = $book->getActiveSheet()->setTitle('DATA');
        $data->fromArray([['NOTA', 'NAMA', 'ALAMAT', 'KELURAHAN', 'KEC', 'KOTA/KAB', 'KET', 'KOORDINAT']]);
        $omset = $book->createSheet()->setTitle('OMSET');
        foreach (['A1:A3' => 'NOTA', 'B1:B2' => (string) $year, 'C1:C3' => 'KECAMATAN'] as $range => $label) {
            $omset->mergeCells($range)->setCellValue(explode(':', $range)[0], $label);
        }
        $omset->setCellValue('B3', 'TOKO');
        for ($month = 1; $month <= 12; $month++) {
            $start = 5 + ($month - 1) * 11;
            $col = fn (int $offset) => Coordinate::stringFromColumnIndex($start + $offset);
            $omset->mergeCells($col(0).'1:'.$col(8).'1')->setCellValue($col(0).'1', self::MONTHS[$month - 1]);
            $omset->mergeCells($col(0).'2:'.$col(5).'2')->setCellValue($col(0).'2', 'QUANTITY PRODUK');
            $omset->mergeCells($col(6).'2:'.$col(8).'2')->setCellValue($col(6).'2', 'OMSET');
            $omset->mergeCells($col(9).'1:'.$col(9).'3')->setCellValue($col(9).'1', 'TOTAL OMSET '.self::MONTHS[$month - 1]);
            foreach (['R8', 'SP20', 'SP30'] as $i => $code) {
                $omset->setCellValue([$start + $i * 2, 3], $code.' STOK');
                $omset->setCellValue([$start + $i * 2 + 1, 3], 'LAKU');
                $omset->setCellValue([$start + 6 + $i, 3], $code);
            }
            $omset->getColumnDimension($col(10))->setWidth(3);
        }
        foreach (['EG1:ER2' => 'INTERVAL KUNJUNGAN TOKO '.$year, 'ES1:ES3' => 'TOTAL INTERVAL', 'EU1:EX2' => 'TOTAL OMSET '.$year, 'EZ1:FC2' => 'TOTAL QUANTITY '.$year] as $range => $label) {
            $omset->mergeCells($range)->setCellValue(explode(':', $range)[0], $label);
        }
        foreach (['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGS', 'SEP', 'OKT', 'NOV', 'DES'] as $i => $label) {
            $omset->setCellValue([137 + $i, 3], $label);
        }
        foreach (['EU', 'EZ'] as $first) {
            $start = Coordinate::columnIndexFromString($first);
            foreach (['R8', 'SP20', 'SP30', 'TOTAL'] as $i => $label) {
                $omset->setCellValue([$start + $i, 3], $label);
            }
        }
        $omset->setCellValue('B4', 'TOTAL');
        $r = 5;
        foreach ($rows as $entry) {
            $store = $entry['store'];
            $d = $r - 3;
            foreach (['A' => $store->note_no ?? '00', 'B' => $store->name, 'C' => $store->address ?? '', 'D' => $store->village ?? '', 'E' => $store->district ?? '', 'F' => $store->city ?? '', 'G' => $store->remarks ?? '', 'H' => $store->coordinates ?? ''] as $c => $value) {
                $data->setCellValueExplicit($c.$d, $value, DataType::TYPE_STRING);
            }
            $omset->setCellValueExplicit('A'.$r, $store->note_no ?? '00', DataType::TYPE_STRING);
            $omset->setCellValueExplicit('B'.$r, $store->name, DataType::TYPE_STRING);
            $omset->setCellValueExplicit('C'.$r, $store->district ?? '', DataType::TYPE_STRING);
            $totals = ['sold' => [0, 0, 0], 'omzet' => [0, 0, 0]];
            foreach ($entry['months'] as $month => $values) {
                $start = 5 + ($month - 1) * 11;
                foreach (['R8', 'SP20', 'SP30'] as $i => $code) {
                    $omset->setCellValue([$start + $i * 2, $r], $values['stock'][$code]);
                    $omset->setCellValue([$start + $i * 2 + 1, $r], $values['sold'][$code]);
                    $omset->setCellValue([$start + 6 + $i, $r], $values['omzet'][$code]);
                    foreach (array_keys($totals) as $key) {
                        $totals[$key][$i] += $values[$key][$code];
                    }
                }
                $first = Coordinate::stringFromColumnIndex($start + 6).$r;
                $last = Coordinate::stringFromColumnIndex($start + 8).$r;
                $omset->setCellValueExplicit([$start + 9, $r], '=SUM('.$first.':'.$last.')', DataType::TYPE_FORMULA);
                $omset->setCellValue([136 + $month, $r], $values['interval']);
            }
            $omset->setCellValueExplicit('ES'.$r, '=SUM(EG'.$r.':ER'.$r.')', DataType::TYPE_FORMULA);
            foreach (['omzet' => 151, 'sold' => 156] as $key => $first) {
                foreach ($totals[$key] as $i => $value) {
                    $omset->setCellValue([$first + $i, $r], $value);
                }
                $omset->setCellValue([$first + 3, $r], array_sum($totals[$key]));
            }
            $r++;
        }
        $last = max(5, $r - 1);
        for ($c = 5; $c <= 159; $c++) {
            if (($c < 137 && ($c - 5) % 11 === 10) || in_array($c, [150, 155])) {
                continue;
            }
            $column = Coordinate::stringFromColumnIndex($c);
            $omset->setCellValueExplicit($column.'4', '=SUM('.$column.'5:'.$column.$last.')', DataType::TYPE_FORMULA);
        }
        foreach ([$data, $omset] as $sheet) {
            $header = $sheet === $data ? 'A1:H1' : 'A1:FC3';
            $sheet->getStyle($header)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '24634D']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ]);
            $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setFitToWidth(1)->setFitToHeight(0);
        }
        $dataLast = max(2, $r - 4);
        $data->freezePane('C2')->setAutoFilter('A1:H'.$dataLast);
        foreach (['A' => 12, 'B' => 32, 'C' => 46, 'D' => 22, 'E' => 22, 'F' => 22, 'G' => 12, 'H' => 18] as $c => $width) {
            $data->getColumnDimension($c)->setWidth($width);
        }
        $data->getStyle('A2:H'.$dataLast)->getAlignment()->setWrapText(true);
        $omset->freezePane('E5');
        $omset->getColumnDimension('A')->setWidth(12);
        $omset->getColumnDimension('B')->setWidth(32);
        $omset->getColumnDimension('C')->setWidth(22);
        $omset->getColumnDimension('D')->setWidth(3);
        $omset->getDefaultColumnDimension()->setWidth(13);
        $omset->getRowDimension(1)->setRowHeight(30);
        $omset->getRowDimension(3)->setRowHeight(30);
        $omset->getStyle('E4:FC'.$last)->getNumberFormat()->setFormatCode('#,##0');
        $omset->getStyle('A4:FC4')->getFont()->setBold(true);
        $omset->getStyle('A4:FC4')->getFill()->setFillType('solid')->getStartColor()->setRGB('DDEACD');
        $omset->getStyle('EG5:ES'.$last)->getFill()->setFillType('solid')->getStartColor()->setRGB('FFF2CC');
        $omset->getStyle('A4:FC'.$last)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('DCE5DF');
        $book->getProperties()->setCreator('CASINDO')->setTitle('DATA TOKO DAN OMSET '.$year);
        $directory = storage_path('app/private/report-exports');
        File::ensureDirectoryExists($directory);
        $path = $directory.'/'.bin2hex(random_bytes(12)).'.xlsx';
        try {
            (new Xlsx($book))->save($path);
        } finally {
            $book->disconnectWorksheets();
        }

        return $path;
    }
}
