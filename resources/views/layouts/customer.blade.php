<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#3b2416">
    <title>@yield('title', 'Pesan Menu') — {{ config('kasirku.store.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <script>
        (function () {
            try {
                var t = localStorage.getItem('kk.theme');
                if (!t) t = 'light';
                document.documentElement.dataset.theme = t;
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
</head>
<body class="customer-body">
@php
    $store = config('kasirku.store');
    $sessionTable = session('order.table');
@endphp

<header class="c-header">
    <a href="{{ auth()->check() ? route('dashboard') : route('customer.chooseTable') }}" class="c-brand">
        <span class="brand-mark"><x-icon name="coffee" :size="20" /></span>
        <span>
            <span class="c-brand-name">{{ $store['name'] }}</span>
            <small>{{ $store['tagline'] }}</small>
        </span>
    </a>
    <div class="c-header-right">
        @if ($sessionTable)
            <a href="{{ route('customer.changeTable') }}" class="c-table-pill" title="Ganti meja">
                <x-icon name="table" :size="15" /> Meja {{ $sessionTable }}
            </a>
        @endif
        <button type="button" class="icon-btn c-theme-btn" data-theme-toggle aria-label="Ganti tema terang/gelap" title="Ganti tema">
            <x-icon name="sun" class="ico-sun" :size="18" /><x-icon name="moon" class="ico-moon" :size="18" />
        </button>
    </div>
</header>

@yield('content')

<footer class="c-footer">
    <div>
        <b>{{ $store['name'] }}</b> · {{ $store['tagline'] }}
    </div>
    <div>{{ $store['address'] }}@if (!empty($store['phone'])) · {{ $store['phone'] }}@endif</div>
    <div class="c-footer-links">
        @auth
            <a href="{{ route('dashboard') }}">Panel Admin/Kasir</a>
        @else
            <a href="{{ route('login') }}">Login Staf</a>
        @endauth
    </div>
</footer>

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
