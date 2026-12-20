<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Atur ulang kata sandi — CakraHR</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 p-6">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-xl">
        <div class="mb-6 flex items-center gap-2 lg:hidden">
            <img src="{{ asset('images/logo.png') }}" alt="Logo PT Cakra Guna Karya Nusa" class="h-9 w-9 rounded-lg object-cover">
            <span class="font-bold">CakraHR</span>
        </div>

        <h2 class="text-2xl font-bold text-slate-900">Buat kata sandi baru</h2>
        <p class="mt-1 text-sm text-slate-500">Minimal 8 karakter. Setelah tersimpan, tautan ini tidak bisa dipakai lagi.</p>

        @if($errors->any())
            <div class="alert-error mt-5">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label class="label" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}"
                       class="input" required autocomplete="username">
            </div>
            <div>
                <label class="label" for="password">Kata sandi baru</label>
                <input id="password" name="password" type="password"
                       class="input" required autofocus autocomplete="new-password">
            </div>
            <div>
                <label class="label" for="password_confirmation">Ulangi kata sandi baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password"
                       class="input" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn-primary w-full">Simpan kata sandi baru</button>
        </form>

        <p class="mt-6 text-center text-sm">
            <a href="{{ route('login') }}" class="font-semibold text-emerald-700 hover:underline">Kembali masuk</a>
        </p>
    </div>
</body>
</html>
