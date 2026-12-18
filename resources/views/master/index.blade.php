@extends('layouts.app')

@section('title', 'Data Master')
@section('heading', 'Data Master')
@section('subheading', 'Perusahaan, cabang, departemen, jabatan, shift, dan jenis cuti')

@section('content')
    <div class="grid gap-6 xl:grid-cols-2">
        <div class="card">
            <div class="card-header"><div class="card-title">Perusahaan</div></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kode</th><th>Nama</th><th>Kota</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                    @foreach($companies as $company)
                        <tr>
                            <td class="font-mono text-xs">{{ $company->code }}</td>
                            <td class="font-medium">{{ $company->name }}</td>
                            <td>{{ $company->city }}</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('master.destroy', ['company', $company->id]) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn-secondary btn-sm" onclick="return confirm('Hapus perusahaan?')">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <form method="POST" action="{{ route('master.store', 'company') }}" class="grid gap-2 border-t border-slate-100 p-4 sm:grid-cols-2">
                @csrf
                <input name="code" class="input" placeholder="Kode" required>
                <input name="name" class="input" placeholder="Nama perusahaan" required>
                <input name="city" class="input" placeholder="Kota">
                <input name="npwp" class="input" placeholder="NPWP">
                <input name="address" class="input sm:col-span-2" placeholder="Alamat">
                <button class="btn-secondary sm:col-span-2">Tambah perusahaan</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Cabang</div></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kode</th><th>Cabang</th><th>Kota</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                    @foreach($branches as $branch)
                        <tr>
                            <td class="font-mono text-xs">{{ $branch->code }}</td>
                            <td class="font-medium">{{ $branch->name }}</td>
                            <td>{{ $branch->city }}</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('master.destroy', ['branch', $branch->id]) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn-secondary btn-sm" onclick="return confirm('Hapus cabang?')">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <form method="POST" action="{{ route('master.store', 'branch') }}" class="grid gap-2 border-t border-slate-100 p-4 sm:grid-cols-2">
                @csrf
                <select name="company_id" class="input sm:col-span-2">
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}">{{ $company->name }}</option>
                    @endforeach
                </select>
                <input name="code" class="input" placeholder="Kode" required>
                <input name="name" class="input" placeholder="Nama cabang" required>
                <input name="city" class="input" placeholder="Kota">
                <input name="address" class="input" placeholder="Alamat">
                <button class="btn-secondary sm:col-span-2">Tambah cabang</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Departemen</div></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kode</th><th>Nama</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                    @foreach($departments as $department)
                        <tr>
                            <td class="font-mono text-xs">{{ $department->code }}</td>
                            <td class="font-medium">{{ $department->name }}</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('master.destroy', ['department', $department->id]) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn-secondary btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <form method="POST" action="{{ route('master.store', 'department') }}" class="grid gap-2 border-t border-slate-100 p-4 sm:grid-cols-2">
                @csrf
                <select name="company_id" class="input sm:col-span-2">
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}">{{ $company->name }}</option>
                    @endforeach
                </select>
                <input name="code" class="input" placeholder="Kode" required>
                <input name="name" class="input" placeholder="Nama departemen" required>
                <button class="btn-secondary sm:col-span-2">Tambah departemen</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Jabatan</div></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kode</th><th>Jabatan</th><th>Level</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                    @foreach($positions as $position)
                        <tr>
                            <td class="font-mono text-xs">{{ $position->code }}</td>
                            <td class="font-medium">{{ $position->name }}</td>
                            <td>{{ $position->level }}</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('master.destroy', ['position', $position->id]) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn-secondary btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <form method="POST" action="{{ route('master.store', 'position') }}" class="grid gap-2 border-t border-slate-100 p-4 sm:grid-cols-3">
                @csrf
                <input name="code" class="input" placeholder="Kode" required>
                <input name="name" class="input" placeholder="Nama jabatan" required>
                <input name="level" class="input" placeholder="Level">
                <button class="btn-secondary sm:col-span-3">Tambah jabatan</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Shift kerja</div></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kode</th><th>Shift</th><th>Jam</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                    @foreach($shifts as $shift)
                        <tr>
                            <td class="font-mono text-xs">{{ $shift->code }}</td>
                            <td class="font-medium">{{ $shift->name }}</td>
                            <td>{{ $shift->start_time }} — {{ $shift->end_time }}{{ $shift->is_cross_day ? ' (+1)' : '' }}</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('master.destroy', ['shift', $shift->id]) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn-secondary btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <form method="POST" action="{{ route('master.store', 'shift') }}" class="grid gap-2 border-t border-slate-100 p-4 sm:grid-cols-2">
                @csrf
                <input name="code" class="input" placeholder="Kode" required>
                <input name="name" class="input" placeholder="Nama shift" required>
                <input type="time" name="start_time" class="input" required>
                <input type="time" name="end_time" class="input" required>
                <label class="flex items-center gap-2 text-xs text-slate-600 sm:col-span-2">
                    <input type="checkbox" name="is_cross_day" value="1" class="rounded border-slate-300"> Melewati tengah malam
                </label>
                <button class="btn-secondary sm:col-span-2">Tambah shift</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Jenis cuti</div></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kode</th><th>Jenis</th><th>Potong saldo</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                    @foreach($leaveTypes as $type)
                        <tr>
                            <td class="font-mono text-xs">{{ $type->code }}</td>
                            <td class="font-medium">{{ $type->name }}</td>
                            <td>{{ $type->deduct_balance ? 'Ya' : 'Tidak' }}</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('master.destroy', ['leave-type', $type->id]) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn-secondary btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <form method="POST" action="{{ route('master.store', 'leave-type') }}" class="grid gap-2 border-t border-slate-100 p-4 sm:grid-cols-2">
                @csrf
                <input name="code" class="input" placeholder="Kode" required>
                <input name="name" class="input" placeholder="Nama jenis cuti" required>
                <label class="flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="deduct_balance" value="1" class="rounded border-slate-300" checked> Potong saldo cuti
                </label>
                <label class="flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="paid" value="1" class="rounded border-slate-300" checked> Tetap dibayar
                </label>
                <button class="btn-secondary sm:col-span-2">Tambah jenis cuti</button>
            </form>
        </div>
    </div>
@endsection
