<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sync KPI otomatis ke HR app tujuan (env KPI_SYNC_URL) tiap tanggal 1
// pukul 01:00 untuk periode bulan sebelumnya. Dipicu oleh Windows Task
// Scheduler yang menjalankan `artisan schedule:run` tiap menit.
Schedule::call(function () {
    Artisan::call('kpi:sync', ['periode' => now()->subMonth()->format('Y-m')]);
})
    ->monthlyOn(1, '01:00')
    ->name('kpi-sync-monthly')
    ->withoutOverlapping();
