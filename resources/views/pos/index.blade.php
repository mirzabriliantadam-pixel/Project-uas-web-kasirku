@extends('layouts.app')

@section('title', 'Kasir')

@php
    $posData = ['products' => $products, 'checkoutUrl' => route('pos.checkout'), 'loginUrl' => route('login')];
@endphp

@section('content')
<div class="pos">
    {{-- ============ KATALOG PRODUK ============ --}}
    <section class="pos-left" aria-label="Katalog produk">
        <div class="pos-tools">
            <div class="pos-search">
                <div class="input-group">
                    <x-icon name="search" :size="18" />
                    <input id="posSearch" type="search" class="input" placeholder="Cari produk atau ketik/scan SKU lalu Enter…" autocomplete="off" aria-label="Cari produk">
                </div>
                <span class="kbd" title="Tekan / untuk mencari">/</span>
            </div>

            <div class="chips" id="posCats" role="tablist" aria-label="Kategori">
                <button type="button" class="chip active" data-cat="all">Semua</button>
                @foreach ($categories as $c)
                    <button type="button" class="chip" data-cat="{{ $c->id }}">{{ $c->name }}</button>
                @endforeach
            </div>
        </div>

        <div class="pos-grid" id="posGrid" aria-live="polite"></div>
    </section>

    {{-- ============ KERANJANG ============ --}}
    <aside class="card cart" id="cart" aria-label="Keranjang belanja">
        <div class="cart-head">
            <h2><x-icon name="cart" :size="20" /> Keranjang <span class="cart-count" id="cartCount">0</span></h2>
            <div style="display:flex;gap:6px">
                <button type="button" class="btn btn-ghost btn-sm" id="btnClear" disabled><x-icon name="trash" :size="15" /> Kosongkan</button>
                <button type="button" class="icon-btn cart-close" id="cartClose" aria-label="Tutup keranjang" style="width:32px;height:32px"><x-icon name="x" :size="18" /></button>
            </div>
        </div>

        <div class="cart-items" id="cartItems"></div>

        <div class="cart-pay">
            <div class="disc">
                <div class="field">
                    <label for="discValue" class="label">Diskon</label>
                    <div class="prefix">
                        <span id="discPrefix">Rp</span>
                        <input id="discValue" class="input" type="text" inputmode="numeric" placeholder="0" autocomplete="off">
                    </div>
                </div>
                <div class="field">
                    <label for="discType" class="label">&nbsp;</label>
                    <select id="discType" class="select" aria-label="Jenis diskon">
                        <option value="nominal">Rp</option>
                        <option value="percent">%</option>
                    </select>
                </div>
            </div>

            <div>
                <div class="sumrow"><span>Subtotal</span><span class="tnum" id="sumSub">Rp 0</span></div>
                <div class="sumrow" id="rowDisc" hidden style="margin-top:4px"><span>Diskon</span><span class="tnum" id="sumDisc" style="color:var(--danger)">− Rp 0</span></div>
                <div class="sumrow total" style="margin-top:8px"><span>Total</span><span id="sumTotal">Rp 0</span></div>
            </div>

            <div class="segmented" role="radiogroup" aria-label="Metode pembayaran">
                @foreach (['cash' => ['Tunai', 'cash'], 'qris' => ['QRIS', 'qr'], 'ewallet' => ['E-Wallet', 'wallet'], 'transfer' => ['Transfer', 'bank']] as $code => [$label, $icon])
                    <label>
                        <input type="radio" name="method" value="{{ $code }}" {{ $code === 'cash' ? 'checked' : '' }}>
                        <span><x-icon :name="$icon" :size="16" /> {{ $label }}</span>
                    </label>
                @endforeach
            </div>

            <div id="cashBox" class="stack" style="gap:10px">
                <div class="field">
                    <label for="cashInput" class="label">Uang diterima</label>
                    <div class="prefix">
                        <span>Rp</span>
                        <input id="cashInput" class="input" type="text" inputmode="numeric" placeholder="0" autocomplete="off">
                    </div>
                </div>
                <div class="quick" id="quickCash"></div>
                <div class="change-box" id="changeBox"><span id="changeLabel">Kembalian</span><b id="changeVal">Rp 0</b></div>
            </div>
            <p class="alert alert-info" id="nonCashNote" hidden style="margin:0"><x-icon name="check" :size="18" /><span>Pembayaran non-tunai dicatat pas sesuai total.</span></p>

            <p class="pay-msg" id="payMsg" role="alert"></p>

            <button type="button" class="btn btn-primary btn-lg btn-block" id="btnPay" disabled>
                <x-icon name="check" :size="20" /> <span>Bayar</span> <span class="kbd" style="margin-left:4px;background:rgba(255,255,255,.18);border-color:transparent;color:inherit">F9</span>
            </button>
        </div>
    </aside>
</div>

{{-- Tombol keranjang (mobile) --}}
<button type="button" class="cart-fab" id="cartFab" aria-label="Buka keranjang">
    <span class="l"><x-icon name="cart" :size="22" /> <span id="fabCount">0 item</span></span>
    <span id="fabTotal">Rp 0</span>
</button>

{{-- Dialog nota setelah bayar --}}
<dialog id="receiptDlg" class="receipt-dlg" aria-labelledby="receiptTitle">
    <div class="receipt-ok">
        <span class="tick"><x-icon name="check" :size="28" style="stroke-width:3" /></span>
        <b id="receiptTitle">Pembayaran berhasil</b>
        <span class="muted" id="receiptSub"></span>
    </div>
    <div class="receipt-wrap" id="receiptBody"></div>
    <div class="dlg-foot">
        <button type="button" class="btn btn-ghost" id="btnPrint"><x-icon name="print" :size="18" /> Cetak</button>
        <button type="button" class="btn btn-primary" id="btnNew"><x-icon name="plus" :size="18" /> Transaksi baru</button>
    </div>
</dialog>

<script type="application/json" id="pos-data">@json($posData)</script>
@endsection

@push('scripts')
    <script src="{{ asset('js/pos.js') }}"></script>
@endpush
