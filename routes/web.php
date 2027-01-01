<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EarningsController as AdminEarningsController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\IncentiveSchemeController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\RecapController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SaleController as AdminSaleController;
use App\Http\Controllers\Admin\StoreController;
use App\Http\Controllers\Admin\TargetController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\FieldReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Sales\AttendanceController;
use App\Http\Controllers\Sales\EarningsController;
use App\Http\Controllers\Sales\HomeController;
use App\Http\Controllers\Sales\SaleController;
use App\Http\Controllers\Sales\StoreLookupController;
use App\Http\Controllers\StoreWorkbookController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:30,1');
});

Route::middleware('auth')->post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

Route::middleware(['auth', 'auth.session', 'active'])->group(function () {
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::middleware('role:karyawan')->prefix('sales')->name('sales.')->group(function () {
        Route::get('/', HomeController::class)->name('home');
        Route::get('/data-toko', StoreLookupController::class)->name('stores.lookup');
        Route::get('/data-toko/excel', [StoreWorkbookController::class, 'excel'])->name('stores.excel');

        Route::get('/laporan', [FieldReportController::class, 'index'])->name('field-reports.index');
        Route::get('/laporan/baru', [FieldReportController::class, 'create'])->name('field-reports.create');
        Route::post('/laporan', [FieldReportController::class, 'store'])->name('field-reports.store');
        Route::get('/laporan/{fieldReport}', [FieldReportController::class, 'show'])->name('field-reports.show');
        Route::get('/laporan/{fieldReport}/ubah', [FieldReportController::class, 'edit'])->name('field-reports.edit');
        Route::put('/laporan/{fieldReport}', [FieldReportController::class, 'update'])->name('field-reports.update');
        Route::get('/laporan/{fieldReport}/excel', [FieldReportController::class, 'excel'])->name('field-reports.excel');
        Route::get('/laporan/{fieldReport}/pdf', [FieldReportController::class, 'pdf'])->name('field-reports.pdf');

        Route::post('/masuk', [AttendanceController::class, 'store'])->name('attendance');
        Route::get('/pendapatan', EarningsController::class)->name('earnings');

        Route::get('/jual', [SaleController::class, 'create'])->name('create');
        Route::post('/jual', [SaleController::class, 'store'])->name('store');
        Route::get('/jual/{sale}/berhasil', [SaleController::class, 'success'])->name('success');

        Route::get('/riwayat', [SaleController::class, 'index'])->name('history');
        Route::get('/riwayat/{sale}', [SaleController::class, 'show'])->name('history.show');
        Route::get('/riwayat/{sale}/ubah', [SaleController::class, 'edit'])->name('history.edit');
        Route::put('/riwayat/{sale}', [SaleController::class, 'update'])->name('history.update');
        Route::delete('/riwayat/{sale}', [SaleController::class, 'destroy'])->name('history.destroy');
    });

    Route::middleware('role:super_admin')->prefix('admin')->name('admin.')->group(function () {
        Route::view('/lainnya', 'admin.more')->name('more');
        Route::get('/data-toko/excel', [StoreWorkbookController::class, 'excel'])->name('stores.excel');
        Route::post('/data-toko/import', [StoreWorkbookController::class, 'import'])->name('stores.import');
        Route::resource('data-toko', StoreController::class)->parameters(['data-toko' => 'store'])->names('stores')->except(['show', 'destroy']);

        Route::get('/laporan-sales', [FieldReportController::class, 'index'])->name('field-reports.index');
        Route::get('/laporan-sales/{fieldReport}', [FieldReportController::class, 'show'])->name('field-reports.show');
        Route::post('/laporan-sales/{fieldReport}/periksa', [FieldReportController::class, 'review'])->name('field-reports.review');
        Route::get('/laporan-sales/{fieldReport}/excel', [FieldReportController::class, 'excel'])->name('field-reports.excel');
        Route::get('/laporan-sales/{fieldReport}/pdf', [FieldReportController::class, 'pdf'])->name('field-reports.pdf');

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');

        Route::resource('transaksi', AdminSaleController::class)
            ->parameters(['transaksi' => 'sale'])->names('sales')->except(['create', 'store']);

        Route::get('/insentif', [AdminEarningsController::class, 'index'])->name('earnings.index');
        Route::get('/insentif/aturan', [IncentiveSchemeController::class, 'edit'])->name('earnings.scheme');
        Route::put('/insentif/aturan', [IncentiveSchemeController::class, 'update'])->name('earnings.scheme.update');
        Route::get('/insentif/{employee}', [AdminEarningsController::class, 'show'])->name('earnings.show');
        Route::put('/insentif/{employee}', [AdminEarningsController::class, 'update'])->name('earnings.update');
        Route::post('/insentif/{employee}/hari', [AdminEarningsController::class, 'store'])->name('earnings.days.store');
        Route::delete('/insentif/hari/{attendance}', [AdminEarningsController::class, 'destroy'])->name('earnings.days.destroy');

        Route::resource('produk', ProductController::class)
            ->parameters(['produk' => 'product'])->names('products')->except('show');

        Route::put('/karyawan/{employee}/password', [EmployeeController::class, 'resetPassword'])->name('employees.password');
        Route::resource('karyawan', EmployeeController::class)
            ->parameters(['karyawan' => 'employee'])->names('employees')->except('show');

        Route::get('/target', [TargetController::class, 'index'])->name('targets.index');
        Route::put('/target', [TargetController::class, 'update'])->name('targets.update');

        Route::get('/rekap', RecapController::class)->name('recap.index');

        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/excel', [ReportController::class, 'excel'])->name('reports.excel');
        Route::get('/laporan/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
    });
});

// Katalog komponen UI, hanya di komputer development.
if (app()->isLocal()) {
    Route::view('/komponen', 'components-preview')->name('components');
}
