@extends('layouts.app')

@section('title', 'QR Code Meja')

@section('content')
<div class="page-head no-print">
    <div>
        <h1>QR Code Meja</h1>
        <p>Cetak kartu QR di bawah dan tempel di setiap meja. Pelanggan tinggal scan untuk memesan.</p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-primary" onclick="window.print()"><x-icon name="print" :size="18" /> Cetak QR</button>
    </div>
</div>

<section class="card card-pad qr-toolbar no-print" style="margin-bottom:16px">
    <form method="GET" action="{{ route('qr.index') }}" class="toolbar" data-no-lock>
        <div class="field" style="flex-direction:row;align-items:center;gap:8px">
            <label for="q-count">Jumlah meja yang dicetak</label>
            <input id="q-count" type="number" name="tables" min="1" max="{{ $maxTables }}" value="{{ $count }}" class="input" style="width:90px">
        </div>
        <button class="btn btn-soft" type="submit"><x-icon name="refresh" :size="16" /> Terapkan</button>
        <span class="muted" style="font-size:13px">Maksimal {{ $maxTables }} meja (atur lewat <code>CAFE_MAX_TABLES</code> di .env).</span>
    </form>
</section>

<div class="qr-print-area">
    <div class="qr-grid">
        @foreach ($tables as $t)
            <article class="qr-card">
                <div class="qr-card-head">
                    <span class="qr-brand"><x-icon name="coffee" :size="18" /> {{ $store['name'] }}</span>
                    <small>{{ $store['tagline'] }}</small>
                </div>
                <div class="qr-box">
                    {!! $t['svg'] !!}
                </div>
                <div class="qr-table-label">MEJA <b>{{ $t['number'] }}</b></div>
                <p class="qr-hint">Scan QR ini untuk melihat menu &amp; memesan langsung dari meja Anda.</p>
                <div class="qr-url">{{ $t['url'] }}</div>
            </article>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.body.classList.add('qr-print-mode');
</script>
@endpush
