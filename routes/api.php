<?php

use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Middleware\CheckMaintenanceMode;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/device')->middleware(['web', 'auth', CheckMaintenanceMode::class, 'device.only'])->group(function () {
    Route::get('/config', [DeviceController::class, 'config']);
    Route::post('/verify-pin', [DeviceController::class, 'verifyPin']);
    Route::get('/users/search', [DeviceController::class, 'searchUsers']);
    Route::post('/register-face', [DeviceController::class, 'registerFace']);
    Route::post('/register-emoney', [DeviceController::class, 'registerEmoney']);
    Route::post('/regenerate-qr', [DeviceController::class, 'regenerateQr']);
    Route::post('/test-scan', [DeviceController::class, 'testScan']);
    Route::post('/scan-qr', [DeviceController::class, 'scanQr']);
    Route::post('/scan-emoney', [DeviceController::class, 'scanEmoney']);
    Route::post('/check-face-position', [DeviceController::class, 'checkFacePosition']);
    Route::post('/scan-face', [DeviceController::class, 'scanFace']);
});
