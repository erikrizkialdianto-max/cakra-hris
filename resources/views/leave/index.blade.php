@extends('layouts.app')

@section('title', 'Cuti & Izin')
@section('heading', 'Cuti & Izin')
@section('subheading', 'Pengajuan, approval berjenjang, dan saldo cuti')

@section('content')
    <div class="mb-5 grid gap-3 sm:grid-cols-3">
        <div class="stat"><div class="stat-label">Menunggu</div><div class="stat-value text-amber-600">{{ $stats['pending'] }}</div></div>
        <div class="stat"><div class="stat-label">Disetujui</div><div class="stat-value text-emerald-600">{{ $stats['approved'] }}</div></div>
        <div class="stat"><div class="stat-label">Ditolak</div><div class="stat-value text-rose-600">{{ $stats['rejected'] }}</div></div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card min-w-0 xl:col-span-2">
            <div class="card-header flex-wrap">
                <div class="card-title">Daftar pengajuan</div>
                <form method="GET" class="flex flex-wrap gap-2">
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
                    <thead><tr><th>Karyawan</th><th>Jenis</th><th>Tanggal</th><th>Hari</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                    @forelse($requests as $leave)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $leave->employee?->full_name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $leave->employee?->branch?->name }}</div>
                            </td>
                            <td>{{ $leave->leaveType?->name }}</td>
                            <td class="text-xs">
                                {{ $leave->start_date?->format('d M') }} — {{ $leave->end_date?->format('d M Y') }}
                            </td>
                            <td>{{ $leave->days }}</td>
                            <td>
                                <span class="{{ $leave->status === 'approved' ? 'badge-green' : ($leave->status === 'pending' ? 'badge-amber' : 'badge-rose') }}">
                                    {{ $leave->status_label }}
                                </span>
                            </td>
                            <td class="text-right">
                                @if($leave->status === 'pending' && auth()->user()->canApprove())
                                    <div class="flex justify-end gap-1">
                                        <form method="POST" action="{{ route('leave.approve', $leave) }}">
                                            @csrf
                                            <button class="btn-primary btn-sm" type="submit">Setujui</button>
                                        </form>
                                        <form method="POST" action="{{ route('leave.reject', $leave) }}">
                                            @csrf
                                            <button class="btn-secondary btn-sm" type="submit" onclick="return confirm('Tolak pengajuan ini?')">Tolak</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400">{{ $leave->approver?->full_name ?? '—' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-slate-500">Belum ada pengajuan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-3">{{ $requests->links() }}</div>
        </div>

        <div class="card min-w-0">
            <div class="card-header"><div class="card-title">Ajukan cuti</div></div>
            <form method="POST" action="{{ route('leave.store') }}" class="card-body space-y-3">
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
                <div>
                    <label class="label">Jenis cuti</label>
                    <select name="leave_type_id" class="input" required>
                        @foreach($types as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label">Mulai</label><input type="date" name="start_date" class="input" required></div>
                    <div><label class="label">Selesai</label><input type="date" name="end_date" class="input" required></div>
                </div>
                <div>
                    <label class="label">Alasan</label>
                    <textarea name="reason" rows="3" class="input" required></textarea>
                </div>
                <button class="btn-primary w-full">Kirim pengajuan</button>
                <p class="text-[11px] text-slate-500">Cuti tahunan yang disetujui otomatis memotong saldo dan menandai absensi.</p>
            </form>
        </div>
    </div>
@endsection
