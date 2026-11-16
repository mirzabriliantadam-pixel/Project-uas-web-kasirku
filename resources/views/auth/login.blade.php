<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        (function () {
            try {
                var t = localStorage.getItem('kk.theme');
                if (!t) t = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                document.documentElement.dataset.theme = t;
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="auth">
    {{-- Panel kiri: pengantar --}}
    <section class="auth-hero" aria-hidden="true">
        <div class="brand">
            <span class="brand-mark"><x-icon name="store" :size="22" /></span>
            <span>
                <span class="brand-name">{{ config('app.name') }}</span><br>
                <span class="brand-sub">Cashier &amp; Stok</span>
            </span>
        </div>

        <div>
            <h2>Kasir cepat, stok terkendali.</h2>
            <p class="lead">Catat penjualan dalam hitungan detik, pantau stok yang menipis, dan lihat laba harian tanpa ribet.</p>

            <div class="hero-card">
                <span class="tag"><x-icon name="check" :size="14" /> Lunas</span>
                <div class="row"><span>2 × Kopi Susu</span><span>Rp 24.000</span></div>
                <div class="row"><span>1 × Roti Bakar Coklat</span><span>Rp 12.000</span></div>
                <div class="row"><span>Tunai</span><span>Rp 40.000</span></div>
                <div class="row tot"><span>Kembalian</span><span>Rp 4.000</span></div>
            </div>
        </div>

        <div class="auth-points">
            <span><x-icon name="cart" :size="18" /> Kasir (POS)</span>
            <span><x-icon name="box" :size="18" /> Stok otomatis</span>
            <span><x-icon name="receipt" :size="18" /> Laporan</span>
        </div>
    </section>

    {{-- Panel kanan: form --}}
    <section class="auth-form-wrap">
        <button type="button" class="icon-btn auth-theme" data-theme-toggle aria-label="Ganti tema terang/gelap">
            <x-icon name="sun" class="ico-sun" /><x-icon name="moon" class="ico-moon" />
        </button>

        <form class="auth-form" method="POST" action="{{ route('login.attempt') }}" novalidate>
            @csrf
            <h1>Selamat datang 👋</h1>
            <p class="sub">Masuk untuk mulai berjualan.</p>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert" style="margin-bottom:16px">
                    <x-icon name="alert" :size="18" />
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <div class="stack" style="gap:16px">
                <div class="field">
                    <label for="username">Username</label>
                    <div class="input-group">
                        <x-icon name="user" :size="18" />
                        <input id="username" name="username" type="text" class="input @error('username') invalid @enderror"
                               value="{{ old('username') }}" placeholder="mis. admin" autocomplete="username" autocapitalize="none" autofocus required>
                    </div>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="pw-wrap">
                        <input id="password" name="password" type="password" class="input @error('password') invalid @enderror"
                               placeholder="Masukkan password" autocomplete="current-password" required>
                        <button type="button" class="pw-toggle" data-pw-toggle aria-label="Tampilkan password"><x-icon name="eye" :size="18" /></button>
                    </div>
                </div>

                <label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini</label>

                <button type="submit" class="btn btn-primary btn-lg btn-block">Masuk</button>
            </div>

            @if (app()->environment('local'))
                <div class="demo-box">
                    <b>Akun demo</b> (hanya tampil di mode local)<br>
                    Admin: <code>admin</code> / <code>admin12345</code><br>
                    Kasir: <code>kasir</code> / <code>kasir12345</code>
                </div>
            @endif
        </form>
    </section>
</div>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
