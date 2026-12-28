<?php

namespace App\Http\Controllers\Sales;

use App\Actions\Attendances\RecordAttendanceAction;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function store(Request $request, RecordAttendanceAction $recordAttendance): RedirectResponse
    {
        $this->authorize('create', Attendance::class);

        $recordAttendance->handle($request->user(), now());

        return redirect()->route('sales.home')->with('toast', 'Hari masuk dicatat');
    }
}
