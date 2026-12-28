<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PeriodRequest;
use App\Models\Sale;
use App\Models\FieldReport;
use App\Services\DashboardData;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(PeriodRequest $request, DashboardData $dashboard): View
    {
        $this->authorize('viewReports', Sale::class);

        return view('admin.dashboard', ['data' => $dashboard->for($request->period()), 'pendingReports' => FieldReport::query()->where('status', 'submitted')->count()]);
    }

    public function data(PeriodRequest $request, DashboardData $dashboard): JsonResponse
    {
        $this->authorize('viewReports', Sale::class);

        return response()->json($dashboard->for($request->period()))->header('Cache-Control', 'no-store');
    }
}
