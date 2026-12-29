<?php

use App\Http\Controllers\ApproveIzinController;
use App\Http\Controllers\AuditTrailController;
use App\Http\Controllers\AuthConfigController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JadwalKelasController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\MapelController;
use App\Http\Controllers\MasterAbsensiController;
use App\Http\Controllers\MasterUserController;
use App\Http\Controllers\PermohonanIzinController;
use App\Http\Controllers\QrCardController;
use App\Http\Controllers\RoleAccessController;
use App\Http\Controllers\SettingMenuController;
use App\Http\Controllers\UserGroupController;
use Illuminate\Support\Facades\Route;

// Public & Auth Routes
Route::get('/', fn () => redirect()->route('login'));
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Kiosk Device Routes (Exclusive: Device / Admin)
Route::prefix('v1/kiosk')->name('v1.kiosk.')->middleware(['auth', 'device.only'])->group(function () {
    Route::get('/', [KioskController::class, 'index'])->name('index');
});

// User & Modular RBAC Routes (Middleware dipasang sekali di atas)
Route::prefix('v1')->name('v1.')->middleware(['auth', 'check.permission'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/export-pdf', [DashboardController::class, 'exportPdf'])->name('dashboard.export-pdf');

    Route::prefix('master-absensi')->name('master-absensi.')->group(function () {
        Route::get('/', [MasterAbsensiController::class, 'index'])->name('index');
        Route::post('/', [MasterAbsensiController::class, 'store'])->name('store');
        Route::put('/{masterAbsensi}', [MasterAbsensiController::class, 'update'])->name('update');
        Route::delete('/{masterAbsensi}', [MasterAbsensiController::class, 'destroy'])->name('destroy');
        Route::get('/rekap', [MasterAbsensiController::class, 'rekap'])->name('rekap');
        Route::get('/cetak', [MasterAbsensiController::class, 'cetak'])->name('cetak');
        Route::get('/export-csv', [MasterAbsensiController::class, 'exportCsv'])->name('export-csv');
    });

    Route::prefix('kelas')->name('kelas.')->group(function () {
        Route::get('/', [KelasController::class, 'index'])->name('index');
        Route::post('/', [KelasController::class, 'store'])->name('store');
        Route::put('/{kela}', [KelasController::class, 'update'])->name('update');
        Route::delete('/{kela}', [KelasController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('master-mapel')->name('mapel.')->group(function () {
        Route::get('/', [MapelController::class, 'index'])->name('index');
        Route::post('/', [MapelController::class, 'store'])->name('store');
        Route::put('/{mapel}', [MapelController::class, 'update'])->name('update');
        Route::delete('/{mapel}', [MapelController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('master-jadwal')->name('jadwal.')->group(function () {
        Route::get('/', [JadwalKelasController::class, 'index'])->name('index');
        Route::post('/', [JadwalKelasController::class, 'store'])->name('store');
        Route::put('/{jadwalKelas}', [JadwalKelasController::class, 'update'])->name('update');
        Route::delete('/{jadwalKelas}', [JadwalKelasController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('ajukan-izin')->name('izin.')->group(function () {
        Route::get('/', [PermohonanIzinController::class, 'index'])->name('index');
        Route::post('/', [PermohonanIzinController::class, 'store'])->name('store');
        Route::put('/{permohonanIzin}', [PermohonanIzinController::class, 'update'])->name('update');
        Route::get('/{permohonanIzin}/lampiran', [PermohonanIzinController::class, 'downloadLampiran'])->name('lampiran');
        Route::delete('/{permohonanIzin}', [PermohonanIzinController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('approve-izin')->name('approve-izin.')->group(function () {
        Route::get('/', [ApproveIzinController::class, 'index'])->name('index');
        Route::post('/{permohonanIzin}/approve', [ApproveIzinController::class, 'approve'])->name('approve');
        Route::post('/{permohonanIzin}/reject', [ApproveIzinController::class, 'reject'])->name('reject');
    });

    Route::get('/audit-trail', [AuditTrailController::class, 'index'])->name('audit-trail.index');
    Route::get('/audit-trail/export-pdf', [AuditTrailController::class, 'exportPdf'])->name('audit-trail.export-pdf');
});

// Admin-Exclusive Routes (Middleware dipasang sekali di atas)
Route::prefix('v1/admin')->name('v1.')->middleware(['auth', 'admin.only', 'check.permission'])->group(function () {
    Route::prefix('auth-config')->name('auth-config.')->group(function () {
        Route::get('/', [AuthConfigController::class, 'index'])->name('index');
        Route::put('/', [AuthConfigController::class, 'update'])->name('update');
        Route::post('/test-minio', [AuthConfigController::class, 'testMinio'])->name('test-minio');
        Route::get('/minio/list', [AuthConfigController::class, 'minioList'])->name('minio.list');
        Route::get('/minio/view', [AuthConfigController::class, 'minioView'])->name('minio.view');
        Route::get('/minio/download', [AuthConfigController::class, 'minioDownload'])->name('minio.download');
        Route::get('/minio/backup', [AuthConfigController::class, 'minioBackup'])->name('minio.backup');
        Route::post('/test-email', [AuthConfigController::class, 'testEmail'])->name('test-email');
        Route::post('/test-wa', [AuthConfigController::class, 'testWa'])->name('test-wa');
        Route::get('/wa/status', [AuthConfigController::class, 'waStatus'])->name('wa.status');
        Route::post('/wa/qr', [AuthConfigController::class, 'waQr'])->name('wa.qr');
        Route::post('/wa/logout', [AuthConfigController::class, 'waLogout'])->name('wa.logout');
    });

    Route::prefix('master-user')->name('master-user.')->group(function () {
        Route::get('/', [MasterUserController::class, 'index'])->name('index');
        Route::get('/{masterUser}/qr-card', [QrCardController::class, 'showJson'])->name('qr-card');
        Route::post('/', [MasterUserController::class, 'store'])->name('store');
        Route::put('/{masterUser}', [MasterUserController::class, 'update'])->name('update');
        Route::post('/{masterUser}/reset-face', [MasterUserController::class, 'resetFace'])->name('reset-face');
        Route::post('/{masterUser}/regenerate-qr', [MasterUserController::class, 'regenerateQr'])->name('regenerate-qr');
        Route::delete('/{masterUser}', [MasterUserController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('user-group')->name('user-group.')->group(function () {
        Route::get('/', [UserGroupController::class, 'index'])->name('index');
        Route::post('/', [UserGroupController::class, 'store'])->name('store');
        Route::put('/{userGroup}', [UserGroupController::class, 'update'])->name('update');
        Route::delete('/{userGroup}', [UserGroupController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('role-access')->name('role-access.')->group(function () {
        Route::get('/', [RoleAccessController::class, 'index'])->name('index');
        Route::post('/', [RoleAccessController::class, 'update'])->name('update');
    });

    Route::prefix('setting-menu')->name('setting-menu.')->group(function () {
        Route::get('/', [SettingMenuController::class, 'index'])->name('index');
        Route::post('/', [SettingMenuController::class, 'store'])->name('store');
        Route::put('/{menu}', [SettingMenuController::class, 'update'])->name('update');
        Route::post('/{menu}/reorder', [SettingMenuController::class, 'reorder'])->name('reorder');
        Route::delete('/{menu}', [SettingMenuController::class, 'destroy'])->name('destroy');
    });
});
