@extends('layouts.app')

@section('title', 'Absensi')
@section('heading', 'Rekap Absensi')
@section('subheading', 'Kehadiran harian per karyawan dan cabang')

@section('content')
    @if($myEmployee)
        @include('attendance._clock')
    @endif

    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <div>
                <label class="label">Bulan</label>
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
                <label class="label">Cabang</label>
                <select name="branch" class="input w-44">
                    <option value="">Semua cabang</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(request('branch') == $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Cari</label>
                <input name="q" value="{{ request('q') }}" class="input w-44" placeholder="Nama / NIK">
            </div>
            <button class="btn-secondary">Tampilkan</button>
            <a href="{{ route('reports.attendance.csv', ['month' => $month, 'year' => $year]) }}" class="btn-secondary">Export CSV</a>
        </form>

        @if(auth()->user()->canManageMaster())
            <a href="{{ route('attendance.create', ['date' => $start->toDateString()]) }}" class="btn-primary">+ Input absensi</a>
        @endif
    </div>

    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="stat"><div class="stat-label">Hadir</div><div class="stat-value text-emerald-600">{{ number_format($summary['present']) }}</div></div>
        <div class="stat"><div class="stat-label">Terlambat</div><div class="stat-value text-amber-600">{{ number_format($summary['late']) }}</div></div>
        <div class="stat"><div class="stat-label">Alpha</div><div class="stat-value text-rose-600">{{ number_format($summary['absent']) }}</div></div>
        <div class="stat"><div class="stat-label">Cuti / Izin</div><div class="stat-value text-sky-600">{{ number_format($summary['leave']) }}</div></div>
    </div>

    @if($pendingApprovals->isNotEmpty())
        <div class="mb-6 card border-amber-300">
            <div class="card-header">
                <div class="card-title">⏳ Menunggu approval dinas luar ({{ $pendingApprovals->count() }})</div>
            </div>
            <div class="divide-y divide-slate-100">
                @php($gpsFlagLabels = ['static_coordinates' => 'Koordinat GPS identik di semua sampel', 'tz_mismatch' => 'Zona waktu HP tidak cocok dengan koordinat'])
                @foreach($pendingApprovals as $pending)
                    <div class="flex flex-wrap items-center gap-3 p-4">
                        @if($pending->check_in_photo)
                            <img src="{{ asset('storage/'.$pending->check_in_photo) }}" alt="Selfie" class="h-14 w-14 rounded-lg object-cover">
                        @endif
                        <div class="min-w-0 flex-1 text-sm">
                            <div class="font-semibold text-slate-800">{{ $pending->employee->full_name }} <span class="text-xs font-normal text-slate-400">{{ $pending->attendance_date->format('d/m/Y') }} · {{ $pending->check_in }}</span></div>
                            <div class="text-xs text-slate-500">
                                {{ $pending->employee->branch?->name }} · Tujuan: {{ $pending->note ?? '-' }}
                                @if($pending->check_in_lat)
                                    · <a class="font-semibold text-emerald-700 hover:underline" target="_blank" href="https://www.google.com/maps?q={{ $pending->check_in_lat }},{{ $pending->check_in_lng }}">📍 Titik GPS</a>
                                @endif
                                @if($pending->check_in_gps_flags)
                                    · <span class="font-semibold text-rose-600" title="Flag risiko GPS terdeteksi server">⚠ GPS: {{ collect($pending->check_in_gps_flags)->map(fn ($flag) => $gpsFlagLabels[$flag] ?? $flag)->implode('; ') }}</span>
                                @endif
                            </div>
                        </div>
                        <form method="POST" action="{{ route('attendance.approve', $pending) }}">@csrf<button class="btn-primary btn-sm">Approve</button></form>
                        <form method="POST" action="{{ route('attendance.reject', $pending) }}">@csrf<button class="btn-secondary btn-sm">Reject</button></form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if($kpiByEmployee->isNotEmpty())
        <div class="mb-6 card">
            <div class="card-header">
                <div class="card-title">📈 Rekap KPI — {{ $start->isoFormat('MMMM Y') }}</div>
                <span class="text-[11px] text-slate-400">Hari KPI = hari dengan target terisi (diisi saat absen masuk). Rata-rata capaian hanya dari hari yang sudah dinilai (realisasi terisi); hari bertarget yang belum dinilai tidak dihitung sebagai 0. Berbeda dengan “Hadir” pada ringkasan di atas (= hari absen present+late).</span>
            </div>
            <div class="table-wrap">
                <table class="min-w-full text-xs">
                    <thead>
                    <tr class="bg-slate-50 text-slate-500">
                        <th class="px-3 py-2 text-left font-semibold">Karyawan</th>
                        <th class="px-3 py-2 text-center font-semibold" title="Jumlah hari pada periode ini yang target KPI hariannya telah diisi karyawan">Hari KPI</th>
                        <th class="px-3 py-2 text-center font-semibold" title="Rata-rata persentase capaian hanya dari hari KPI yang realisasinya sudah dinilai">Rata-rata capaian</th>
                        <th class="px-3 py-2 text-center font-semibold">Skor atasan</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach($employees as $employee)
                        @php($kpi = $kpiByEmployee->get($employee->id))
                        @if($kpi)
                            <tr>
                                <td class="px-3 py-2 font-medium text-slate-700">{{ $employee->full_name }}</td>
                                <td class="px-3 py-2 text-center">{{ $kpi['days'] }}</td>
                                <td class="px-3 py-2 text-center font-semibold text-emerald-700">{{ number_format($kpi['avg_pct'], 1) }}% <span class="block text-[10px] font-normal text-slate-400">dari {{ $kpi['assessed_days'] ?? $kpi['days'] }} hari dinilai</span></td>
                                <td class="px-3 py-2 text-center">{{ $kpi['avg_supervisor'] !== null ? number_format($kpi['avg_supervisor'], 1) : '—' }}</td>
                            </tr>
                        @endif
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if($kpiAssessments->isNotEmpty())
        <div class="mb-6 card">
            <div class="card-header">
                <div class="card-title">⭐ Penilaian Atasan — {{ $start->isoFormat('MMMM Y') }}</div>
                <span class="text-[11px] text-slate-400">Beri skor 0–100 per hari berdasarkan target & realisasi KPI</span>
            </div>
            <div class="table-wrap">
                <table class="min-w-full text-xs">
                    <thead>
                    <tr class="bg-slate-50 text-slate-500">
                        <th class="px-3 py-2 text-left font-semibold">Karyawan</th>
                        <th class="px-3 py-2 text-left font-semibold">Tanggal</th>
                        <th class="px-3 py-2 text-left font-semibold">Target → Realisasi</th>
                        <th class="px-3 py-2 text-center font-semibold">Capaian</th>
                        <th class="px-3 py-2 text-center font-semibold">Skor atasan</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach($kpiAssessments as $row)
                        <tr>
                            <td class="px-3 py-2 font-medium text-slate-700">
                                {{ $row->employee->full_name }}
                                @if($row->check_in_gps_flags || $row->check_out_gps_flags)
                                    <div class="text-[10px] font-semibold text-rose-600">
                                        ⚠ GPS: {{ collect(array_merge($row->check_in_gps_flags ?? [], $row->check_out_gps_flags ?? []))->unique()->map(fn ($flag) => ['static_coordinates' => 'Koordinat identik di semua sampel', 'tz_mismatch' => 'Zona waktu HP tidak cocok'][$flag] ?? $flag)->implode('; ') }}
                                    </div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-2">{{ $row->attendance_date->format('d/m/Y') }}</td>
                            <td class="max-w-xs px-3 py-2 text-slate-500">
                                <span title="{{ $row->kpi_target_in }}">{{ \Illuminate\Support\Str::limit($row->kpi_target_in, 45) }}</span>
                                → <span title="{{ $row->kpi_result_out }}">{{ \Illuminate\Support\Str::limit($row->kpi_result_out, 45) }}</span>
                            </td>
                            <td class="px-3 py-2 text-center font-semibold text-emerald-700">{{ $row->kpi_achievement_pct }}%</td>
                            <td class="px-3 py-2">
                                <form method="POST" action="{{ route('attendance.supervisor-score', $row) }}" class="flex items-center justify-center gap-1.5">
                                    @csrf
                                    <input type="number" name="kpi_supervisor_score" min="0" max="100" step="0.1" required
                                           value="{{ $row->kpi_supervisor_score }}" class="input w-20 text-center">
                                    <button class="btn-primary btn-sm">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <div class="card-title">Matriks kehadiran — {{ $start->isoFormat('MMMM Y') }}</div>
            <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-500">
                <span class="flex items-center gap-1"><i class="legend-dot bg-emerald-500"></i> Hadir</span>
                <span class="flex items-center gap-1"><i class="legend-dot bg-amber-500"></i> Terlambat</span>
                <span class="flex items-center gap-1"><i class="legend-dot bg-rose-500"></i> Alpha</span>
                <span class="flex items-center gap-1"><i class="legend-dot bg-sky-500"></i> Cuti</span>
            </div>
        </div>
        <div class="table-wrap">
            <table class="min-w-full text-xs">
                <thead>
                <tr class="bg-slate-50 text-slate-500">
                    <th class="sticky left-0 z-10 bg-slate-50 px-3 py-2 text-left font-semibold">Karyawan</th>
                    @foreach($days as $day)
                        <th class="px-1 py-2 text-center font-semibold {{ $day->isWeekend() ? 'text-slate-300' : '' }}">{{ $day->format('d') }}</th>
                    @endforeach
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($employees as $employee)
                    <tr>
                        <td class="sticky left-0 z-10 whitespace-nowrap bg-white px-3 py-2">
                            <a href="{{ route('employees.show', $employee) }}" class="font-medium text-slate-700 hover:text-emerald-700">{{ $employee->full_name }}</a>
                            <div class="text-[10px] text-slate-400">{{ $employee->branch_name }}</div>
                        </td>
                        @foreach($days as $day)
                            @php($row = $attendance->get($employee->id.'|'.$day->toDateString()))
                            @php($color = match($row?->status) {
                                'present' => 'bg-emerald-100 text-emerald-700',
                                'late' => 'bg-amber-100 text-amber-700',
                                'absent' => 'bg-rose-100 text-rose-700',
                                'leave' => 'bg-sky-100 text-sky-700',
                                'holiday', 'off' => 'bg-slate-100 text-slate-400',
                                default => $day->isWeekend() ? 'bg-slate-50 text-slate-300' : 'text-slate-300',
                            })
                            <td class="px-0.5 py-1 text-center">
                                <div class="mx-auto flex h-6 w-6 items-center justify-center rounded {{ $color }}"
                                     title="{{ $day->format('d/m') }} · {{ $row?->status_label ?? ($day->isWeekend() ? 'Akhir pekan' : 'Belum ada data') }}">
                                    @if($row)
                                        {{ $row->status === 'present' ? 'H' : ($row->status === 'late' ? 'T' : ($row->status === 'absent' ? 'A' : ($row->status === 'leave' ? 'C' : '•'))) }}
                                    @endif
                                </div>
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ $days->count() + 1 }}" class="py-10 text-center text-sm text-slate-500">Belum ada data karyawan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if(auth()->user()->canManageMaster())
        <div class="mt-6 card">
            <div class="card-header">
                <div class="card-title">Input cepat absensi</div>
                <a href="{{ route('attendance.create') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Form lengkap →</a>
            </div>
            <form method="POST" action="{{ route('attendance.store') }}" class="grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-7">
                @csrf
                <div class="lg:col-span-2">
                    <label class="label">Karyawan</label>
                    <select name="employee_id" class="input" required>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}">{{ $employee->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="label">Tanggal</label><input type="date" name="attendance_date" value="{{ now()->toDateString() }}" class="input" required></div>
                <div><label class="label">Status</label>
                    <select name="status" class="input">
                        <option value="present">Hadir</option>
                        <option value="late">Terlambat</option>
                        <option value="absent">Alpha</option>
                        <option value="leave">Cuti</option>
                    </select>
                </div>
                <div><label class="label">Masuk</label><input type="time" name="check_in" class="input"></div>
                <div><label class="label">Pulang</label><input type="time" name="check_out" class="input"></div>
                <div class="flex items-end"><button class="btn-primary w-full">Simpan</button></div>
            </form>
        </div>
    @endif
@endsection
