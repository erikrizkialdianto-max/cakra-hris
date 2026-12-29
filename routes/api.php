<?php

use App\Http\Controllers\DeviceAttendanceController;
use App\Http\Controllers\HealthController;
use App\Services\KpiSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');

// Trigger push KPI dari aplikasi pendamping (WA-Pulse) memakai Bearer
// KPI_SYNC_TOKEN yang sama dengan yang dipakai penerima di sana.
Route::post('/kpi-sync', function (Request $request, KpiSyncService $service) {
    $token = (string) config('services.kpi_sync.token', '');
    $bearer = $request->bearerToken() ?? '';
    if ($token === '' || ! hash_equals(hash('sha256', $token), hash('sha256', $bearer))) {
        return response()->json(['ok' => false, 'error' => 'Token KPI sync tidak valid.'], 401);
    }
    $validated = $request->validate(['periode' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/']]);
    try {
        $results = $service->push($validated['periode']);
    } catch (Throwable $e) {
        return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
    }

    return response()->json(['ok' => true, 'periode' => $validated['periode'], 'results' => $results]);
})->middleware('throttle:10,1')->name('kpi.sync.trigger');

// Baca payload KPI tanpa mengirim (untuk pratinjau/double-check aplikasi
// pendamping seperti BD Workspace sebelum menulis ke Sheet). Auth Bearer
// KPI_SYNC_TOKEN yang sama dengan trigger di atas.
Route::get('/kpi-payload', function (Request $request, KpiSyncService $service) {
    $token = (string) config('services.kpi_sync.token', '');
    $bearer = $request->bearerToken() ?? '';
    if ($token === '' || ! hash_equals(hash('sha256', $token), hash('sha256', $bearer))) {
        return response()->json(['ok' => false, 'error' => 'Token KPI sync tidak valid.'], 401);
    }
    $validated = $request->validate(['periode' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/']]);
    try {
        $payloads = $service->payloads($validated['periode']);
    } catch (Throwable $e) {
        return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
    }

    return response()->json([
        'ok' => true,
        'periode' => $validated['periode'],
        'source_system' => $payloads[0]['source_system'] ?? 'CAKRAHR',
        'data' => collect($payloads)->flatMap(fn ($p) => $p['data'])->values(),
    ]);
})->middleware('throttle:10,1')->name('kpi.payload');

Route::post('/device-attendances', [DeviceAttendanceController::class, 'store'])
    ->middleware('throttle:120,1')
    ->name('device.attendances.store');
