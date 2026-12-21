<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\View\View;

class QueueMonitorController extends Controller
{
    public function index(): View
    {
        $failedJobs = DB::table('failed_jobs')
            ->orderByDesc('failed_at')
            ->paginate(20);

        $queueSize = 0;
        try {
            $queueSize = (int) Redis::llen('queues:default');
        } catch (\Throwable) {
            $queueSize = 0;
        }

        return view('queue.index', compact('failedJobs', 'queueSize'));
    }

    public function retry(Request $request, string $id): RedirectResponse
    {
        $exists = DB::table('failed_jobs')->where('id', $id)->exists();
        abort_unless($exists, 404, 'Job gagal tidak ditemukan.');

        $code = Artisan::call('queue:retry', ['id' => $id]);
        $output = trim(Artisan::output());

        return $code === 0
            ? back()->with('success', 'Job dikirim ulang ke antrean.')
            : back()->withErrors(['queue' => 'Gagal mengirim ulang job: '.$output]);
    }

    public function retryAll(): RedirectResponse
    {
        $code = Artisan::call('queue:retry', ['id' => 'all']);
        $output = trim(Artisan::output());

        return $code === 0
            ? back()->with('success', 'Semua job gagal dikirim ulang ke antrean.')
            : back()->withErrors(['queue' => 'Gagal mengirim ulang job: '.$output]);
    }

    public function forget(string $id): RedirectResponse
    {
        $deleted = DB::table('failed_jobs')->where('id', $id)->delete();
        abort_unless($deleted, 404, 'Job gagal tidak ditemukan.');

        return back()->with('success', 'Job gagal dihapus dari daftar.');
    }
}
