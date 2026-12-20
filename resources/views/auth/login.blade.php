<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — CakraHR</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950">
<div class="grid min-h-screen lg:grid-cols-2">
    <div class="relative hidden overflow-hidden bg-slate-900 p-12 lg:flex lg:flex-col lg:justify-between">
        <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-emerald-500/20 blur-3xl"></div>
        <div class="absolute -bottom-24 -left-24 h-80 w-80 rounded-full bg-amber-400/10 blur-3xl"></div>

        <div class="relative">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo.png') }}" alt="Logo PT Cakra Guna Karya Nusa" class="h-11 w-11 rounded-xl object-cover">
                <div>
                    <div class="text-lg font-bold text-white">CakraHR</div>
                    <div class="text-xs uppercase tracking-widest text-slate-400">Human Capital Platform</div>
                </div>
            </div>

            <h1 class="mt-16 max-w-md text-4xl font-bold leading-tight text-white">
                Kelola SDM dan payroll dalam satu sistem yang rapi.
            </h1>
            <p class="mt-4 max-w-md text-sm leading-relaxed text-slate-400">
                Data karyawan, absensi multi-cabang, cuti &amp; lembur dengan approval berjenjang,
                sampai slip gaji dengan perhitungan BPJS dan PPh 21.
            </p>

            <div class="mt-10 grid max-w-md grid-cols-3 gap-3 text-center">
                <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-3">
                    <div class="text-lg font-bold text-emerald-400">28</div>
                    <div class="text-[10px] uppercase tracking-wide text-slate-500">Karyawan</div>
                </div>
                <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-3">
                    <div class="text-lg font-bold text-emerald-400">4</div>
                    <div class="text-[10px] uppercase tracking-wide text-slate-500">Cabang</div>
                </div>
                <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-3">
                    <div class="text-lg font-bold text-emerald-400">1</div>
                    <div class="text-[10px] uppercase tracking-wide text-slate-500">Payroll / bln</div>
                </div>
            </div>
        </div>

        <div class="relative text-[11px] text-slate-500">
            PT Cakra Guna Karya Nusa &middot; Jl. Raya Mondoroko No. 08, Singosari, Malang
        </div>
    </div>

    <div class="flex items-center justify-center bg-slate-100 p-6">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-xl">
            <div class="mb-6 lg:hidden">
                <div class="flex items-center gap-2">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo PT Cakra Guna Karya Nusa" class="h-9 w-9 rounded-lg object-cover">
                    <span class="font-bold">CakraHR</span>
                </div>
            </div>

            <h2 class="text-2xl font-bold text-slate-900">Masuk ke akun Anda</h2>
            <p class="mt-1 text-sm text-slate-500">Gunakan email kantor dan kata sandi.</p>

            @if(session('success'))
                <div class="alert-success mt-5">{{ session('success') }}</div>
            @endif

            @if($errors->any())
                <div class="alert-error mt-5">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="label" for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', 'admin@cakrahr.test') }}"
                           class="input" required autofocus autocomplete="username">
                </div>
                <div>
                    <label class="label" for="password">Kata sandi</label>
                    <input id="password" name="password" type="password" value="password"
                           class="input" required autocomplete="current-password">
                </div>
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-emerald-600">
                        Ingat saya
                    </label>
                    <a href="{{ route('password.request') }}" class="text-sm font-semibold text-emerald-700 hover:underline">Lupa kata sandi?</a>
                </div>
                <button type="submit" class="btn-primary w-full">Masuk</button>
            </form>

            <div class="mt-7 rounded-xl bg-slate-50 p-4 text-xs text-slate-600">
                <div class="mb-2 font-semibold text-slate-700">Akun demo</div>
                <div class="grid gap-1">
                    <div><span class="font-mono">admin@cakrahr.test</span> — Administrator</div>
                    <div><span class="font-mono">hr@cakrahr.test</span> — HR / Payroll</div>
                    <div><span class="font-mono">manager@cakrahr.test</span> — Manager Cabang</div>
                    <div><span class="font-mono">erik@cakrahr.test</span> — Karyawan</div>
                </div>
                <div class="mt-2 text-slate-400">Kata sandi semua akun: <span class="font-mono">password</span></div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
