<?php

use App\Http\Controllers\ApproveIzinController;
use App\Http\Controllers\AuditTrailController;
use App\Http\Controllers\AuthConfigController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\MapelController;
use App\Http\Controllers\MasterAbsensiController;
use App\Http\Controllers\MasterUserController;
use App\Http\Controllers\PeringkatController;
use App\Http\Controllers\PermohonanIzinController;
use App\Http\Controllers\QrCardController;
use App\Http\Controllers\RoleAccessController;
use App\Http\Controllers\UserGroupController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Kiosk Device Interface
Route::middleware(['auth', 'device.only'])->prefix('kiosk')->name('kiosk.')->group(function () {
    Route::get('/', [KioskController::class, 'index'])->name('index');
});

// Web Dashboard & Modular RBAC Pages
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('check.permission:dashboard,access')
        ->name('dashboard');

    Route::prefix('master-absensi')->name('master-absensi.')->group(function () {
        Route::get('/', [MasterAbsensiController::class, 'index'])
            ->middleware('check.permission:master_absensi,access')
            ->name('index');
        Route::post('/', [MasterAbsensiController::class, 'store'])
            ->middleware('check.permission:master_absensi,create')
            ->name('store');
        Route::put('/{masterAbsensi}', [MasterAbsensiController::class, 'update'])
            ->middleware('check.permission:master_absensi,update')
            ->name('update');
        Route::delete('/{masterAbsensi}', [MasterAbsensiController::class, 'destroy'])
            ->middleware('check.permission:master_absensi,delete')
            ->name('destroy');
        Route::get('/rekap', [MasterAbsensiController::class, 'rekap'])
            ->middleware('check.permission:master_absensi,read')
            ->name('rekap');
        Route::get('/cetak', [MasterAbsensiController::class, 'cetak'])
            ->middleware('check.permission:master_absensi,read')
            ->name('cetak');
        Route::get('/export-csv', [MasterAbsensiController::class, 'exportCsv'])
            ->middleware('check.permission:master_absensi,read')
            ->name('export-csv');
    });

    Route::prefix('kelas')->name('kelas.')->group(function () {
        Route::get('/', [KelasController::class, 'index'])
            ->middleware('check.permission:kelas,access')
            ->name('index');
        Route::post('/', [KelasController::class, 'store'])
            ->middleware('check.permission:kelas,create')
            ->name('store');
        Route::put('/{kela}', [KelasController::class, 'update'])
            ->middleware('check.permission:kelas,update')
            ->name('update');
        Route::delete('/{kela}', [KelasController::class, 'destroy'])
            ->middleware('check.permission:kelas,delete')
            ->name('destroy');
    });

    Route::prefix('master-mapel')->name('mapel.')->group(function () {
        Route::get('/', [MapelController::class, 'index'])
            ->middleware('check.permission:master_mapel,access')
            ->name('index');
        Route::post('/', [MapelController::class, 'store'])
            ->middleware('check.permission:master_mapel,create')
            ->name('store');
        Route::put('/{mapel}', [MapelController::class, 'update'])
            ->middleware('check.permission:master_mapel,update')
            ->name('update');
        Route::delete('/{mapel}', [MapelController::class, 'destroy'])
            ->middleware('check.permission:master_mapel,delete')
            ->name('destroy');
    });

    Route::prefix('ajukan-izin')->name('izin.')->group(function () {
        Route::get('/', [PermohonanIzinController::class, 'index'])
            ->middleware('check.permission:permohonan_izin,access')
            ->name('index');
        Route::post('/', [PermohonanIzinController::class, 'store'])
            ->middleware('check.permission:permohonan_izin,create')
            ->name('store');
        Route::put('/{permohonanIzin}', [PermohonanIzinController::class, 'update'])
            ->middleware('check.permission:permohonan_izin,update')
            ->name('update');
        Route::get('/{permohonanIzin}/lampiran', [PermohonanIzinController::class, 'downloadLampiran'])
            ->middleware('check.permission:permohonan_izin,read')
            ->name('lampiran');
        Route::delete('/{permohonanIzin}', [PermohonanIzinController::class, 'destroy'])
            ->middleware('check.permission:permohonan_izin,delete')
            ->name('destroy');
    });

    Route::prefix('approve-izin')->name('approve-izin.')->group(function () {
        Route::get('/', [ApproveIzinController::class, 'index'])
            ->middleware('check.permission:approve_izin,access')
            ->name('index');
        Route::post('/{permohonanIzin}/approve', [ApproveIzinController::class, 'approve'])
            ->middleware('check.permission:approve_izin,update')
            ->name('approve');
        Route::post('/{permohonanIzin}/reject', [ApproveIzinController::class, 'reject'])
            ->middleware('check.permission:approve_izin,update')
            ->name('reject');
    });

    Route::prefix('master-user')->name('master-user.')->group(function () {
        Route::get('/', [MasterUserController::class, 'index'])
            ->middleware('check.permission:master_user,access')
            ->name('index');
        Route::get('/{masterUser}/qr-card', [QrCardController::class, 'showJson'])
            ->middleware('check.permission:master_user,read')
            ->name('qr-card');
        Route::post('/', [MasterUserController::class, 'store'])
            ->middleware('check.permission:master_user,create')
            ->name('store');
        Route::put('/{masterUser}', [MasterUserController::class, 'update'])
            ->middleware('check.permission:master_user,update')
            ->name('update');
        Route::post('/{masterUser}/reset-face', [MasterUserController::class, 'resetFace'])
            ->middleware('check.permission:master_user,update')
            ->name('reset-face');
        Route::post('/{masterUser}/regenerate-qr', [MasterUserController::class, 'regenerateQr'])
            ->middleware('check.permission:master_user,update')
            ->name('regenerate-qr');
        Route::delete('/{masterUser}', [MasterUserController::class, 'destroy'])
            ->middleware('check.permission:master_user,delete')
            ->name('destroy');
    });

    Route::prefix('auth-config')->name('auth-config.')->group(function () {
        Route::get('/', [AuthConfigController::class, 'index'])
            ->middleware('check.permission:auth_config,access')
            ->name('index');
        Route::put('/', [AuthConfigController::class, 'update'])
            ->middleware('check.permission:auth_config,update')
            ->name('update');
        Route::post('/test-minio', [AuthConfigController::class, 'testMinio'])
            ->middleware('check.permission:auth_config,update')
            ->name('test-minio');
        Route::post('/test-email', [AuthConfigController::class, 'testEmail'])
            ->middleware('check.permission:auth_config,update')
            ->name('test-email');
        Route::post('/test-wa', [AuthConfigController::class, 'testWa'])
            ->middleware('check.permission:auth_config,update')
            ->name('test-wa');
    });

    Route::prefix('user-group')->name('user-group.')->group(function () {
        Route::get('/', [UserGroupController::class, 'index'])
            ->middleware('check.permission:user_group,access')
            ->name('index');
        Route::post('/', [UserGroupController::class, 'store'])
            ->middleware('check.permission:user_group,create')
            ->name('store');
        Route::put('/{userGroup}', [UserGroupController::class, 'update'])
            ->middleware('check.permission:user_group,update')
            ->name('update');
        Route::delete('/{userGroup}', [UserGroupController::class, 'destroy'])
            ->middleware('check.permission:user_group,delete')
            ->name('destroy');
    });

    Route::prefix('role-access')->name('role-access.')->group(function () {
        Route::get('/', [RoleAccessController::class, 'index'])
            ->middleware('check.permission:auth_config,access')
            ->name('index');
        Route::post('/', [RoleAccessController::class, 'update'])
            ->middleware('check.permission:auth_config,update')
            ->name('update');
    });

    Route::get('/audit-trail', [AuditTrailController::class, 'index'])
        ->middleware('check.permission:audit_trail,access')
        ->name('audit-trail.index');
});
