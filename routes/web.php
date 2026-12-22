<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanySwitchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\MobileAttendanceController;
use App\Http\Controllers\OvertimeController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QueueMonitorController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'forgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::post('/company/switch', [CompanySwitchController::class, 'store'])->name('company.switch');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile/password', [ProfileController::class, 'edit'])->name('profile.password.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->whereNumber('employee')->name('employees.show');

    Route::middleware('role:admin,hr')->group(function () {
        Route::get('/employees/create', [EmployeeController::class, 'create'])->middleware('permission:employees.manage')->name('employees.create');
        Route::post('/employees', [EmployeeController::class, 'store'])->middleware('permission:employees.manage')->name('employees.store');
        Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->whereNumber('employee')->middleware('permission:employees.manage')->name('employees.edit');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->whereNumber('employee')->middleware('permission:employees.manage')->name('employees.update');
        Route::post('/employees/{employee}/contracts', [EmployeeController::class, 'storeContract'])->middleware('permission:employees.manage')->name('employees.contracts.store');

        Route::get('/attendance/create', [AttendanceController::class, 'create'])->middleware('permission:attendance.manage')->name('attendance.create');
        Route::post('/attendance', [AttendanceController::class, 'store'])->middleware('permission:attendance.manage')->name('attendance.store');
        Route::get('/attendance/{attendance}/edit', [AttendanceController::class, 'edit'])->middleware('permission:attendance.manage')->name('attendance.edit');
        Route::put('/attendance/{attendance}', [AttendanceController::class, 'update'])->middleware('permission:attendance.manage')->name('attendance.update');
        Route::delete('/attendance/{attendance}', [AttendanceController::class, 'destroy'])->middleware('permission:attendance.manage')->name('attendance.destroy');
    });

    Route::get('/m/absen', [MobileAttendanceController::class, 'show'])->name('mobile.attendance');
    Route::get('/m/absen/status', [MobileAttendanceController::class, 'status'])->name('mobile.status');
    Route::post('/m/absen/photo-url', [MobileAttendanceController::class, 'photoUploadUrl'])->name('mobile.photo-url');
    Route::post('/m/absen/clock-in', [MobileAttendanceController::class, 'clockIn'])->name('mobile.clock-in');
    Route::post('/m/absen/clock-out', [MobileAttendanceController::class, 'clockOut'])->name('mobile.clock-out');
    Route::post('/m/absen/kpi-target', [MobileAttendanceController::class, 'updateKpiTarget'])->name('mobile.kpi-target');
    Route::post('/m/absen/kpi-result', [MobileAttendanceController::class, 'updateKpiResult'])->name('mobile.kpi-result');

    Route::middleware(['role:admin,hr,manager', 'permission:attendance.approve'])->group(function () {
        Route::post('/attendance/{attendance}/supervisor-score', [AttendanceController::class, 'supervisorScore'])->name('attendance.supervisor-score');
        Route::post('/attendance/{attendance}/approve', [AttendanceController::class, 'approve'])->name('attendance.approve');
        Route::post('/attendance/{attendance}/reject', [AttendanceController::class, 'reject'])->name('attendance.reject');
    });

    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance/clock-in', [AttendanceController::class, 'clockIn'])->name('attendance.clock-in');
    Route::post('/attendance/clock-out', [AttendanceController::class, 'clockOut'])->name('attendance.clock-out');

    Route::get('/leave', [LeaveController::class, 'index'])->name('leave.index');
    Route::post('/leave', [LeaveController::class, 'store'])->name('leave.store');
    Route::middleware(['role:admin,hr,manager', 'permission:leave.approve'])->group(function () {
        Route::post('/leave/{leave}/approve', [LeaveController::class, 'approve'])->name('leave.approve');
        Route::post('/leave/{leave}/reject', [LeaveController::class, 'reject'])->name('leave.reject');
    });

    Route::get('/overtime', [OvertimeController::class, 'index'])->name('overtime.index');
    Route::post('/overtime', [OvertimeController::class, 'store'])->name('overtime.store');
    Route::middleware(['role:admin,hr,manager', 'permission:overtime.approve'])->group(function () {
        Route::post('/overtime/{overtime}/approve', [OvertimeController::class, 'approve'])->name('overtime.approve');
        Route::post('/overtime/{overtime}/reject', [OvertimeController::class, 'reject'])->name('overtime.reject');
    });

    Route::get('/payroll/{payroll}/payslip', [PayrollController::class, 'payslip'])->name('payroll.payslip');

    Route::middleware(['role:admin,hr', 'permission:payroll.manage'])->group(function () {
        Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::post('/payroll', [PayrollController::class, 'store'])->name('payroll.store');
        Route::get('/payroll/{period}', [PayrollController::class, 'show'])->whereNumber('period')->name('payroll.show');
        Route::post('/payroll/{period}/process', [PayrollController::class, 'process'])->name('payroll.process');
        Route::post('/payroll/{period}/close', [PayrollController::class, 'close'])->name('payroll.close');
        Route::post('/payroll/{period}/additions', [PayrollController::class, 'storeAddition'])->name('payroll.additions.store');
        Route::delete('/payroll/{period}/additions/{addition}', [PayrollController::class, 'destroyAddition'])->name('payroll.additions.destroy');
        Route::get('/payroll/{period}/thr-suggestion/{employee}', [PayrollController::class, 'thrSuggestion'])->name('payroll.thr-suggestion');
        Route::delete('/payroll/{period}', [PayrollController::class, 'destroy'])->name('payroll.destroy');
    });

    Route::post('/reports/kpi-sync', [ReportController::class, 'pushKpi'])
        ->middleware(['role:admin,hr', 'permission:payroll.manage'])
        ->name('reports.kpi.push');
    Route::middleware(['role:admin,hr,manager', 'permission:reports.view'])->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/payroll.csv', [ReportController::class, 'payrollCsv'])->name('reports.payroll.csv');
        Route::get('/reports/attendance.csv', [ReportController::class, 'attendanceCsv'])->name('reports.attendance.csv');
        Route::get('/reports/kpi.json', [ReportController::class, 'kpiJson'])->name('reports.kpi.json');
    });

    Route::middleware(['role:admin,hr', 'permission:master.manage'])->group(function () {
        Route::get('/master', [MasterDataController::class, 'index'])->name('master.index');
        Route::post('/master/{type}', [MasterDataController::class, 'store'])->name('master.store');
        Route::put('/master/{type}/{id}', [MasterDataController::class, 'update'])->name('master.update');
        Route::delete('/master/{type}/{id}', [MasterDataController::class, 'destroy'])->name('master.destroy');
    });

    Route::middleware(['role:admin', 'permission:users.manage'])->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::put('/users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');
    });

    Route::middleware(['role:admin,hr', 'permission:logs.view'])->group(function () {
        Route::get('/logs', [ActivityLogController::class, 'index'])->name('logs.index');
    });

    Route::middleware(['role:admin,hr', 'permission:logs.view'])->group(function () {
        Route::get('/admin/queue', [QueueMonitorController::class, 'index'])->name('queue.index');
        Route::post('/admin/queue/retry-all', [QueueMonitorController::class, 'retryAll'])->name('queue.retry-all');
        Route::post('/admin/queue/{id}/retry', [QueueMonitorController::class, 'retry'])->where('id', '[^/]+')->name('queue.retry');
        Route::delete('/admin/queue/{id}', [QueueMonitorController::class, 'forget'])->where('id', '[^/]+')->name('queue.forget');
    });
});
