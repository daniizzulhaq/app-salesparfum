<?php

namespace App\Support;

/** Persen disimpan sebagai bilangan bulat per sepuluh ribu: 2,5% = 250. */
final class Percent
{
    /** Aturan validasi untuk isian seperti "2", "2,5", atau "2.75", maksimal 100. */
    public const RULE = 'regex:/^(100([.,]0{1,2})?|\d{1,2}([.,]\d{1,2})?)$/';

    public static function toBasisPoints(string $input): int
    {
        return (int) round((float) str_replace(',', '.', $input) * 100);
    }

    /** 250 menjadi "2,5". */
    public static function format(int $basisPoints): string
    {
        $text = number_format($basisPoints / 100, 2, ',', '');

        return rtrim(rtrim($text, '0'), ',');
    }
}
