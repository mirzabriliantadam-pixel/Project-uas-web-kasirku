@extends('layouts.customer')

@section('title', 'Pesanan '.$trx->invoice_no)

@php
    $status = $trx->order_status;
    $steps = [
        1 => ['Menunggu Pembayaran', 'Pesanan diterima, menunggu konfirmasi pembayaran.', 'wallet'],
        2 => ['Pembayaran Dikonfirmasi', 'Pembayaran sudah dicek oleh kasir.', 'check-circle'],
        3 => ['Sedang Diproses', 'Pesanan sedang dimasak / dibuat.', 'chef'],
        4 => ['Selesai', 'Pesanan siap diambil atau diantar ke meja.', 'coffee'],
    ];
    $stepIndex = ['pending' => 1, 'confirmed' => 2, 'processing' => 3, 'done' => 4][$status] ?? 0;
    $pmLabel = $paymentMethods[$trx->payment_method]['label'] ?? $trx->method_label;
    $isFinal = in_array($status, ['done', 'cancelled'], true);
    $statusJsonUrl = route('customer.status.json', ['transaction' => $trx->invoice_no]);

    $headline = match ($status) {
        'pending' => 'Pesanan Diterima!',
        'confirmed' => 'Pembayaran Dikonfirmasi',
        'processing' => 'Sedang Diproses',
        'done' => 'Pesanan Selesai',
        'cancelled' => 'Pesanan Dibatalkan',
        default => 'Status Pesanan',
    };
    $subline = match ($status) {
        'pending' => $trx->payment_method === 'cash'
            ? 'Silakan tunjukkan nomor pesanan ini ke kasir dan bayar tunai.'
            : 'Silakan selesaikan pembayaran '.$pmLabel.' lalu konfirmasi ke kasir.',
        'confirmed' => 'Pembayaran diterima. Pesanan segera kami siapkan.',
        'processing' => 'Pesanan sedang kami buat. Mohon tunggu sebentar, ya!',
        'done' => 'Terima kasih sudah memesan. Selamat menikmati!',
        'cancelled' => 'Pesanan ini dibatalkan'.($trx->void_reason ? ': '.$trx->void_reason : '.'),
        default => '',
    };
@endphp

