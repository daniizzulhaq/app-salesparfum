<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveIncentiveSchemeRequest;
use App\Models\Attendance;
use App\Models\IncentiveScheme;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Tabel rate, uang makan, bensin, produk, dan bonus. */
class IncentiveSchemeController extends Controller
{
    public function edit(): View
    {
        $this->authorize('manage', Attendance::class);

        $schemes = IncentiveScheme::query()->orderByDesc('effective_from')->get();

        return view('admin.earnings.scheme', ['scheme' => $schemes->firstOrFail(), 'schemes' => $schemes]);
    }

    /** Tanggal berlaku yang sama menimpa aturan itu; tanggal baru menyimpan aturan baru. */
    public function update(SaveIncentiveSchemeRequest $request): RedirectResponse
    {
        $this->authorize('manage', Attendance::class);

        IncentiveScheme::query()->updateOrCreate(['effective_from' => $request->validated('effective_from')], $request->schemeData());

        return redirect()->route('admin.earnings.index')->with('toast', 'Aturan disimpan');
    }
}
