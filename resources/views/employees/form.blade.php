@extends('layouts.app')

@section('title', $employee->exists ? 'Edit Karyawan' : 'Tambah Karyawan')
@section('heading', $employee->exists ? 'Edit Data Karyawan' : 'Tambah Karyawan')
@section('subheading', 'Lengkapi data kepegawaian dan komponen gaji')

@section('content')
    <form method="POST" action="{{ $employee->exists ? route('employees.update', $employee) : route('employees.store') }}">
        @csrf
        @if($employee->exists) @method('PUT') @endif

        <div class="grid gap-6 xl:grid-cols-3">
            <div class="space-y-6 xl:col-span-2">
                <div class="card">
                    <div class="card-header"><div class="card-title">Identitas karyawan</div></div>
                    <div class="card-body grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label">Nama lengkap</label>
                            <input name="full_name" value="{{ old('full_name', $employee->full_name) }}" class="input" required>
                        </div>
                        <div>
                            <label class="label">NIK karyawan</label>
                            <input name="code" value="{{ old('code', $employee->code) }}" class="input" placeholder="Otomatis bila kosong">
                        </div>
                        <div>
                            <label class="label">Jenis kelamin</label>
                            <select name="gender" class="input">
                                <option value="L" @selected(old('gender', $employee->gender) === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('gender', $employee->gender) === 'P')>Perempuan</option>
                            </select>
                        </div>
                        <div>
                            <label class="label">NIK KTP</label>
                            <input name="identity_number" value="{{ old('identity_number', $employee->identity_number) }}" class="input">
                        </div>
                        <div>
                            <label class="label">Tempat lahir</label>
                            <input name="birth_place" value="{{ old('birth_place', $employee->birth_place) }}" class="input">
                        </div>
                        <div>
                            <label class="label">Tanggal lahir</label>
                            <input type="date" name="birth_date" value="{{ old('birth_date', $employee->birth_date?->format('Y-m-d')) }}" class="input">
                        </div>
                        <div>
                            <label class="label">Email</label>
                            <input type="email" name="email" value="{{ old('email', $employee->email) }}" class="input">
                        </div>
                        <div>
                            <label class="label">No. HP</label>
                            <input name="phone" value="{{ old('phone', $employee->phone) }}" class="input">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label">Alamat</label>
                            <textarea name="address" rows="2" class="input">{{ old('address', $employee->address) }}</textarea>
                        </div>
                        <div>
                            <label class="label">Kota</label>
                            <input name="city" value="{{ old('city', $employee->city) }}" class="input">
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><div class="card-title">Penempatan &amp; status</div></div>
                    <div class="card-body grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label">Cabang</label>
                            <select name="branch_id" class="input" required>
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected(old('branch_id', $employee->branch_id) == $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Departemen</label>
                            <select name="department_id" class="input" required>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}" @selected(old('department_id', $employee->department_id) == $department->id)>{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Jabatan</label>
                            <select name="position_id" class="input" required>
                                @foreach($positions as $position)
                                    <option value="{{ $position->id }}" @selected(old('position_id', $employee->position_id) == $position->id)>{{ $position->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Atasan langsung</label>
                            <select name="supervisor_id" class="input">
                                <option value="">—</option>
                                @foreach($supervisors as $supervisor)
                                    @continue($employee->exists && $supervisor->id === $employee->id)
                                    <option value="{{ $supervisor->id }}" @selected(old('supervisor_id', $employee->supervisor_id) == $supervisor->id)>
                                        {{ $supervisor->full_name }} — {{ $supervisor->position_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Tanggal bergabung</label>
                            <input type="date" name="join_date" value="{{ old('join_date', $employee->join_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" class="input" required>
                        </div>
                        <div>
                            <label class="label">Tanggal resign</label>
                            <input type="date" name="resign_date" value="{{ old('resign_date', $employee->resign_date?->format('Y-m-d')) }}" class="input">
                        </div>
                        <div>
                            <label class="label">Status kepegawaian</label>
                            <select name="status" class="input">
                                @foreach($statuses as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $employee->status) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <div class="card">
                    <div class="card-header"><div class="card-title">Komponen gaji</div></div>
                    <div class="card-body space-y-4">
                        <div>
                            <label class="label">Gaji pokok (Rp)</label>
                            <input type="number" step="1000" min="0" name="basic_salary" value="{{ old('basic_salary', $employee->basic_salary) }}" class="input" required>
                        </div>
                        <div>
                            <label class="label">Tunjangan tetap (Rp)</label>
                            <input type="number" step="1000" min="0" name="fixed_allowance" value="{{ old('fixed_allowance', $employee->fixed_allowance ?? 0) }}" class="input" required>
                        </div>
                        <div>
                            <label class="label">Status PTKP</label>
                            <select name="tax_status" class="input">
                                @foreach($taxStatuses as $status)
                                    <option value="{{ $status }}" @selected(old('tax_status', $employee->tax_status) === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">Risiko JKK</label>
                            <select name="risk_ratio" class="input">
                                @foreach([0.0024 => 'Sangat rendah (0,24%)', 0.0054 => 'Rendah (0,54%)', 0.0089 => 'Sedang (0,89%)', 0.0127 => 'Tinggi (1,27%)'] as $value => $label)
                                    <option value="{{ $value }}" @selected((float) old('risk_ratio', $employee->risk_ratio) === (float) $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="overtime_eligible" value="1" class="rounded border-slate-300 text-emerald-600"
                                   @checked(old('overtime_eligible', $employee->overtime_eligible))>
                            Berhak atas upah lembur
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="label">Bank</label>
                                <input name="bank_name" value="{{ old('bank_name', $employee->bank_name) }}" class="input">
                            </div>
                            <div>
                                <label class="label">No. rekening</label>
                                <input name="bank_account" value="{{ old('bank_account', $employee->bank_account) }}" class="input">
                            </div>
                        </div>
                        <div>
                            <label class="label">Saldo cuti (hari)</label>
                            <input type="number" name="leave_balance" value="{{ old('leave_balance', $employee->leave_balance ?? 12) }}" class="input" min="0" max="365">
                        </div>
                    </div>
                </div>

                <div class="flex flex-col gap-2">
                    <button class="btn-primary w-full" type="submit">Simpan karyawan</button>
                    <a href="{{ route('employees.index') }}" class="btn-secondary w-full">Batal</a>
                </div>
            </div>
        </div>
    </form>
@endsection
