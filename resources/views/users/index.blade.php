@extends('layouts.app')

@section('title', 'Pengguna')
@section('heading', 'Manajemen Pengguna')
@section('subheading', 'Akun, role, dan akses sistem')

@section('content')
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header"><div class="card-title">Daftar akun</div></div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr><th>Pengguna</th><th>Email</th><th>Role</th><th>Karyawan</th><th>Status</th><th class="text-right">Aksi</th></tr>
                    </thead>
                    <tbody>
                    @foreach($users as $user)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $user->name }}</div>
                                @if($user->id === auth()->id())
                                    <div class="text-[11px] text-emerald-600">Akun Anda</div>
                                @endif
                            </td>
                            <td class="text-xs">{{ $user->email }}</td>
                            <td>
                                <form method="POST" action="{{ route('users.update', $user) }}" class="flex items-center gap-1">
                                    @csrf @method('PUT')
                                    <select name="role" class="input w-32 py-1 text-xs">
                                        @foreach($roles as $value => $label)
                                            <option value="{{ $value }}" @selected($user->role === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <select name="employee_id" class="input w-40 py-1 text-xs">
                                        <option value="">— tidak terhubung —</option>
                                        @foreach($employees as $employee)
                                            <option value="{{ $employee->id }}" @selected($user->employee_id === $employee->id)>{{ $employee->full_name }}</option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" name="active" value="{{ $user->active ? 0 : 1 }}">
                                    <button class="btn-secondary btn-sm" title="{{ $user->active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                        {{ $user->active ? 'Simpan' : 'Aktifkan' }}
                                    </button>
                                    @php($effectivePermissions = $user->permissions ?? config('hris.role_permissions.'.$user->role, []))
                                    <div class="mt-1 grid grid-cols-2 gap-x-2 text-[10px] text-slate-600">
                                        @foreach($permissionOptions as $key => $label)
                                            <label class="flex items-center gap-1">
                                                <input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $effectivePermissions, true)) class="rounded border-slate-300 text-emerald-600">
                                                {{ $label }}
                                            </label>
                                        @endforeach
                                    </div>
                                    <div class="text-[10px] text-slate-400">Tidak ada yang dicentang = default sesuai role. Admin selalu penuh.</div>
                                </form>
                            </td>
                            <td class="text-xs">{{ $user->employee?->full_name ?? '—' }}</td>
                            <td>
                                <span class="{{ $user->active ? 'badge-green' : 'badge-rose' }}">{{ $user->active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('users.password', $user) }}" class="flex items-center justify-end gap-1">
                                    @csrf @method('PUT')
                                    <input name="password" type="text" class="input w-28 py-1 text-xs" placeholder="Password baru" required>
                                    <button class="btn-secondary btn-sm">Reset</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Tambah akun</div></div>
            <form method="POST" action="{{ route('users.store') }}" class="card-body space-y-3">
                @csrf
                <div><label class="label">Nama</label><input name="name" class="input" required></div>
                <div><label class="label">Email</label><input type="email" name="email" class="input" required></div>
                <div><label class="label">Kata sandi</label><input type="text" name="password" class="input" minlength="8" required></div>
                <div>
                    <label class="label">Role</label>
                    <select name="role" class="input">
                        @foreach($roles as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Tautkan ke karyawan</label>
                    <select name="employee_id" class="input">
                        <option value="">— tidak terhubung —</option>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}">{{ $employee->full_name }} ({{ $employee->branch_name }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Izin modul khusus</label>
                    <div class="grid grid-cols-2 gap-1 text-xs text-slate-600">
                        @foreach($permissionOptions as $key => $label)
                            <label class="flex items-center gap-1">
                                <input type="checkbox" name="permissions[]" value="{{ $key }}" class="rounded border-slate-300 text-emerald-600">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400">Tidak dicentang = mengikuti default role.</p>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="active" value="1" checked class="rounded border-slate-300 text-emerald-600"> Akun aktif
                </label>
                <button class="btn-primary w-full">Buat akun</button>
            </form>
        </div>
    </div>
@endsection
