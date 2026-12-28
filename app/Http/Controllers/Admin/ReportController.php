<?php

namespace App\Http\Controllers\Admin;

use App\Exports\SalesReportExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\PeriodRequest;
use App\Models\Sale;
use App\Models\User;
use App\Services\SalesReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    /** Batas daftar transaksi di PDF, supaya tidak kehabisan memori di shared hosting. */
    private const PDF_MAX_SALES = 500;

    public function index(PeriodRequest $request): View
    {
        $this->authorize('viewReports', Sale::class);

        return view('admin.reports.index', [
            'employees' => User::query()->karyawan()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function excel(PeriodRequest $request): BinaryFileResponse
    {
        $this->authorize('viewReports', Sale::class);

        $report = $this->report($request);

        return Excel::download(new SalesReportExport($report, $this->employeeName($report)), $this->filename($report, 'xlsx'));
    }

    public function pdf(PeriodRequest $request): Response
    {
        $this->authorize('viewReports', Sale::class);

        $this->raiseMemoryLimit();

        $report = $this->report($request);
        $totals = $report->totals();
        $tooMany = $totals['count'] > self::PDF_MAX_SALES;

        return Pdf::loadView('admin.reports.pdf', [
            'report' => $report,
            'employeeName' => $this->employeeName($report),
            'totals' => $totals,
            'daily' => $report->daily(),
            'monthly' => $report->monthly(),
            'employees' => $report->byEmployee(),
            'products' => $report->byProduct(perSize: true),
            'tooMany' => $tooMany,
            'sales' => $tooMany ? collect() : $report->sales()->with(['items', 'user'])->oldest('sold_at')->oldest('id')->get(),
        ])->setPaper('a4')->download($this->filename($report, 'pdf'));
    }

    /** Dompdf butuh sekitar 100 MB untuk 500 transaksi; batas bawaan hosting sering hanya 128 MB. */
    private function raiseMemoryLimit(): void
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($limit > 0 && $limit < 256 * 1024 * 1024) {
            @ini_set('memory_limit', '256M');
        }
    }

    private function report(PeriodRequest $request): SalesReport
    {
        return new SalesReport($request->period('month'), $request->employeeId());
    }

    private function employeeName(SalesReport $report): string
    {
        return $report->userId ? User::query()->findOrFail($report->userId)->name : 'Semua karyawan';
    }

    private function filename(SalesReport $report, string $extension): string
    {
        return "laporan-penjualan-{$report->period->start->toDateString()}-{$report->period->end->toDateString()}.{$extension}";
    }
}
