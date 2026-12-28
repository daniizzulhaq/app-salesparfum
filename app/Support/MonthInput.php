<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

final class MonthInput
{
    /** Bulan dari query `?bulan=2026-12`; kosong atau salah berarti bulan ini. */
    public static function from(Request $request): CarbonImmutable
    {
        $input = $request->string('bulan')->value();

        return preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $input)
            ? CarbonImmutable::createFromFormat('!Y-m', $input)
            : CarbonImmutable::now()->startOfMonth();
    }
}
