@extends('layouts.app')

@section('title', 'Keamanan Akun')
@section('heading', 'Keamanan Akun')
@section('subheading', 'Ganti kata sandi untuk akun Anda')

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Ganti kata sandi</div>
                    <div class="text-xs text-slate-500">Minimal 8 karakter dan berbeda dari kata sandi lama.</div>
                </div>
            </div>
            <form method="POST" action="{{ route('profile.password.update') }}" class="card-body space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="label">Kata sandi saat ini</label>
                    <input type="password" id="current_password" name="current_password" class="input" required autocomplete="current-password">
                </div>

                <div>
                    <label for="password" class="label">Kata sandi baru</label>
                    <input type="password" id="password" name="password" class="input" required minlength="8" autocomplete="new-password">
                </div>

                <div>
                    <label for="password_confirmation" class="label">Ulangi kata sandi baru</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="input" required minlength="8" autocomplete="new-password">
                </div>

                <div class="flex items-center justify-between gap-3 pt-1">
                    <p class="text-[11px] text-slate-500">
                        Setelah berhasil, gunakan kata sandi baru pada login berikutnya.
                    </p>
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Detail akun</div></div>
            <div class="card-body grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <div class="text-[11px] uppercase tracking-wide text-slate-400">Nama</div>
                    <div class="font-medium text-slate-800">{{ auth()->user()->name }}</div>
                </div>
                <div>
                    <div class="text-[11px] uppercase tracking-wide text-slate-400">Email</div>
                    <div class="font-medium text-slate-800">{{ auth()->user()->email }}</div>
                </div>
                <div>
                    <div class="text-[11px] uppercase tracking-wide text-slate-400">Role</div>
                    <div class="font-medium text-slate-800">{{ auth()->user()->role_label }}</div>
                </div>
                <div>
                    <div class="text-[11px] uppercase tracking-wide text-slate-400">Karyawan terkait</div>
                    <div class="font-medium text-slate-800">{{ auth()->user()->employee?->full_name ?? '-' }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
