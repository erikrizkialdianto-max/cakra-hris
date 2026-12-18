@extends('layouts.app')

@section('title', 'Lembur')
@section('heading', 'Manajemen Lembur')
@section('subheading', 'Pengajuan, perhitungan, dan persetujuan lembur')

@section('content')
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header">
                <div class="card-title">Daftar lembur</div>
                <form method="GET" class="flex gap-2">
                    <select name="status" class="input w-36">
                        <option value="">Semua status</option>
                        <option value="pending" @selected(request('status') === 'pending')>Menunggu</option>
                        <option value="approved" @selected(request('status') === 'approved')>Disetujui</option>
                        <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
                    </select>
                    <button class="btn-secondary btn-sm">Filter</button>
                </form>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Karyawan</th><th>Tanggal</th><th>Jam</th><th>Jam kerja</th><th>Nilai</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                    @forelse($requests as $overtime)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $overtime->employee?->full_name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $overtime->employee?->branch?->name }}</div>
                            </td>
                            <td>{{ $overtime->overtime_date?->format('d M Y') }}</td>
                            <td class="text-xs">{{ $overtime->start_time }} — {{ $overtime->end_time }}</td>
                            <td>{{ number_format($overtime->hours, 2) }} jam</td>
                            <td class="text-xs">{{ number_format($overtime->calculated_hours, 2) }} × upah/jam</td>
                            <td>
                                <span class="{{ $overtime->status === 'approved' ? 'badge-green' : ($overtime->status === 'pending' ? 'badge-amber' : 'badge-rose') }}">
                                    {{ $overtime->status_label }}
                                </span>
                            </td>
                            <td class="text-right">
                                @if($overtime->status === 'pending' && auth()->user()->canApprove())
                                    <div class="flex justify-end gap-1">
                                        <form method="POST" action="{{ route('overtime.approve', $overtime) }}">
                                            @csrf
                                            <button class="btn-primary btn-sm">Setujui</button>
                                        </form>
                                        <form method="POST" action="{{ route('overtime.reject', $overtime) }}">
                                            @csrf
                                            <button class="btn-secondary btn-sm" onclick="return confirm('Tolak lembur ini?')">Tolak</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400">{{ $overtime->approver?->full_name ?? '—' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-500">Belum ada pengajuan lembur.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $requests->links() }}</div>
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="card-header"><div class="card-title">Ajukan lembur</div></div>
                <form method="POST" action="{{ route('overtime.store') }}" class="card-body space-y-3">
                    @csrf
                    @if($canChooseEmployee)
                        <div>
                            <label class="label">Karyawan</label>
                            <select name="employee_id" class="input" required>
                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}">{{ $employee->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div><label class="label">Tanggal</label><input type="date" name="overtime_date" class="input" required></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label">Mulai</label><input type="time" name="start_time" value="17:00" class="input" required></div>
                        <div><label class="label">Selesai</label><input type="time" name="end_time" value="19:00" class="input" required></div>
                    </div>
                    <div><label class="label">Pekerjaan</label><textarea name="reason" rows="2" class="input"></textarea></div>
                    <button class="btn-primary w-full">Kirim pengajuan</button>
                </form>
            </div>

            <div class="card">
                <div class="card-header"><div class="card-title">Aturan perhitungan</div></div>
                <div class="card-body space-y-2 text-xs text-slate-600">
                    <p>Upah lembur = 1/173 × gaji bulanan × pengali.</p>
                    <p>Jam pertama dikali <b>1,5</b>; jam berikutnya dikali <b>2</b> (UU Ketenagakerjaan).</p>
                    <p>Lembur hanya dibayarkan bila status <b>disetujui</b> dan karyawan berhak lembur.</p>
                </div>
            </div>
        </div>
    </div>
@endsection
