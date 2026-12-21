@extends('layouts.app')

@section('title', 'Laporan')
@section('heading', 'Laporan HR & Payroll')
@section('subheading', 'Rekap headcount, kehadiran, dan biaya tenaga kerja')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <div>
                <label class="label">Bulan absensi</label>
                <select name="month" class="input w-36">
                    @foreach(range(1, 12) as $m)
                        <option value="{{ $m }}" @selected($m === $month)>{{ \Carbon\Carbon::create(2026, $m, 1)->isoFormat('MMMM') }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Tahun</label>
                <select name="year" class="input w-28">
                    @foreach(range(now()->year - 1, now()->year) as $y)
                        <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Periode payroll</label>
                <select name="period" class="input w-44">
                    @foreach($periods as $period)
                        <option value="{{ $period->id }}" @selected($selectedPeriod?->id === $period->id)>{{ $period->label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn-secondary">Terapkan</button>
        </form>
        <div class="flex gap-2">
            <a href="{{ route('reports.attendance.csv', ['month' => $month, 'year' => $year]) }}" class="btn-secondary btn-sm">CSV absensi</a>
            <a href="{{ route('reports.kpi.json', ['month' => $month, 'year' => $year]) }}" class="btn-secondary btn-sm">JSON KPI (sync HR app)</a>
            <form method="POST" action="{{ route('reports.kpi.push') }}">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}">
                <input type="hidden" name="year" value="{{ $year }}">
                <button class="btn-primary btn-sm" onclick="return confirm('Kirim KPI {{ $month }}/{{ $year }} ke BD Workspace sekarang?')">Kirim ke BD Workspace</button>
            </form>
            @if($selectedPeriod)
                <a href="{{ route('reports.payroll.csv', ['period' => $selectedPeriod->id]) }}" class="btn-secondary btn-sm">CSV payroll</a>
            @endif
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="card">
            <div class="card-header"><div class="card-title">Headcount per departemen</div></div>
            <div class="card-body space-y-3">
                @forelse($headcountByDepartment as $department)
                    <div>
                        <div class="mb-1 flex justify-between text-xs">
                            <span class="font-medium">{{ $department->name }}</span>
                            <span class="text-slate-500">{{ $department->employees_count }} orang</span>
                        </div>
                        <div class="h-2.5 rounded-full bg-slate-100">
                            <div class="h-2.5 rounded-full bg-emerald-500" style="width: {{ round($department->employees_count / max(1, $headcountByDepartment->max('employees_count')) * 100) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada data.</p>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Headcount per cabang</div></div>
            <div class="card-body space-y-3">
                @forelse($headcountByBranch as $branch)
                    <div>
                        <div class="mb-1 flex justify-between text-xs">
                            <span class="font-medium">{{ $branch->name }}</span>
                            <span class="text-slate-500">{{ $branch->employees_count }} orang</span>
                        </div>
                        <div class="h-2.5 rounded-full bg-slate-100">
                            <div class="h-2.5 rounded-full bg-sky-500" style="width: {{ round($branch->employees_count / max(1, $headcountByBranch->max('employees_count')) * 100) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada data.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card">
            <div class="card-header"><div class="card-title">Rekap absensi</div><span class="text-xs text-slate-500">{{ \Carbon\Carbon::create($year, $month, 1)->isoFormat('MMMM Y') }}</span></div>
            <div class="card-body space-y-3 text-sm">
                @php($labels = ['present' => ['Hadir', 'bg-emerald-500'], 'late' => ['Terlambat', 'bg-amber-500'], 'absent' => ['Alpha', 'bg-rose-500'], 'leave' => ['Cuti', 'bg-sky-500'], 'off' => ['Off', 'bg-slate-400']])
                @php($total = max(1, collect($attendanceSummary)->sum()))
                @foreach($labels as $key => [$label, $color])
                    <div>
                        <div class="mb-1 flex justify-between text-xs">
                            <span>{{ $label }}</span>
                            <span class="text-slate-500">{{ $attendanceSummary[$key] ?? 0 }} ({{ round(($attendanceSummary[$key] ?? 0) / $total * 100) }}%)</span>
                        </div>
                        <div class="h-2 rounded-full bg-slate-100">
                            <div class="h-2 rounded-full {{ $color }}" style="width: {{ round(($attendanceSummary[$key] ?? 0) / $total * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card xl:col-span-2">
            <div class="card-header">
                <div class="card-title">Ringkasan payroll {{ $selectedPeriod?->label }}</div>
                <span class="text-xs text-slate-500">{{ $selectedPeriod?->status_label }}</span>
            </div>
            <div class="card-body">
                @if($payrollSummary?->headcount)
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div class="rounded-xl bg-slate-50 p-4"><div class="text-xs text-slate-500">Karyawan</div><div class="text-xl font-bold">{{ $payrollSummary->headcount }}</div></div>
                        <div class="rounded-xl bg-slate-50 p-4"><div class="text-xs text-slate-500">Bruto</div><div class="text-lg font-bold">Rp {{ number_format($payrollSummary->gross, 0, ',', '.') }}</div></div>
                        <div class="rounded-xl bg-emerald-50 p-4"><div class="text-xs text-emerald-700">Netto</div><div class="text-lg font-bold text-emerald-800">Rp {{ number_format($payrollSummary->net, 0, ',', '.') }}</div></div>
                        <div class="rounded-xl bg-slate-50 p-4"><div class="text-xs text-slate-500">PPh 21</div><div class="text-base font-semibold">Rp {{ number_format($payrollSummary->pph21, 0, ',', '.') }}</div></div>
                        <div class="rounded-xl bg-slate-50 p-4"><div class="text-xs text-slate-500">BPJS karyawan</div><div class="text-base font-semibold">Rp {{ number_format($payrollSummary->bpjs_employee, 0, ',', '.') }}</div></div>
                        <div class="rounded-xl bg-slate-50 p-4"><div class="text-xs text-slate-500">BPJS perusahaan</div><div class="text-base font-semibold">Rp {{ number_format($payrollSummary->bpjs_company, 0, ',', '.') }}</div></div>
                    </div>
                @else
                    <p class="text-sm text-slate-500">Belum ada payroll untuk periode ini.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
