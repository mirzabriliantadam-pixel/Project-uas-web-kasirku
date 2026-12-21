@php
    $store = config('kasirku.store');
@endphp
<div class="receipt-sheet">
    <h3>{{ $store['name'] }}</h3>
    <div class="addr">{{ $store['address'] }}@if (!empty($store['phone']))<br>Telp. {{ $store['phone'] }}@endif</div>
    <hr>
    <div class="row"><span>No</span><span>{{ $trx->invoice_no }}</span></div>
    <div class="row"><span>Waktu</span><span>{{ $trx->created_at->format('d/m/Y H:i') }}</span></div>
    @if ($trx->table_number || $trx->order_type === 'self')
        <div class="row"><span>Meja</span><span>{{ $trx->table_number ? 'Meja '.$trx->table_number : '-' }}</span></div>
        <div class="row"><span>Tipe</span><span>{{ $trx->is_self_order ? 'Self Order' : 'Kasir' }}</span></div>
    @endif
    @if ($trx->customer_name)
        <div class="row"><span>Pelanggan</span><span>{{ $trx->customer_name }}</span></div>
    @endif
    <div class="row"><span>Kasir</span><span>{{ $trx->user?->name ?? 'Self Order' }}</span></div>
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
    <div class="row"><span>{{ $trx->method_label }}</span><span>{{ rupiah($trx->paid) }}</span></div>
    @if ($trx->payment_method === 'cash' && $trx->paid >= $trx->total && ! $trx->is_pending_payment)
        <div class="row"><span>Kembalian</span><span>{{ rupiah($trx->change_amount) }}</span></div>
    @endif
    @if ($trx->is_self_order)
        <div class="row"><span>Status Pesanan</span><span>{{ $trx->order_status_label }}</span></div>
    @endif
    @if ($trx->order_notes)
        <hr>
        <div class="row"><span>Catatan</span><span style="text-align:right;max-width:62%">{{ $trx->order_notes }}</span></div>
    @endif
    <hr>

    @if ($trx->is_void)
        <div class="stamp">DIBATALKAN<small>{{ $trx->voided_at?->format('d/m/Y H:i') }} — {{ $trx->void_reason }}</small></div>
    @endif
    <div class="thanks">Terima kasih sudah berkunjung!<br>Barang yang sudah dibeli tidak dapat ditukar.</div>
</div>
