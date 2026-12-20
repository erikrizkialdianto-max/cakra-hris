<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa kata sandi — CakraHR</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 p-6">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-xl">
        <div class="mb-6 flex items-center gap-2 lg:hidden">
            <img src="{{ asset('images/logo.png') }}" alt="Logo PT Cakra Guna Karya Nusa" class="h-9 w-9 rounded-lg object-cover">
            <span class="font-bold">CakraHR</span>
        </div>

        <h2 class="text-2xl font-bold text-slate-900">Lupa kata sandi?</h2>
        <p class="mt-1 text-sm text-slate-500">Masukkan email kantor Anda. Jika terdaftar, kami kirimkan tautan untuk membuat kata sandi baru.</p>

        @if(session('success'))
            <div class="alert-success mt-5">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="alert-error mt-5">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="label" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}"
                       class="input" required autofocus autocomplete="username">
            </div>
            <button type="submit" class="btn-primary w-full">Kirim tautan atur ulang</button>
        </form>

        <p class="mt-6 text-center text-sm">
            <a href="{{ route('login') }}" class="font-semibold text-emerald-700 hover:underline">Kembali masuk</a>
        </p>
    </div>
</body>
</html>
