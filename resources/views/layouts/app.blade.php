<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — CakraHR</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
@php($user = auth()->user())
<div class="flex min-h-screen">
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full bg-slate-900 lg:static lg:translate-x-0">
        <div class="flex h-16 items-center gap-2.5 border-b border-slate-800 px-5">
            <img src="{{ asset('images/logo.png') }}" alt="Logo PT Cakra Guna Karya Nusa" class="h-9 w-9 rounded-lg object-cover">
            <div>
                <div class="text-sm font-bold leading-tight text-white">CakraHR</div>
                <div class="text-[10px] uppercase tracking-wider text-slate-400">HRIS &amp; Payroll</div>
            </div>
        </div>

        <nav class="space-y-0.5 overflow-y-auto px-3 pb-6">
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span class="text-base">▦</span> Dashboard
            </a>

            <div class="nav-section">Kepegawaian</div>
            <a href="{{ route('employees.index') }}" class="nav-link {{ request()->routeIs('employees.*') ? 'active' : '' }}">
                <span class="text-base">👥</span> Karyawan
            </a>
            <a href="{{ route('attendance.index') }}" class="nav-link {{ request()->routeIs('attendance.*') ? 'active' : '' }}">
                <span class="text-base">🗓️</span> Absensi
            </a>
            <a href="{{ route('mobile.attendance') }}" class="nav-link {{ request()->routeIs('mobile.*') ? 'active' : '' }}">
                <span class="text-base">📱</span> Absensi Mobile
            </a>
            <a href="{{ route('leave.index') }}" class="nav-link {{ request()->routeIs('leave.*') ? 'active' : '' }}">
                <span class="text-base">🏖️</span> Cuti &amp; Izin
            </a>
            <a href="{{ route('overtime.index') }}" class="nav-link {{ request()->routeIs('overtime.*') ? 'active' : '' }}">
                <span class="text-base">⏱️</span> Lembur
            </a>

            {{-- Menu mengikuti permission granular, bukan hanya role:
                 pengguna tanpa izin modulnya tidak melihat menunya sama sekali. --}}
            @if($user->canAccessModule('payroll.manage'))
                <div class="nav-section">Keuangan</div>
                <a href="{{ route('payroll.index') }}" class="nav-link {{ request()->routeIs('payroll.*') ? 'active' : '' }}">
                    <span class="text-base">💰</span> Payroll
                </a>
            @endif

            @if($user->canAccessModule('reports.view'))
                <div class="nav-section">Analitik</div>
                <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <span class="text-base">📊</span> Laporan
                </a>
            @endif

            @if($user->canAccessModule('master.manage') || $user->canAccessModule('users.manage') || $user->canAccessModule('logs.view'))
                <div class="nav-section">Administrasi</div>
            @endif
            @if($user->canAccessModule('master.manage'))
                <a href="{{ route('master.index') }}" class="nav-link {{ request()->routeIs('master.*') ? 'active' : '' }}">
                    <span class="text-base">⚙️</span> Data Master
                </a>
            @endif
            @if($user->canAccessModule('users.manage'))
                <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                    <span class="text-base">🔐</span> Pengguna
                </a>
            @endif
            @if($user->canAccessModule('logs.view'))
                <a href="{{ route('logs.index') }}" class="nav-link {{ request()->routeIs('logs.*') ? 'active' : '' }}">
                    <span class="text-base">🧾</span> Audit Log
                </a>
                <a href="{{ route('queue.index') }}" class="nav-link {{ request()->routeIs('queue.*') ? 'active' : '' }}">
                    <span class="text-base">⚠️</span> Antrean Gagal
                </a>
            @endif
        </nav>

        <div class="absolute bottom-0 left-0 right-0 border-t border-slate-800 p-4 text-[11px] text-slate-500">
            PT Cakra Guna Karya Nusa<br>Demo portfolio &middot; v1.0
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white/90 px-4 backdrop-blur lg:px-8">
            <div class="flex items-center gap-3">
                <button onclick="document.getElementById('sidebar').classList.toggle('-translate-x-full')"
                        class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-slate-600 lg:hidden" aria-label="Menu">☰</button>
                <div class="min-w-0">
                    <h1 class="truncate text-base font-bold text-slate-900">@yield('heading', 'Dashboard')</h1>
                    <p class="max-w-[170px] truncate text-xs text-slate-500 sm:max-w-none">@yield('subheading', 'Ringkasan operasional HR')</p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                <div class="hidden text-right sm:block">
                    <div class="text-sm font-semibold text-slate-800">{{ $user->name }}</div>
                    <div class="text-[11px] text-slate-500">{{ $user->role_label }}</div>
                </div>
                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-100 text-sm font-bold text-emerald-700">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                @php($companies = \App\Models\Company::whereIn('id', $user->accessibleCompanyIds())->orderBy('name')->get())
                @if($companies->count() > 1)
                    <form method="POST" action="{{ route('company.switch') }}" class="hidden sm:block">
                        @csrf
                        <select name="company_id" onchange="this.form.submit()" class="input w-48 py-1.5 text-xs" title="Perusahaan aktif">
                            @foreach($companies as $company)
                                <option value="{{ $company->id }}" @selected($company->id === $user->activeCompanyId())>{{ $company->name }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif
                <a href="{{ route('profile.password.edit') }}" class="btn-secondary btn-sm">Akun</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn-secondary btn-sm" type="submit">Keluar</button>
                </form>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 lg:px-8">
            @if(session('success'))
                <div class="alert-success">✓ <span>{{ session('success') }}</span></div>
            @endif
            @if($errors->any())
                <div class="alert-error">
                    <span class="font-bold">!</span>
                    <div>
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="border-t border-slate-200 px-8 py-4 text-center text-[11px] text-slate-400">
            CakraHR &middot; Sistem Informasi SDM &amp; Payroll &middot; Laravel {{ app()->version() }}
        </footer>
    </div>
</div>
</body>
</html>
