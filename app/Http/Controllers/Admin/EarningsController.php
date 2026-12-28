<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Attendances\RecordAttendanceAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AddAttendanceRequest;
use App\Http\Requests\Admin\UpdateAttendancesRequest;
use App\Models\Attendance;
use App\Models\IncentiveScheme;
use App\Models\User;
use App\Services\Earnings;
use App\Support\MonthInput;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Insentif dan uang harian semua sales per bulan. */
class EarningsController extends Controller
{
    public function index(Request $request, Earnings $earnings): View
    {
        $this->authorize('manage', Attendance::class);

        $month = MonthInput::from($request);

        return view('admin.earnings.index', ['month' => $month, 'earnings' => $earnings->forMonth($month)]);
    }

    public function show(Request $request, User $employee, Earnings $earnings): View
    {
        $this->authorize('manage', Attendance::class);
        abort_unless($employee->isKaryawan(), 404);

        $month = MonthInput::from($request);

        return view('admin.earnings.show', [
            'month' => $month,
            'employee' => $employee,
            // Karyawan nonaktif tanpa aktivitas di bulan ini tidak punya baris.
            'earning' => $earnings->forMonth($month, $employee->id)->get($employee->id),
            'productMax' => IncentiveScheme::latestScheme()->product_max,
        ]);
    }

    /** Menimpa rate, makan, bensin, dan jumlah produk per hari. Isian kosong kembali ikut aturan. */
    public function update(UpdateAttendancesRequest $request, User $employee): RedirectResponse
    {
        $this->authorize('manage', Attendance::class);

        DB::transaction(function () use ($request, $employee): void {
            foreach ($request->days() as $id => $day) {
                $employee->attendances()->whereKey($id)->update($day);
            }
        });

        return back()->with('toast', 'Disimpan');
    }

    public function store(AddAttendanceRequest $request, User $employee, RecordAttendanceAction $recordAttendance): RedirectResponse
    {
        $this->authorize('manage', Attendance::class);
        abort_unless($employee->isKaryawan(), 404);

        $date = CarbonImmutable::parse($request->validated('date'));
        $recordAttendance->handle($employee, $date);

        return redirect()
            ->route('admin.earnings.show', ['employee' => $employee, 'bulan' => $date->format('Y-m')])
            ->with('toast', 'Hari masuk ditambahkan');
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        $this->authorize('manage', Attendance::class);

        if ($attendance->user->sales()->whereDate('sold_at', $attendance->date)->exists()) {
            return back()->with(['toast' => 'Hari yang ada penjualannya tidak bisa dihapus', 'toast_type' => 'error']);
        }

        $attendance->delete();

        return back()->with('toast', 'Dihapus');
    }
}