@section('content')
<main class="c-status">
    <section class="c-status-hero c-status-{{ $status }}">
        <span class="c-status-ico">
            @if ($status === 'cancelled')
                <x-icon name="x-circle" :size="34" />
            @elseif ($status === 'done')
                <x-icon name="check-circle" :size="34" />
            @else
                <x-icon :name="$status === 'pending' ? 'receipt' : ($status === 'processing' ? 'chef' : 'check-circle')" :size="34" />
            @endif
        </span>
        <h1>{{ $headline }}</h1>
        <p>{{ $subline }}</p>
        <div class="c-status-meta">
            <span><x-icon name="receipt" :size="15" /> {{ $trx->invoice_no }}</span>
            @if ($trx->table_number)
                <span><x-icon name="table" :size="15" /> Meja {{ $trx->table_number }}</span>
            @endif
            <span class="badge {{ $trx->order_status_badge }}">{{ $trx->order_status_label }}</span>
        </div>
    </section>

    @if ($status !== 'cancelled')
        <section class="card c-timeline-card">
            <div class="c-timeline-head">
                <h2>Status Pesanan</h2>
                <span class="c-live" id="liveIndicator">
                    @if ($isFinal)
                        Pesanan sudah final
                    @else
                        <i class="live-dot"></i> Diperbarui otomatis
                    @endif
                </span>
            </div>
            <ol class="c-timeline">
                @foreach ($steps as $n => [$title, $desc, $icon])
                    @php
                        $cls = $n < $stepIndex ? 'done' : ($n === $stepIndex ? 'current' : '');
                        if ($status === 'done' && $n === 4) { $cls = 'done current'; }
                    @endphp
                    <li class="{{ $cls }}">
                        <span class="c-tl-dot">
                            @if ($n < $stepIndex || ($status === 'done'))
                                <x-icon name="check" :size="14" />
                            @else
                                <x-icon :name="$icon" :size="14" />
                            @endif
                        </span>
                        <div class="c-tl-body">
                            <b>{{ $title }}</b>
                            <span>{{ $desc }}</span>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    @else
        <section class="card c-cancelled-note">
            <x-icon name="alert" :size="22" />
            <div>
                <b>Pesanan dibatalkan</b>
                <p>Stok menu sudah dikembalikan. Silakan buat pesanan baru jika masih ingin memesan.</p>
            </div>
        </section>
    @endif

    <section class="card c-receipt-card">
        <div class="receipt-sheet c-receipt">
            <h3>{{ $store['name'] }}</h3>
            <div class="addr">{{ $store['address'] }}@if (!empty($store['phone']))<br>Telp. {{ $store['phone'] }}@endif</div>
            <hr>
            <div class="row"><span>No. Pesanan</span><span>{{ $trx->invoice_no }}</span></div>
            <div class="row"><span>Waktu</span><span>{{ $trx->created_at->format('d/m/Y H:i') }}</span></div>
            @if ($trx->table_number)
                <div class="row"><span>Meja</span><span>Meja {{ $trx->table_number }}</span></div>
            @endif
            @if ($trx->customer_name)
                <div class="row"><span>Nama</span><span>{{ $trx->customer_name }}</span></div>
            @endif
            <hr>
            @foreach ($trx->items as $item)
                <div class="item">
                    <div class="nm">{{ $item->name }}</div>
                    <div class="row"><span>{{ $item->qty }} × {{ rupiah($item->price) }}</span><span>{{ rupiah($item->subtotal) }}</span></div>
                </div>
            @endforeach
            <hr>
            <div class="row"><span>Subtotal</span><span>{{ rupiah($trx->subtotal) }}</span></div>
            @if ($trx->discount > 0)
                <div class="row"><span>Diskon</span><span>- {{ rupiah($trx->discount) }}</span></div>
            @endif
            <div class="row b"><span>TOTAL</span><span>{{ rupiah($trx->total) }}</span></div>
            <div class="row"><span>Pembayaran</span><span>{{ $pmLabel }}</span></div>
            <div class="row"><span>Status Bayar</span><span>{{ $trx->payment_status_label }}</span></div>
            @if ($trx->order_notes)
                <hr>
                <div class="row"><span>Catatan</span><span style="text-align:right;max-width:60%">{{ $trx->order_notes }}</span></div>
            @endif
            <hr>
            <div class="thanks">Terima kasih sudah memesan di {{ $store['name'] }}!<br>Simpan struk ini sebagai bukti pesanan.</div>
        </div>
    </section>

    <div class="c-status-actions no-print">
        <a href="{{ route('customer.menu') }}" class="btn btn-primary btn-lg"><x-icon name="plus" :size="18" /> Pesan Lagi</a>
        <button type="button" class="btn btn-ghost btn-lg" onclick="window.print()"><x-icon name="print" :size="18" /> Cetak Struk</button>
        <a href="{{ route('customer.changeTable') }}" class="btn btn-ghost btn-lg">Ganti Meja</a>
    </div>
</main>
@endsection

@push('scripts')
@if (! $isFinal)
<script>
(function () {
    var url = @json($statusJsonUrl);
    var current = @json($status);
    var indicator = document.getElementById('liveIndicator');

    function timeLabel() {
        return new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }

    async function poll() {
        try {
            var res = await fetch(url, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (res.ok) {
                var data = await res.json();
                if (data.order_status && data.order_status !== current) {
                    window.location.reload();
                    return;
                }
                if (indicator) indicator.innerHTML = '<i class="live-dot"></i> Dicek ' + timeLabel();
            }
        } catch (e) { /* coba lagi di poll berikutnya */ }
        setTimeout(poll, 4000);
    }
    setTimeout(poll, 2500);
})();
</script>
@endif
@endpush
