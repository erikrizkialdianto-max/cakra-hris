@extends('layouts.app')

@section('title', 'Antrean Gagal')
@section('heading', 'Antrean Gagal')
@section('subheading', 'Job queue (email & notifikasi) yang gagal diproses worker')

@section('content')
    <div class="mb-5 grid gap-3 sm:grid-cols-3">
        <div class="stat"><div class="stat-label">Job gagal</div><div class="stat-value text-rose-600">{{ $failedJobs->total() }}</div></div>
        <div class="stat"><div class="stat-label">Menunggu di antrean Redis</div><div class="stat-value">{{ $queueSize }}</div></div>
        <div class="stat"><div class="stat-label">Worker</div><div class="stat-value text-base">queue:work (Redis)</div></div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Failed jobs</div>
            @if($failedJobs->total() > 0)
                <form method="POST" action="{{ route('queue.retry-all') }}" onsubmit="return confirm('Kirim ulang semua job yang gagal?')">
                    @csrf
                    <button class="btn-primary btn-sm">Kirim ulang semua</button>
                </form>
            @endif
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>Waktu gagal</th><th>Koneksi / antrean</th><th>Error</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                @forelse($failedJobs as $job)
                    <tr>
                        <td class="whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($job->failed_at)->format('d M Y H:i') }}</td>
                        <td class="whitespace-nowrap text-xs">{{ $job->connection }} / {{ $job->queue }}</td>
                        <td class="max-w-xl text-xs text-rose-700">
                            <span title="{{ $job->exception }}">{{ \Illuminate\Support\Str::limit($job->exception, 220) }}</span>
                        </td>
                        <td class="whitespace-nowrap text-right">
                            <form method="POST" action="{{ route('queue.retry', $job->id) }}" class="inline">
                                @csrf
                                <button class="btn-secondary btn-sm">Kirim ulang</button>
                            </form>
                            <form method="POST" action="{{ route('queue.forget', $job->id) }}" class="inline" onsubmit="return confirm('Hapus job gagal ini dari daftar?')">
                                @csrf @method('DELETE')
                                <button class="btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-10 text-center text-slate-500">Tidak ada job gagal. Semua email dan notifikasi antrean terproses.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $failedJobs->links() }}</div>
    </div>

    <p class="mt-3 text-xs text-slate-500">
        Job yang gagal setelah 3 kali percobaan tersimpan di tabel <code>failed_jobs</code>.
        Teks exception lengkapnya ada di <code>storage/logs/laravel.log</code>; output mentah worker di
        <code>storage/logs/queue-worker.err.log</code>.
    </p>
@endsection
