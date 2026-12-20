<?php

use App\Http\Controllers\DeviceAttendanceController;
use Illuminate\Support\Facades\Route;

Route::post('/device-attendances', [DeviceAttendanceController::class, 'store'])
    ->middleware('throttle:120,1')
    ->name('device.attendances.store');
