<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\FieldReport;
use App\Services\Earnings;
use App\Services\SalesReport;
use App\Services\TargetProgress;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, TargetProgress $targets, Earnings $earnings): View
    {
        $user = $request->user();

        return view('sales.home', [
            'user' => $user,
            'latestReports' => FieldReport::query()->where('user_id', $user->id)->latest('report_date')->latest('id')->limit(5)->get(),
            'today' => (new SalesReport(Period::today(), $user->id))->totals(),
            'month' => (new SalesReport(Period::month(), $user->id))->totals(),
            'target' => $targets->forMonth(CarbonImmutable::now(), $user->id)->get($user->id),
            'hasAttended' => $user->attendances()->where('date', today()->toDateString())->exists(),
            'earning' => $earnings->forMonth(CarbonImmutable::now(), $user->id)->get($user->id),
            'latest' => Sale::query()->forUser($user)->with('items')->latest('sold_at')->latest('id')->limit(5)->get(),
        ]);
    }
}
