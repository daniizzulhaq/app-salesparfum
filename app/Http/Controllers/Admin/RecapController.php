<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\User;
use App\Services\SalesReport;
use App\Support\MonthInput;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Rekap harian (satu bulan) dan rekap bulanan (satu tahun). */
class RecapController extends Controller
{
    public function __invoke(Request $request): View
    {
        $this->authorize('viewReports', Sale::class);

        $isMonthly = $request->query('mode') === 'bulanan';
        $date = MonthInput::from($request);
        $employees = User::query()->karyawan()->orderBy('name')->pluck('name', 'id');
        $userId = $employees->has($request->integer('user_id')) ? $request->integer('user_id') : null;

        $report = new SalesReport(
            $isMonthly ? new Period($date->startOfYear(), $date->endOfYear()) : Period::month($date),
            $userId,
        );

        return view('admin.recap', [
            'isMonthly' => $isMonthly,
            'date' => $date,
            'employees' => $employees,
            'userId' => $userId,
            'totals' => $report->totals(),
            'rows' => ($isMonthly ? $report->monthly() : $report->daily())->reverse(),
        ]);
    }
}
