<?php

use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\PayrollPeriodController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\SalaryReviewController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // 1. Dashboard Terpadu
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 2. Master Data Dinamis
    Route::resource('master-data', MasterDataController::class)
        ->parameters(['master-data' => 'masterDatum'])
        ->except(['show']);

    // 3. Data Pegawai & Payroll Engine
    Route::post('/pegawai/clone-period', [PegawaiController::class, 'clonePeriod'])->name('pegawai.clone-period');
    Route::get('/pegawai/export-excel', [PegawaiController::class, 'exportExcel'])->name('pegawai.export-excel');
    Route::get('/pegawai/{pegawai}/slip-pdf', [PegawaiController::class, 'slipPdf'])->name('pegawai.slip-pdf');
    Route::get('/pegawai/{pegawai}/sk-file', [PegawaiController::class, 'downloadSkFile'])->name('pegawai.sk-file');
    Route::get('/pegawai/{pegawai}/kontrak-file', [PegawaiController::class, 'downloadKontrakFile'])->name('pegawai.kontrak-file');
    Route::post('/pegawai/{pegawai}/ubah-jabatan-struktural', [PegawaiController::class, 'updateJabatanStruktural'])->name('pegawai.ubah-jabatan-struktural');
    Route::resource('pegawai', PegawaiController::class);

    // 4. Perencanaan & Peninjauan Penggajian Terpadu (Tabel Khusus payroll_plan_items)
    Route::get('/perencanaan-penggajian', [PayrollPeriodController::class, 'index'])->name('perencanaan-penggajian.index');
    Route::post('/perencanaan-penggajian', [PayrollPeriodController::class, 'store'])->name('perencanaan-penggajian.store');
    Route::get('/perencanaan-penggajian/{payrollPeriod}', [PayrollPeriodController::class, 'show'])->name('perencanaan-penggajian.show');
    Route::patch('/perencanaan-penggajian/{payrollPeriod}/status', [PayrollPeriodController::class, 'updateStatus'])->name('perencanaan-penggajian.update-status');
    Route::post('/perencanaan-penggajian/{payrollPeriod}/salin', [PayrollPeriodController::class, 'copyFrom'])->name('perencanaan-penggajian.copy');
    Route::post('/perencanaan-penggajian/{payrollPeriod}/terapkan-semua', [PayrollPeriodController::class, 'applyAllChanges'])->name('perencanaan-penggajian.apply-all');
    Route::put('/perencanaan-penggajian/{payrollPeriod}/item/{item}', [PayrollPeriodController::class, 'updateItem'])->name('perencanaan-penggajian.update-item');
    Route::post('/perencanaan-penggajian/{payrollPeriod}/item/{item}/reset', [PayrollPeriodController::class, 'resetItem'])->name('perencanaan-penggajian.reset-item');
    Route::post('/perencanaan-penggajian/{payrollPeriod}/item/{item}/terapkan', [PayrollPeriodController::class, 'applyItem'])->name('perencanaan-penggajian.apply-item');
    Route::delete('/perencanaan-penggajian/{payrollPeriod}/item/{item}', [PayrollPeriodController::class, 'destroyItem'])->name('perencanaan-penggajian.destroy-item');
    Route::delete('/perencanaan-penggajian/{payrollPeriod}', [PayrollPeriodController::class, 'destroy'])->name('perencanaan-penggajian.destroy');

    // 5. Endpoint Peninjauan Gaji per Pegawai (tetap aktif untuk Detail Pegawai)
    Route::get('/peninjauan-gaji', [SalaryReviewController::class, 'index'])->name('peninjauan-gaji.index');
    Route::post('/peninjauan-gaji/{pegawai}', [SalaryReviewController::class, 'save'])->name('peninjauan-gaji.save');
    Route::post('/peninjauan-gaji/{pegawai}/submit', [SalaryReviewController::class, 'submit'])->name('peninjauan-gaji.submit');
    Route::post('/peninjauan-gaji/{pegawai}/approve', [SalaryReviewController::class, 'approve'])->name('peninjauan-gaji.approve');
    Route::post('/peninjauan-gaji/{pegawai}/reject', [SalaryReviewController::class, 'reject'])->name('peninjauan-gaji.reject');
    Route::post('/peninjauan-gaji/{pegawai}/apply', [SalaryReviewController::class, 'apply'])->name('peninjauan-gaji.apply');
    Route::delete('/peninjauan-gaji/{pegawai}', [SalaryReviewController::class, 'destroy'])->name('peninjauan-gaji.destroy');

    // 6. Laporan Gaji & Tunjangan
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/cetak', [LaporanController::class, 'printPdf'])->name('laporan.print');
    Route::get('/laporan/export-payroll-pdf', [LaporanController::class, 'exportPayrollPdf'])->name('laporan.export-payroll-pdf');
    Route::get('/laporan/export-excel', [LaporanController::class, 'exportExcel'])->name('laporan.export-excel');

    // 7. Pengaturan
    Route::resource('users', UserController::class)->except(['show']);
    Route::get('/account/password', [PasswordController::class, 'edit'])->name('account.password.edit');
    Route::put('/account/password', [PasswordController::class, 'update'])->name('account.password.update');

    // 8. Audit Log
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
});