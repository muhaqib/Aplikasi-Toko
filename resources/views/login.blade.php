<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Aplikasi Toko</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="login">
<div class="pos-intro" role="status">
    <div class="pos-mark" aria-hidden="true"><i class="fa-solid fa-store"></i></div>
    <strong>APLIKASI TOKO</strong>
    <span>Memeriksa akun…</span>
</div>
<main>
    <div class="brand"><i class="fa-solid fa-store"></i> APLIKASI TOKO</div>
    <form @unless(isset($denied)) data-login-form @endunless action="{{ isset($denied) ? '/logout' : '/login' }}" method="post">
        @csrf
        @isset($denied)
            <p>Akun belum memiliki akses. Hubungi admin.</p>
            <button class="green">Keluar</button>
        @else
            <h1>Masuk</h1>
            <p class="mb-4 text-sm text-slate-600">Gunakan akun lokal Aplikasi Toko.</p>
            @if($errors->any())
                <p class="mb-3" role="alert">{{ $errors->first() }}</p>
            @endif
            <label>Username
                <input name="username" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus value="{{ old('username') }}">
            </label>
            <div x-data="{ visible: false }" class="mb-4">
                <label for="password" class="!mb-1">Password</label>
                <div class="relative">
                    <input id="password" type="password" :type="visible ? 'text' : 'password'" name="password"
                           class="!pr-24" required autocomplete="current-password">
                    <button type="button" x-cloak @click="visible = !visible" :aria-pressed="visible"
                            class="absolute inset-y-0 right-2 text-sm text-blue-700"
                            x-text="visible ? 'Sembunyikan' : 'Lihat'"></button>
                </div>
            </div>
            <button class="green w-full">
                <span class="pos-submit-label">Masuk</span>
                <span class="pos-submit-wait">Sedang masuk…</span>
            </button>
        @endisset
    </form>
</main>
</body>
</html>
