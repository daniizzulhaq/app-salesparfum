<?php

namespace App\Support;

final class Rupiah
{
    /** 1250000 menjadi "Rp 1.250.000" (spasi tak terputus agar tidak pecah baris). */
    public static function format(int $amount): string
    {
        return ($amount < 0 ? '-' : '')."Rp\u{00A0}".number_format(abs($amount), 0, ',', '.');
    }

    /** Isian "1.250.000" menjadi "1250000"; isian yang bukan angka dibiarkan agar ditolak validasi. */
    public static function parse(mixed $input): mixed
    {
        if (! is_string($input)) {
            return $input;
        }

        $digits = str_replace(['.', ' '], '', $input);

        return ctype_digit($digits) ? $digits : $input;
    }
}
