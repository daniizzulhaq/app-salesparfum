<?php

namespace App\Actions\Sales;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use LogicException;

class GenerateInvoiceNumber
{
    /**
     * Nomor berikutnya untuk tanggal tersebut, contoh PRF-20261221-0001.
     *
     * Upsert mengunci baris penghitung hari itu sampai transaksi database selesai,
     * jadi dua penjualan bersamaan mengantre dan tidak mungkin mendapat nomor sama.
     */
    public function handle(CarbonInterface $date): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Nomor invoice harus dibuat di dalam DB::transaction.');
        }

        $day = $date->toDateString();

        DB::table('invoice_sequences')->upsert(
            [['date' => $day, 'last_number' => 1]],
            ['date'],
            ['last_number' => DB::raw('last_number + 1')],
        );

        $number = DB::table('invoice_sequences')->where('date', $day)->lockForUpdate()->value('last_number');

        return sprintf('PRF-%s-%04d', $date->format('Ymd'), $number);
    }
}
