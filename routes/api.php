<?php

use App\Http\Controllers\DeviceAttendanceController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');

Route::post('/device-attendances', [DeviceAttendanceController::class, 'store'])
    ->middleware('throttle:120,1')
    ->name('device.attendances.store');
