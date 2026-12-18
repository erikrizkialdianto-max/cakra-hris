@extends('layouts.app')

@section('title', $employee->full_name)
@section('heading', 'Profil Karyawan')
@section('subheading', $employee->code.' · '.$employee->position_name)

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('employees.index') }}" class="btn-secondary btn-sm">← Kembali</a>
        @if(auth()->user()->canManageMaster())
            <a href="{{ route('employees.edit', $employee) }}" class="btn-primary btn-sm">Edit data</a>
        @endif
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-body flex flex-wrap items-start gap-5">
                <div class="flex h-20 w-20 items-center justify-center rounded-2xl bg-emerald-100 text-2xl font-black text-emerald-700">
                    {{ strtoupper(substr($employee->full_name, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl font-bold text-slate-900">{{ $employee->full_name }}</h2>
                        <span class="{{ $employee->status === 'permanent' ? 'badge-green' : ($employee->status === 'contract' ? 'badge-blue' : 'badge-slate') }}">
                            {{ $employee->status_label }}
                        </span>
                    </div>
                    <div class="mt-1 text-sm text-slate-500">{{ $employee->email }} · {{ $employee->phone }}</div>
                    <div class="mt-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                        <div><div class="text-xs text-slate-400">Departemen</div><div class="font-medium">{{ $employee->department_name }}</div></div>
                        <div><div class="text-xs text-slate-400">Cabang</div><div class="font-medium">{{ $employee->branch_name }}</div></div>
                        <div><div class="text-xs text-slate-400">Atasan</div><div class="font-medium">{{ $employee->supervisor?->full_name ?? '—' }}</div></div>
                        <div><div class="text-xs text-slate-400">Bergabung</div><div class="font-medium">{{ $employee->join_date?->format('d M Y') }}</div></div>
                        <div><div class="text-xs text-slate-400">Masa kerja</div><div class="font-medium">{{ $employee->service_years }} tahun</div></div>
                        <div><div class="text-xs text-slate-400">Status PTKP</div><div class="font-medium">{{ $employee->tax_status }}</div></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Ringkasan {{ \Carbon\Carbon::create($year, $month, 1)->isoFormat('MMMM Y') }}</div></div>
            <div class="card-body grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-xl bg-emerald-50 p-3">
                    <div class="text-xs text-emerald-700">Hadir</div>
                    <div class="text-xl font-bold text-emerald-800">{{ $summary['present'] }}</div>
                </div>
                <div class="rounded-xl bg-amber-50 p-3">
                    <div class="text-xs text-amber-700">Terlambat</div>
                    <div class="text-xl font-bold text-amber-800">{{ $summary['late'] }}</div>
                </div>
                <div class="rounded-xl bg-rose-50 p-3">
                    <div class="text-xs text-rose-700">Alpha</div>
                    <div class="text-xl font-bold text-rose-800">{{ $summary['absent'] }}</div>
                </div>
                <div class="rounded-xl bg-sky-50 p-3">
                    <div class="text-xs text-sky-700">Lembur</div>
                    <div class="text-xl font-bold text-sky-800">{{ number_format($summary['overtime'], 1) }} j</div>
                </div>
                <div class="col-span-2 rounded-xl bg-slate-50 p-3">
                    <div class="text-xs text-slate-500">Sisa cuti</div>
                    <div class="text-xl font-bold text-slate-800">{{ $employee->leave_balance }} hari</div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header">
                <div class="card-title">Absensi bulan ini</div>
                <form method="GET" class="flex gap-2">
                    <select name="month" class="input w-32">
                        @foreach(range(1, 12) as $m)
                            <option value="{{ $m }}" @selected($m === $month)>{{ \Carbon\Carbon::create(2026, $m, 1)->isoFormat('MMMM') }}</option>
                        @endforeach
                    </select>
                    <select name="year" class="input w-24">
                        @foreach(range(now()->year - 1, now()->year) as $y)
                            <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                        @endforeach
                    </select>
                    <button class="btn-secondary btn-sm">Lihat</button>
                </form>
            </div>
            <div class="table-wrap max-h-96 overflow-y-auto">
                <table class="table">
                    <thead><tr><th>Tanggal</th><th>Status</th><th>Masuk</th><th>Pulang</th><th>Terlambat</th></tr></thead>
                    <tbody>
                    @forelse($attendances as $row)
                        <tr>
                            <td>{{ $row->attendance_date->format('d M Y') }}</td>
                            <td>
                                <span class="{{ in_array($row->status, ['present', 'late']) ? 'badge-green' : ($row->status === 'absent' ? 'badge-rose' : 'badge-slate') }}">
                                    {{ $row->status_label }}
                                </span>
                            </td>
                            <td>{{ $row->check_in ?? '—' }}</td>
                            <td>{{ $row->check_out ?? '—' }}</td>
                            <td>{{ $row->late_minutes ? $row->late_minutes.' menit' : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-slate-500">Belum ada absensi pada periode ini.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="card-header"><div class="card-title">Slip gaji</div></div>
                <div class="divide-y divide-slate-100">
                    @forelse($payslips as $payslip)
                        <div class="flex items-center justify-between px-4 py-3">
                            <div>
                                <div class="text-sm font-medium">{{ $payslip->period?->label }}</div>
                                <div class="text-xs text-slate-500">Rp {{ number_format($payslip->net, 0, ',', '.') }}</div>
                            </div>
                            <a href="{{ route('payroll.payslip', $payslip) }}" class="btn-secondary btn-sm">Slip</a>
                        </div>
                    @empty
                        <div class="p-4 text-sm text-slate-500">Belum ada slip gaji.</div>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header"><div class="card-title">Kontrak kerja</div></div>
                <div class="divide-y divide-slate-100">
                    @forelse($contracts as $contract)
                        <div class="px-4 py-3">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium">{{ $contract->type }}</span>
                                <span class="text-[11px] text-slate-400">{{ $contract->number }}</span>
                            </div>
                            <div class="text-xs text-slate-500">
                                {{ $contract->start_date?->format('d M Y') }} —
                                {{ $contract->end_date?->format('d M Y') ?? 'tidak ditentukan' }}
                            </div>
                        </div>
                    @empty
                        <div class="p-4 text-sm text-slate-500">Belum ada kontrak.</div>
                    @endforelse
                </div>

                @if(auth()->user()->canManageMaster())
                    <form method="POST" action="{{ route('employees.contracts.store', $employee) }}" class="space-y-2 border-t border-slate-100 p-4">
                        @csrf
                        <div class="grid grid-cols-2 gap-2">
                            <select name="type" class="input">
                                <option value="PKWT">PKWT</option>
                                <option value="PKWTT">PKWTT</option>
                                <option value="Magang">Magang</option>
                            </select>
                            <input name="number" class="input" placeholder="No. kontrak" required>
                            <input type="date" name="start_date" class="input" required>
                            <input type="date" name="end_date" class="input">
                        </div>
                        <button class="btn-secondary btn-sm w-full">Tambah kontrak</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
