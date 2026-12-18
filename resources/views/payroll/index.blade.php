@extends('layouts.app')

@section('title', 'Payroll')
@section('heading', 'Payroll')
@section('subheading', 'Periode penggajian, proses, dan penguncian')

@section('content')
    <div class="mb-5 grid gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header"><div class="card-title">Periode payroll</div></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Periode</th><th>Status</th><th class="text-right">Karyawan</th><th class="text-right">Total netto</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                    @forelse($periods as $period)
                        <tr>
                            <td>
                                <a href="{{ route('payroll.show', $period) }}" class="font-semibold text-slate-800 hover:text-emerald-700">{{ $period->label }}</a>
                                <div class="text-[11px] text-slate-500">{{ $period->company?->name }}</div>
                            </td>
                            <td>
                                <span class="{{ $period->status === 'closed' ? 'badge-slate' : ($period->status === 'processed' ? 'badge-green' : 'badge-amber') }}">
                                    {{ $period->status_label }}
                                </span>
                            </td>
                            <td class="text-right">{{ $period->payrolls_count }}</td>
                            <td class="text-right font-medium">Rp {{ number_format((float) $period->payrolls_sum_net, 0, ',', '.') }}</td>
                            <td class="text-right">
                                <a href="{{ route('payroll.show', $period) }}" class="btn-secondary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-slate-500">Belum ada periode payroll.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Buat periode baru</div></div>
            <form method="POST" action="{{ route('payroll.store') }}" class="card-body space-y-3">
                @csrf
                <div>
                    <label class="label">Perusahaan</label>
                    <select name="company_id" class="input" required>
                        @foreach($companies as $company)
                            <option value="{{ $company->id }}">{{ $company->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Bulan</label>
                        <select name="month" class="input">
                            @foreach(range(1, 12) as $m)
                                <option value="{{ $m }}" @selected($m === $currentMonth)>{{ \Carbon\Carbon::create(2026, $m, 1)->isoFormat('MMMM') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Tahun</label>
                        <input type="number" name="year" value="{{ $currentYear }}" class="input" min="2020" max="2100">
                    </div>
                </div>
                <button class="btn-primary w-full">Buat periode</button>
                <p class="text-[11px] text-slate-500">Setelah dibuat, klik <b>Proses</b> untuk menghitung gaji seluruh karyawan aktif.</p>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><div class="card-title">Alur payroll</div></div>
        <div class="card-body grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 p-4">
                <div class="badge-amber">1 · Draft</div>
                <p class="mt-2 text-xs text-slate-500">Periode dibuat. Absensi, cuti, dan lembur masih bisa diubah.</p>
            </div>
            <div class="rounded-xl border border-slate-200 p-4">
                <div class="badge-green">2 · Diproses</div>
                <p class="mt-2 text-xs text-slate-500">Gaji dihitung: BPJS, PPh 21, lembur. Bisa diproses ulang selama belum ditutup.</p>
            </div>
            <div class="rounded-xl border border-slate-200 p-4">
                <div class="badge-slate">3 · Ditutup</div>
                <p class="mt-2 text-xs text-slate-500">Periode dikunci permanen. Slip gaji dapat diunduh karyawan.</p>
            </div>
        </div>
    </div>
@endsection
