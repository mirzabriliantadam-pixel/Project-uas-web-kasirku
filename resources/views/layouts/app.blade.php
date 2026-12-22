<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('kasirku.store.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <script>
        // Terapkan tema sebelum render agar tidak berkedip
        (function () {
            try {
                var t = localStorage.getItem('kk.theme');
                if (!t) t = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                document.documentElement.dataset.theme = t;
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
</head>
<body>
@php
    $user = auth()->user();
    $needsRestock = \App\Models\Product::active()->needsRestock()->count();
    $activeOrdersCount = \App\Models\Transaction::activeOrders()->count();
    $pendingOrdersCount = \App\Models\Transaction::where('order_status', 'pending')->count();
    $store = config('kasirku.store');
@endphp

<div class="app">
    {{-- ============ SIDEBAR ============ --}}
    <aside class="sidebar" aria-label="Menu utama">
        <a href="{{ route('dashboard') }}" class="brand">
            <span class="brand-mark"><x-icon name="coffee" :size="22" /></span>
            <span>
                <span class="brand-name">{{ $store['name'] }}</span><br>
                <span class="brand-sub">{{ $store['tagline'] }} · Admin</span>
            </span>
        </a>

        <nav class="nav">
            <div class="nav-label">Utama</div>
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><x-icon name="home" /> Dashboard</a>
            <a href="{{ route('orders.index') }}" class="{{ request()->routeIs('orders.*') ? 'active' : '' }}">
                <x-icon name="chef" /> Pesanan Masuk
                @if ($activeOrdersCount > 0)<span class="pill {{ $pendingOrdersCount > 0 ? 'pill-alert' : '' }}" title="Pesanan aktif">{{ $activeOrdersCount }}</span>@endif
            </a>
            <a href="{{ route('pos') }}" class="{{ request()->routeIs('pos*') ? 'active' : '' }}"><x-icon name="cart" /> Kasir (POS)</a>

            <div class="nav-label">Menu &amp; Stok</div>
            <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*') ? 'active' : '' }}">
                <x-icon name="coffee" /> Menu &amp; Stok
                @if ($needsRestock > 0)<span class="pill" title="Stok menipis/habis">{{ $needsRestock }}</span>@endif
            </a>
            @if ($user->isAdmin())
                <a href="{{ route('categories.index') }}" class="{{ request()->routeIs('categories.*') ? 'active' : '' }}"><x-icon name="tag" /> Kategori</a>
            @endif
            <a href="{{ route('stock.movements') }}" class="{{ request()->routeIs('stock.*') ? 'active' : '' }}"><x-icon name="history" /> Riwayat Stok</a>
            <a href="{{ route('qr.index') }}" class="{{ request()->routeIs('qr.*') ? 'active' : '' }}"><x-icon name="qr" /> QR Code Meja</a>

            <div class="nav-label">Laporan</div>
            <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') || request()->routeIs('transactions.*') ? 'active' : '' }}"><x-icon name="receipt" /> Riwayat &amp; Laporan</a>

            @if ($user->isAdmin())
                <div class="nav-label">Administrasi</div>
                <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'active' : '' }}"><x-icon name="users" /> Pengguna</a>
                <a href="{{ route('logs.index') }}" class="{{ request()->routeIs('logs.*') ? 'active' : '' }}"><x-icon name="shield" /> Log Aktivitas</a>
            @endif

            <div class="nav-label">Pelanggan</div>
            <a href="{{ route('customer.chooseTable') }}" target="_blank" rel="noopener"><x-icon name="arrow-right" /> Buka Menu Pelanggan</a>
        </nav>

        <div class="side-user">
            <span class="avatar">{{ $user->initials }}</span>
            <div class="who">
                <b>{{ $user->name }}</b>
                <span>{{ $user->role_label }} · {{ '@'.$user->username }}</span>
            </div>
        </div>
    </aside>
    <div class="scrim" aria-hidden="true"></div>

    {{-- ============ MAIN ============ --}}
    <div class="main">
        <header class="topbar">
            <button type="button" class="icon-btn menu-btn" data-nav-toggle aria-label="Buka menu"><x-icon name="menu" /></button>
            <div class="crumb">@yield('title', 'Dashboard')</div>
            <div class="spacer"></div>

            <span class="date-chip"><x-icon name="calendar" :size="16" /> {{ now()->translatedFormat('l, d F Y') }}</span>

            <a href="{{ route('orders.index') }}" class="icon-btn topbar-bell" title="Pesanan masuk" aria-label="Pesanan masuk">
                <x-icon name="chef" :size="19" />
                @if ($activeOrdersCount > 0)<span class="bell-dot">{{ $activeOrdersCount }}</span>@endif
            </a>

            <button type="button" class="icon-btn" data-theme-toggle aria-label="Ganti tema terang/gelap" title="Ganti tema">
                <x-icon name="sun" class="ico-sun" /><x-icon name="moon" class="ico-moon" />
            </button>

            <details class="user-menu">
                <summary>
                    <span class="avatar" style="width:30px;height:30px;font-size:11.5px">{{ $user->initials }}</span>
                    <span class="who-name">{{ \Illuminate\Support\Str::before($user->name, ' ') }}</span>
                    <x-icon name="chevron-down" :size="15" />
                </summary>
                <div class="menu">
                    <a href="{{ route('profile.edit') }}"><x-icon name="user" :size="18" /> Profil saya</a>
                    <a href="{{ route('profile.edit') }}#password"><x-icon name="key" :size="18" /> Ganti password</a>
                    <hr>
                    <form method="POST" action="{{ route('logout') }}" data-no-lock>
                        @csrf
                        <button type="submit" class="danger"><x-icon name="logout" :size="18" /> Keluar</button>
                    </form>
                </div>
            </details>
        </header>

        <main class="content">
            @yield('content')
        </main>
    </div>
</div>

@php
    $flash = array_filter(['success' => session('success'), 'error' => session('error')]);
@endphp
@if ($flash)
    <script type="application/json" id="flash-data">@json($flash)</script>
@endif

<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
