<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Targets\SaveTargetsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveTargetsRequest;
use App\Models\SalesTarget;
use App\Models\User;
use App\Services\TargetProgress;
use App\Support\MonthInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TargetController extends Controller
{
    public function index(Request $request, TargetProgress $targets): View
    {
        $this->authorize('manage', SalesTarget::class);

        $month = MonthInput::from($request);

        return view('admin.targets.index', [
            'month' => $month,
            'employees' => User::query()->karyawan()->active()->orderBy('name')->get(),
            'progress' => $targets->forMonth($month),
        ]);
    }

    public function update(SaveTargetsRequest $request, SaveTargetsAction $saveTargets): RedirectResponse
    {
        $this->authorize('manage', SalesTarget::class);

        $saveTargets->handle($request->month(), $request->amounts());

        return redirect()->route('admin.targets.index', ['bulan' => $request->month()->format('Y-m')])->with('toast', 'Disimpan');
    }
}
