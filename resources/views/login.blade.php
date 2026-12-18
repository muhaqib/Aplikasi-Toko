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
    <div class="login-emblem"><i class="fa-solid fa-store"></i></div>
    <div class="login-name">{{config('app.name')}}</div>
    <form @unless(isset($denied)) data-login-form @endunless action="{{ isset($denied) ? '/logout' : '/login' }}" method="post">
        @csrf
        @isset($denied)
            <p>Akun belum memiliki akses. Hubungi admin.</p>
            <button class="green">Keluar</button>
        @else
            <h1>Selamat datang</h1>
            <p class="mb-4 text-sm text-slate-600">Masuk untuk mengelola toko Anda.</p>
            @if($errors->any())
                <p class="mb-3" role="alert">{{ $errors->first() }}</p>
            @endif
            <label>Username
                <input placeholder="Masukkan username" name="username" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus value="{{ old('username') }}">
            </label>
            <div x-data="{ visible: false }" class="mb-4">
                <label for="password" class="!mb-1">Password</label>
                <div class="relative">
                    <input id="password" type="password" :type="visible ? 'text' : 'password'" name="password"
                           placeholder="Masukkan password" class="!pr-14" required autocomplete="current-password">
                    <button type="button" x-cloak @click="visible = !visible" :aria-pressed="visible"
                            class="login-eye" aria-controls="password" :aria-label="visible ? 'Sembunyikan password' : 'Tampilkan password'"
                             :title="visible ? 'Sembunyikan password' : 'Tampilkan password'">
                        <i aria-hidden="true" class="fa-regular" :class="visible?'fa-eye-slash':'fa-eye'"></i>
                    </button>
                </div>
            </div>
            <button class="green w-full">
                <span class="pos-submit-label">Masuk <i class="fa-solid fa-arrow-right ml-2"></i></span>
                <span class="pos-submit-wait">Sedang masuk…</span>
            </button>
        @endisset
    </form>
</main>
</body>
</html>
