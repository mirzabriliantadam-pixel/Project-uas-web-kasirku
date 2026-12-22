<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — {{ config('kasirku.store.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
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
@php $store = config('kasirku.store'); @endphp
<div class="auth">
    {{-- Panel kiri: identitas & ringkasan panel kasir --}}
    <section class="auth-hero" aria-hidden="true">
        <span class="auth-hero-orb auth-hero-orb-a"></span>
        <span class="auth-hero-orb auth-hero-orb-b"></span>

        <div class="brand">
            <span class="brand-mark"><x-icon name="coffee" :size="22" /></span>
            <span>
                <span class="brand-name">{{ $store['name'] }}</span><br>
                <span class="brand-sub">{{ $store['tagline'] }}</span>
            </span>
        </div>

        <div class="auth-hero-main">
            <span class="auth-kicker"><x-icon name="sparkle" :size="14" /> Panel Kasir &amp; Operasional</span>
            <h2>Kasir rapi,<br><em>operasional lancar.</em></h2>
            <p class="lead">Catat transaksi, pantau stok menu, dan lihat laporan penjualan {{ $store['name'] }} dari satu panel yang cepat dan mudah.</p>

            <div class="auth-preview">
                <div class="auth-preview-head">
                    <span><i class="auth-live-dot"></i> Ringkasan Penjualan</span>
                    <span class="auth-chip">Shift aktif</span>
                </div>
                <div class="auth-kpis">
                    <div class="auth-kpi">
                        <small>Omzet hari ini</small>
                        <b>Rp 1.240.000</b>
                        <span class="auth-up"><x-icon name="trend" :size="13" /> 12%</span>
                    </div>
                    <div class="auth-kpi">
                        <small>Transaksi</small>
                        <b>32 <em>nota</em></b>
                        <span>Tunai &amp; non-tunai</span>
                    </div>
                </div>
                <div class="auth-preview-rows">
                    <div class="auth-preview-row"><span>Menu terlaris</span><b>Kopi Susu · 18 cup</b></div>
                    <div class="auth-preview-row"><span>Pembayaran</span><b>Tunai 60% · QRIS 40%</b></div>
                </div>
            </div>
        </div>

        <div class="auth-points">
            <span><x-icon name="cart" :size="17" /> Transaksi cepat</span>
            <span><x-icon name="box" :size="17" /> Menu &amp; stok</span>
            <span><x-icon name="receipt" :size="17" /> Laporan penjualan</span>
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
            <p class="sub">Masuk ke panel admin &amp; kasir {{ $store['name'] }}.</p>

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
