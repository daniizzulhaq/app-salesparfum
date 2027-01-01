<?php

namespace App\Http\Controllers;

use App\Actions\FieldReports\ReviewFieldReportAction;
use App\Actions\FieldReports\SaveFieldReportAction;
use App\Http\Requests\Sales\SaveFieldReportRequest;
use App\Models\FieldReport;
use App\Models\User;
use App\Services\FieldReportExcel;
use App\Support\FieldProducts;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FieldReportController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['draft', 'submitted', 'revision', 'approved'])],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'karyawan')],
        ]);
        $admin = $request->user()->isSuperAdmin();
        $query = FieldReport::query()
            ->when(! $admin, fn (Builder $query) => $query->where('user_id', $request->user()->id))
            ->when($admin && ! empty($filters['user_id']), fn (Builder $query) => $query->where('user_id', $filters['user_id']))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['date'] ?? null, fn (Builder $query, string $date) => $query->whereDate('report_date', $date));

        return view('field-reports.index', [
            'reports' => $query->with('user')->latest('report_date')->latest('id')->paginate(20)->withQueryString(),
            'filters' => array_filter($filters), 'admin' => $admin,
            'employees' => $admin ? User::query()->karyawan()->orderBy('name')->pluck('name', 'id') : collect(),
            'pending' => FieldReport::query()->where('status', 'submitted')->when(! $admin, fn (Builder $query) => $query->where('user_id', $request->user()->id))->count(),
        ]);
    }

    public function create(Request $request)
    {
        $this->authorize('create', FieldReport::class);
        $existing = FieldReport::query()->where('user_id', $request->user()->id)->whereDate('report_date', today())->first();
        if ($existing && ! $request->boolean('new_date')) {
            return redirect()->route($existing->editable() ? 'sales.field-reports.edit' : 'sales.field-reports.show', $existing);
        }

        return $this->form(new FieldReport(['prices' => FieldProducts::prices(), 'bottle_credit_rate' => FieldProducts::BOTTLE_CREDIT]));
    }

    public function store(SaveFieldReportRequest $request, SaveFieldReportAction $save)
    {
        $report = $save->handle($request->user(), $request->validated());

        return redirect()->route('sales.field-reports.show', $report)->with('toast', $report->status === 'submitted' ? 'Laporan dikirim ke Admin' : 'Draf laporan disimpan');
    }

    public function show(FieldReport $fieldReport)
    {
        $this->authorize('view', $fieldReport);

        return view('field-reports.show', ['report' => $fieldReport->load(['user', 'reviewer'])]);
    }

    public function edit(FieldReport $fieldReport)
    {
        $this->authorize('update', $fieldReport);

        return $this->form($fieldReport);
    }

    public function update(SaveFieldReportRequest $request, FieldReport $fieldReport, SaveFieldReportAction $save)
    {
        $this->authorize('update', $fieldReport);
        $report = $save->handle($request->user(), $request->validated(), $fieldReport);

        return redirect()->route('sales.field-reports.show', $report)->with('toast', $report->status === 'submitted' ? 'Laporan dikirim ke Admin' : 'Perubahan disimpan');
    }

    public function review(Request $request, FieldReport $fieldReport, ReviewFieldReportAction $review)
    {
        $this->authorize('review', $fieldReport);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'revision'])],
            'review_note' => ['nullable', 'required_if:decision,revision', 'string', 'max:2000'],
        ]);
        $review->handle($fieldReport, $request->user(), $data['decision'], $data['review_note'] ?? null);

        return back()->with('toast', $data['decision'] === 'approve' ? 'Laporan disetujui. Penjualan masuk ke rekap.' : 'Laporan dikembalikan ke sales untuk diperbaiki.');
    }

    public function excel(FieldReport $fieldReport, FieldReportExcel $excel)
    {
        $this->authorize('view', $fieldReport);

        $path = $excel->save($fieldReport->load(['user', 'reviewer']));

        return response()->download($path, 'MASTER-SO-'.$fieldReport->report_date->format('Y-m-d').'-'.$fieldReport->user->username.'.xlsx')->deleteFileAfterSend(true);
    }

    public function pdf(FieldReport $fieldReport)
    {
        $this->authorize('view', $fieldReport);

        return Pdf::loadView('field-reports.pdf', ['report' => $fieldReport->load(['user', 'reviewer'])])
            ->setPaper('a4', 'landscape')->download('MASTER-SO-'.$fieldReport->report_date->format('Y-m-d').'.pdf');
    }

    private function form(FieldReport $report)
    {
        $initial = old() ? [
            'date' => old('date'), 'stocks' => old('stocks'), 'visits' => old('visits', []), 'memo' => old('memo', ''),
        ] : ($report->payload ?? FieldProducts::emptyPayload());

        return view('field-reports.form', [
            'report' => $report, 'initial' => $initial,
        ]);
    }
}
