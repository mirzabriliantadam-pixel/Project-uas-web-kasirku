@php
    $store = config('kasirku.store');
@endphp
<div class="receipt-sheet">
    <h3>{{ $store['name'] }}</h3>
    <div class="addr">{{ $store['address'] }}@if ($store['phone'])<br>Telp. {{ $store['phone'] }}@endif</div>
    <hr>
    <div class="row"><span>No</span><span>{{ $trx->invoice_no }}</span></div>
    <div class="row"><span>Waktu</span><span>{{ $trx->created_at->format('d/m/Y H:i') }}</span></div>
    <div class="row"><span>Kasir</span><span>{{ $trx->user?->name ?? '-' }}</span></div>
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
        <div class="row"><span>Diskon</span><span>− {{ rupiah($trx->discount) }}</span></div>
    @endif
    <div class="row b"><span>TOTAL</span><span>{{ rupiah($trx->total) }}</span></div>
    <div class="row"><span>{{ $trx->method_label }}</span><span>{{ rupiah($trx->paid) }}</span></div>
    @if ($trx->payment_method === 'cash')
        <div class="row"><span>Kembalian</span><span>{{ rupiah($trx->change_amount) }}</span></div>
    @endif
    <hr>

    @if ($trx->is_void)
        <div class="stamp">DIBATALKAN<small>{{ $trx->voided_at?->format('d/m/Y H:i') }} — {{ $trx->void_reason }}</small></div>
    @endif
    <div class="thanks">Terima kasih sudah berbelanja!<br>Barang yang sudah dibeli tidak dapat ditukar.</div>
</div>
