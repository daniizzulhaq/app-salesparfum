<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\IncentiveScheme;
use App\Services\Earnings;
use App\Support\MonthInput;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pendapatan milik karyawan yang sedang masuk. */
class EarningsController extends Controller
{
    public function __invoke(Request $request, Earnings $earnings): View
    {
        $month = MonthInput::from($request);
        $user = $request->user();

        return view('sales.earnings', [
            'month' => $month,
            'earning' => $earnings->forMonth($month, $user->id)->get($user->id),
            'scheme' => IncentiveScheme::latestScheme(),
        ]);
    }
}
