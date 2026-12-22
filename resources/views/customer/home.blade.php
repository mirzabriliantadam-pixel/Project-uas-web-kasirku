@extends('layouts.customer')

@section('title', 'Selamat Datang')

@section('content')
<main class="c-home">
    <section class="c-hero">
        <div class="c-hero-glow" aria-hidden="true"></div>
        <div class="c-hero-inner">
            <span class="c-eyebrow"><x-icon name="qr" :size="15" /> Self-Order via QR Meja</span>
            <h1>Pesan dari meja,<br><em>tanpa perlu antre.</em></h1>
            <p>Scan QR di meja Anda atau masukkan nomor meja, lalu pilih menu favorit. Pesanan langsung masuk ke kasir &amp; dapur.</p>

            <div class="c-hero-art" aria-hidden="true">
                <span class="art-cup">☕</span>
                <span class="art-bean b1"></span>
                <span class="art-bean b2"></span>
                <span class="art-bean b3"></span>
            </div>
        </div>
    </section>

    <section class="c-table-card card">
        <div class="c-table-card-head">
            <span class="c-step-num">1</span>
            <div>
                <h2>Masukkan Nomor Meja</h2>
                <p class="muted">Nomor meja tertera di kartu QR yang ada di meja Anda.</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" style="margin-bottom:14px">
                <x-icon name="alert" :size="18" /><span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="GET" action="{{ route('customer.order') }}" class="c-table-form">
            <label for="meja" class="sr-only">Nomor meja</label>
            <div class="c-meja-input">
                <span class="c-meja-prefix">Meja</span>
                <input id="meja" name="meja" type="number" inputmode="numeric" pattern="[0-9]*" min="1" max="{{ $maxTables }}"
                       value="{{ old('meja') }}" placeholder="0" required autocomplete="off" autofocus>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">
                Lihat Menu <x-icon name="arrow-right" :size="18" />
            </button>
        </form>

        <div class="c-quick-tables">
            <span class="muted">Atau pilih langsung:</span>
            <div class="c-quick-grid">
                @for ($i = 1; $i <= $maxTables; $i++)
                    <a href="{{ route('customer.table', $i) }}" class="c-quick-table">Meja {{ $i }}</a>
                @endfor
            </div>
        </div>
    </section>

    <section class="c-features">
        <div class="c-feature">
            <span class="c-feature-ico"><x-icon name="qr" :size="20" /></span>
            <b>Scan &amp; Pesan</b>
            <p>Cukup scan QR meja, menu lengkap langsung terbuka di HP.</p>
        </div>
        <div class="c-feature">
            <span class="c-feature-ico"><x-icon name="wallet" :size="20" /></span>
            <b>Bayar Fleksibel</b>
            <p>Bayar di kasir, QRIS, atau e-wallet favorit Anda.</p>
        </div>
        <div class="c-feature">
            <span class="c-feature-ico"><x-icon name="clock" :size="20" /></span>
            <b>Status Real-time</b>
            <p>Pantau pesanan Anda: diproses sampai siap diambil.</p>
        </div>
    </section>

    <section class="c-track card">
        <details>
            <summary><x-icon name="receipt" :size="17" /> Sudah pernah pesan? Lacak pesanan</summary>
            <form method="GET" action="{{ route('customer.track') }}" class="c-track-form">
                <div class="input-group grow">
                    <x-icon name="search" :size="17" />
                    <input type="text" name="invoice" class="input" placeholder="Nomor pesanan, mis. INV-20261221-A7K9M2QX" required autocomplete="off" style="text-transform:uppercase">
                </div>
                <button type="submit" class="btn btn-soft">Lacak</button>
            </form>
        </details>
    </section>
</main>
@endsection
