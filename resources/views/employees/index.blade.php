@extends('layouts.app')

@section('title', 'Karyawan')
@section('heading', 'Data Karyawan')
@section('subheading', 'Direktori karyawan, kontrak, dan penempatan')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input name="q" value="{{ request('q') }}" class="input w-56" placeholder="Cari nama / NIK / email">
            <select name="branch" class="input w-44">
                <option value="">Semua cabang</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(request('branch') == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
            <select name="department" class="input w-48">
                <option value="">Semua departemen</option>
                @foreach($departments as $department)
                    <option value="{{ $department->id }}" @selected(request('department') == $department->id)>{{ $department->name }}</option>
                @endforeach
            </select>
            <select name="status" class="input w-40">
                <option value="">Semua status</option>
                @foreach(['permanent' => 'Tetap', 'contract' => 'Kontrak', 'probation' => 'Probation', 'resigned' => 'Resign'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn-secondary" type="submit">Filter</button>
        </form>

        @if(auth()->user()->canManageMaster())
            <a href="{{ route('employees.create') }}" class="btn-primary">+ Tambah karyawan</a>
        @endif
    </div>

    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Karyawan</th>
                    <th>NIK</th>
                    <th>Departemen / Jabatan</th>
                    <th>Cabang</th>
                    <th>Bergabung</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @forelse($employees as $employee)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">
                                    {{ strtoupper(substr($employee->full_name, 0, 1)) }}
                                </div>
                                <div>
                                    <a href="{{ route('employees.show', $employee) }}" class="font-semibold text-slate-800 hover:text-emerald-700">
                                        {{ $employee->full_name }}
                                    </a>
                                    <div class="text-xs text-slate-500">{{ $employee->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="font-mono text-xs">{{ $employee->code }}</td>
                        <td>
                            <div class="text-sm">{{ $employee->department_name }}</div>
                            <div class="text-xs text-slate-500">{{ $employee->position_name }}</div>
                        </td>
                        <td>{{ $employee->branch_name }}</td>
                        <td>{{ $employee->join_date?->format('d M Y') }}</td>
                        <td>
                            <span class="{{ $employee->status === 'permanent' ? 'badge-green' : ($employee->status === 'contract' ? 'badge-blue' : ($employee->status === 'probation' ? 'badge-amber' : 'badge-slate')) }}">
                                {{ $employee->status_label }}
                            </span>
                        </td>
                        <td class="text-right">
                            <a href="{{ route('employees.show', $employee) }}" class="btn-secondary btn-sm">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-slate-500">Tidak ada karyawan yang cocok.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">
            {{ $employees->links() }}
        </div>
    </div>
@endsection
