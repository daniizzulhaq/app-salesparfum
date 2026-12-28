<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetEmployeePasswordRequest;
use App\Http\Requests\Admin\SaveEmployeeRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        return view('admin.employees.index', [
            'employees' => User::query()->karyawan()->orderByDesc('is_active')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.employees.form', ['employee' => new User, 'hasHistory' => false]);
    }

    public function store(SaveEmployeeRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        User::create([...$request->validated(), 'role' => UserRole::Karyawan]);

        return redirect()->route('admin.employees.index')->with('toast', 'Disimpan');
    }

    public function edit(User $employee): View
    {
        $this->authorize('update', $employee);

        return view('admin.employees.form', ['employee' => $employee, 'hasHistory' => $this->hasHistory($employee)]);
    }

    public function update(SaveEmployeeRequest $request, User $employee): RedirectResponse
    {
        $this->authorize('update', $employee);

        $employee->update($request->validated());

        return redirect()->route('admin.employees.index')->with('toast', 'Disimpan');
    }

    /** Middleware auth.session otomatis mengeluarkan karyawan dari semua perangkat setelah password berubah. */
    public function resetPassword(ResetEmployeePasswordRequest $request, User $employee): RedirectResponse
    {
        $this->authorize('update', $employee);

        $employee->update(['password' => $request->validated('new_password')]);

        return redirect()->route('admin.employees.edit', $employee)->with('toast', 'Password diganti');
    }

    public function destroy(User $employee): RedirectResponse
    {
        $this->authorize('delete', $employee);

        if ($this->hasHistory($employee)) {
            return back()->with(['toast' => 'Karyawan yang punya riwayat kerja hanya bisa dinonaktifkan', 'toast_type' => 'error']);
        }

        $employee->delete();

        return redirect()->route('admin.employees.index')->with('toast', 'Dihapus');
    }

    private function hasHistory(User $employee): bool
    {
        return $employee->sales()->withTrashed()->exists() || $employee->attendances()->exists();
    }
}
