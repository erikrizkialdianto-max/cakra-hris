@extends('layouts.app')

@section('title', $attendance->exists ? 'Edit Absensi' : 'Input Absensi')
@section('heading', $attendance->exists ? 'Edit Absensi' : 'Input Absensi')
@section('subheading', 'Perhitungan keterlambatan mengikuti jam shift')

@section('content')
    <form method="POST" action="{{ $attendance->exists ? route('attendance.update', $attendance) : route('attendance.store') }}" class="card max-w-3xl">
        @csrf
        @if($attendance->exists) @method('PUT') @endif

        <div class="card-body grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="label">Karyawan</label>
                <select name="employee_id" class="input" required>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->id }}" @selected(old('employee_id', $attendance->employee_id) == $employee->id)>
                            {{ $employee->code }} — {{ $employee->full_name }} ({{ $employee->branch_name }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Tanggal</label>
                <input type="date" name="attendance_date" value="{{ old('attendance_date', $attendance->attendance_date?->format('Y-m-d')) }}" class="input" required>
            </div>
            <div>
                <label class="label">Shift</label>
                <select name="shift_id" class="input">
                    <option value="">Tanpa shift</option>
                    @foreach($shifts as $shift)
                        <option value="{{ $shift->id }}" @selected(old('shift_id', $attendance->shift_id) == $shift->id)>
                            {{ $shift->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Status</label>
                <select name="status" class="input">
                    @foreach(['present' => 'Hadir', 'late' => 'Terlambat', 'absent' => 'Alpha', 'leave' => 'Cuti / Izin', 'holiday' => 'Libur', 'off' => 'Off'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $attendance->status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Jam masuk</label>
                <input type="time" name="check_in" value="{{ old('check_in', $attendance->check_in) }}" class="input">
            </div>
            <div>
                <label class="label">Jam pulang</label>
                <input type="time" name="check_out" value="{{ old('check_out', $attendance->check_out) }}" class="input">
            </div>
            <div>
                <label class="label">Lembur (jam)</label>
                <input type="number" step="0.5" min="0" max="24" name="overtime_hours" value="{{ old('overtime_hours', $attendance->overtime_hours) }}" class="input">
            </div>
            <div class="sm:col-span-2">
                <label class="label">Catatan</label>
                <textarea name="note" rows="2" class="input">{{ old('note', $attendance->note) }}</textarea>
            </div>
        </div>

        <div class="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-4">
            <a href="{{ route('attendance.index') }}" class="btn-secondary">Batal</a>
            <button class="btn-primary" type="submit">Simpan absensi</button>
        </div>
    </form>
@endsection
