@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('subheading', 'Ringkasan operasional SDM '.(auth()->user()->employee?->branch?->name ?? 'semua cabang'))

@section('content')
    @if(in_array($user->role, ['admin', 'hr', 'manager']))
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat">
                <div class="stat-label">Karyawan aktif</div>
                <div class="stat-value">{{ number_format($headcount) }}</div>
                <div class="stat-sub">{{ $contractCount }} kontrak PKWT</div>
            </div>
            <div class="stat">
                <div class="stat-label">Hadir hari ini</div>
                <div class="stat-value text-emerald-600">{{ number_format($presentToday) }}</div>
                <div class="stat-sub">dari {{ number_format($headcount) }} karyawan aktif</div>
            </div>
            <div class="stat">
                <div class="stat-label">Menunggu approval</div>
                <div class="stat-value text-amber-600">{{ number_format($pendingLeave + $pendingOvertime) }}</div>
                <div class="stat-sub">{{ $pendingLeave }} cuti &middot; {{ $pendingOvertime }} lembur</div>
            </div>
            <div class="stat">
                <div class="stat-label">Payroll terakhir</div>
                <div class="stat-value">{{ $payrollCost !== null ? 'Rp '.number_format($payrollCost, 0, ',', '.') : '—' }}</div>
                <div class="stat-sub">{{ $lastPeriod?->label ?? 'Belum ada periode' }}</div>
            </div>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-3">
            <div class="card xl:col-span-2">
                <div class="card-header">
                    <div>
                        <div class="card-title">Kehadiran 7 hari terakhir</div>
                        <div class="text-xs text-slate-500">Karyawan hadir dan terlambat</div>
                    </div>
                    <a href="{{ route('attendance.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Lihat absensi →</a>
                </div>
                <div class="card-body">
                    <div class="flex h-48 items-end gap-3">
                        @foreach($attendanceTrend as $point)
                            <div class="flex flex-1 flex-col items-center gap-2">
                                <div class="text-[10px] font-semibold text-slate-500">{{ $point['value'] }}</div>
                                <div class="w-full rounded-t-lg bg-emerald-500/80"
                                     style="height: {{ $point['value'] > 0 ? max(6, round($point['value'] / $maxTrend * 140)) : 0 }}px"></div>
                                <div class="text-[10px] uppercase text-slate-400">{{ $point['label'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div class="card-title">Headcount per departemen</div>
                </div>
                <div class="card-body space-y-3">
                    @forelse($byDepartment as $department)
                        <div>
                            <div class="mb-1 flex justify-between text-xs">
                                <span class="font-medium text-slate-700">{{ $department->name }}</span>
                                <span class="text-slate-500">{{ $department->employees_count }}</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100">
                                <div class="h-2 rounded-full bg-sky-500" style="width: {{ round($department->employees_count / $maxDepartment * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada data.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-3">
            <div class="card xl:col-span-2">
                <div class="card-header">
                    <div class="card-title">Aktivitas terbaru</div>
                    @if($user->canManageMaster())
                        <a href="{{ route('logs.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Audit log →</a>
                    @endif
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($recentLogs as $log)
                        <div class="flex items-start gap-3 px-5 py-3">
                            <div class="mt-0.5 flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-500">
                                {{ strtoupper(substr($log->actor_name, 0, 1)) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm text-slate-700">
                                    <span class="font-semibold">{{ $log->actor_name }}</span>
                                    <span class="text-slate-500">{{ $log->action_label }}</span>
                                    @if($log->entity !== 'auth')
                                        <span class="font-medium">{{ $log->entity }}</span>
                                    @endif
                                </div>
                                <div class="truncate text-xs text-slate-500">{{ $log->detail }}</div>
                            </div>
                            <div class="whitespace-nowrap text-[11px] text-slate-400">{{ $log->created_at?->diffForHumans() }}</div>
                        </div>
                    @empty
                        <div class="p-5 text-sm text-slate-500">Belum ada aktivitas.</div>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header"><div class="card-title">Sebaran cabang</div></div>
                <div class="card-body space-y-3">
                    @foreach($branchBreakdown as $branch)
                        <div class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2">
                            <div>
                                <div class="text-sm font-medium text-slate-700">{{ $branch->name }}</div>
                                <div class="text-[11px] text-slate-400">{{ $branch->city }}</div>
                            </div>
                            <span class="badge-slate">{{ $branch->employees_count }} orang</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @else
        @include('attendance._clock', ['myAttendance' => $myAttendance, 'myEmployee' => $myEmployee])

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat">
                <div class="stat-label">Sisa cuti</div>
                <div class="stat-value">{{ $myEmployee?->leave_balance ?? 0 }} <span class="text-sm font-medium text-slate-500">hari</span></div>
                <div class="stat-sub">Tahun berjalan</div>
            </div>
            <div class="stat">
                <div class="stat-label">Absensi hari ini</div>
                <div class="stat-value text-emerald-600">{{ $myAttendance?->status_label ?? 'Belum ada' }}</div>
                <div class="stat-sub">
                    {{ $myAttendance?->check_in ? 'Masuk '.$myAttendance->check_in : 'Silakan absen masuk' }}
                </div>
            </div>
            <div class="stat">
                <div class="stat-label">Gaji terakhir</div>
                <div class="stat-value">{{ $myPayslips->first() ? 'Rp '.number_format($myPayslips->first()->net, 0, ',', '.') : '—' }}</div>
                <div class="stat-sub">{{ $myPayslips->first()?->period?->label ?? 'Belum ada slip' }}</div>
            </div>
            <div class="stat">
                <div class="stat-label">Cabang</div>
                <div class="stat-value text-base">{{ $myEmployee?->branch?->name ?? '-' }}</div>
                <div class="stat-sub">{{ $myEmployee?->position?->name }}</div>
            </div>
        </div>

        <div class="mt-6 grid items-start gap-6 lg:grid-cols-2">
            <div class="card">
                <div class="card-header"><div class="card-title">Slip gaji terakhir</div></div>
                <div class="divide-y divide-slate-100">
                    @forelse($myPayslips as $payslip)
                        <div class="flex items-center justify-between px-5 py-3">
                            <div>
                                <div class="text-sm font-medium text-slate-700">{{ $payslip->period?->label }}</div>
                                <div class="text-xs text-slate-500">Netto Rp {{ number_format($payslip->net, 0, ',', '.') }}</div>
                            </div>
                            <a href="{{ route('payroll.payslip', $payslip) }}" class="btn-secondary btn-sm">Lihat slip</a>
                        </div>
                    @empty
                        <div class="p-5 text-sm text-slate-500">Belum ada slip gaji.</div>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header"><div class="card-title">Akses cepat</div></div>
                <div class="grid gap-3 p-5 sm:grid-cols-2">
                    <a href="{{ route('leave.index') }}" class="rounded-xl border border-slate-200 p-4 hover:border-emerald-300 hover:bg-emerald-50/40">
                        <div class="text-lg">🏖️</div>
                        <div class="mt-2 text-sm font-semibold text-slate-800">Ajukan cuti</div>
                        <div class="text-xs text-slate-500">Sisa {{ $myEmployee?->leave_balance ?? 0 }} hari</div>
                    </a>
                    <a href="{{ route('overtime.index') }}" class="rounded-xl border border-slate-200 p-4 hover:border-emerald-300 hover:bg-emerald-50/40">
                        <div class="text-lg">⏱️</div>
                        <div class="mt-2 text-sm font-semibold text-slate-800">Ajukan lembur</div>
                        <div class="text-xs text-slate-500">Dengan approval atasan</div>
                    </a>
                    <a href="{{ route('attendance.index') }}" class="rounded-xl border border-slate-200 p-4 hover:border-emerald-300 hover:bg-emerald-50/40">
                        <div class="text-lg">🗓️</div>
                        <div class="mt-2 text-sm font-semibold text-slate-800">Riwayat absensi</div>
                        <div class="text-xs text-slate-500">Lihat kehadiran bulan ini</div>
                    </a>
                    <a href="{{ route('employees.show', $myEmployee) }}" class="rounded-xl border border-slate-200 p-4 hover:border-emerald-300 hover:bg-emerald-50/40">
                        <div class="text-lg">👤</div>
                        <div class="mt-2 text-sm font-semibold text-slate-800">Profil saya</div>
                        <div class="text-xs text-slate-500">Data &amp; kontrak kerja</div>
                    </a>
                </div>
            </div>
        </div>
    @endif
@endsection
