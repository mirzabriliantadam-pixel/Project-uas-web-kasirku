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
    {{-- Panel kiri: pengantar --}}
    <section class="auth-hero" aria-hidden="true">
        <div class="brand">
            <span class="brand-mark"><x-icon name="coffee" :size="22" /></span>
            <span>
                <span class="brand-name">{{ $store['name'] }}</span><br>
                <span class="brand-sub">{{ $store['tagline'] }}</span>
            </span>
        </div>

        <div>
            <h2>Pesan dari meja,<br>nikmati tanpa antre.</h2>
            <p class="lead">Pelanggan scan QR di meja, pilih menu favorit, dan pesanan langsung masuk ke dapur &amp; kasir.</p>

            <div class="hero-card">
                <span class="tag"><x-icon name="check" :size="14" /> Meja 05 · Baru</span>
                <div class="row"><span>2 × Kopi Susu Senja</span><span>Rp 36.000</span></div>
                <div class="row"><span>1 × Croissant Butter</span><span>Rp 22.000</span></div>
                <div class="row"><span>Metode</span><span>QRIS</span></div>
                <div class="row tot"><span>Total</span><span>Rp 58.000</span></div>
            </div>
        </div>

        <div class="auth-points">
            <span><x-icon name="qr" :size="18" /> Self-order QR meja</span>
            <span><x-icon name="chef" :size="18" /> Pesanan real-time</span>
            <span><x-icon name="receipt" :size="18" /> Laporan &amp; stok</span>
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

            <p style="margin-top:18px;text-align:center;font-size:13px" class="muted">
                <a href="{{ route('customer.home') }}">← Kembali ke halaman pelanggan</a>
            </p>
        </form>
    </section>
</div>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
