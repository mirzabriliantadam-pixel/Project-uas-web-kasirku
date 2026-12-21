@extends('layouts.customer')

@section('title', 'Menu Meja '.$table)

@php
    $hasUncategorized = $products->whereNull('category_id')->isNotEmpty();
    $orderData = [
        'checkoutUrl' => route('customer.checkout'),
        'cartKey' => 'ks.cart.'.$table,
        'table' => $table,
    ];
@endphp

@section('content')
<main class="c-menu">
    <section class="c-menu-intro">
        <div>
            <span class="c-eyebrow light"><x-icon name="table" :size="14" /> Meja {{ $table }}</span>
            <h1>Mau pesan apa hari ini?</h1>
            <p>Pilih menu favoritmu, lalu lanjut ke keranjang untuk memesan.</p>
        </div>
        <div class="c-search">
            <div class="input-group">
                <x-icon name="search" :size="18" />
                <input id="menuSearch" type="search" class="input" placeholder="Cari menu, mis. kopi susu…" autocomplete="off" aria-label="Cari menu">
            </div>
        </div>
    </section>

    <nav class="c-cats" aria-label="Kategori menu">
        <button type="button" class="c-cat active" data-cat="all">✨ Semua</button>
        @foreach ($categories as $c)
            <button type="button" class="c-cat" data-cat="{{ $c->id }}">{{ $c->emoji }} {{ $c->name }}</button>
        @endforeach
        @if ($hasUncategorized)
            <button type="button" class="c-cat" data-cat="0">🍽️ Lainnya</button>
        @endif
    </nav>

    @if ($products->isEmpty())
        <div class="card empty" style="padding:50px 20px">
            <x-icon name="coffee" :size="42" />
            <b>Belum ada menu tersedia</b>
            Silakan beri tahu kasir kami.
        </div>
    @else
        <div class="menu-grid" id="menuGrid">
            @foreach ($products as $p)
                @php $soldOut = $p->stock <= 0; @endphp
                <article class="menu-card {{ $soldOut ? 'sold-out' : '' }}"
                         data-id="{{ $p->id }}"
                         data-name="{{ \Illuminate\Support\Str::lower($p->name) }}"
                         data-cat="{{ $p->category_id ?? 0 }}"
                         data-price="{{ $p->price }}"
                         data-stock="{{ $p->stock }}"
                         data-min="{{ $p->min_stock }}">
                    <div class="menu-thumb">
                        @if ($p->image_url)
                            <img src="{{ $p->image_url }}" alt="{{ $p->name }}" loading="lazy">
                        @else
                            <span class="menu-emoji" aria-hidden="true">{{ $p->emoji }}</span>
                        @endif
                        @if ($soldOut)
                            <span class="menu-flag out">Habis</span>
                        @elseif ($p->stock <= $p->min_stock)
                            <span class="menu-flag low">Sisa {{ $p->stock }}</span>
                        @endif
                    </div>
                    <div class="menu-info">
                        <span class="menu-cat">{{ $p->category?->name ?? 'Menu' }}</span>
                        <h3>{{ $p->name }}</h3>
                        @if ($p->description)
                            <p class="menu-desc">{{ $p->description }}</p>
                        @endif
                        <div class="menu-foot">
                            <b class="menu-price">{{ rupiah($p->price) }}</b>
                            @if ($soldOut)
                                <span class="menu-out">Tidak tersedia</span>
                            @else
                                <div class="menu-ctl">
                                    <button type="button" class="menu-add" data-add aria-label="Tambah {{ $p->name }}">
                                        <x-icon name="plus" :size="18" />
                                    </button>
                                    <div class="menu-stepper" hidden>
                                        <button type="button" data-dec aria-label="Kurangi jumlah"><x-icon name="minus" :size="15" /></button>
                                        <span data-qty>0</span>
                                        <button type="button" data-inc aria-label="Tambah jumlah"><x-icon name="plus" :size="15" /></button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="card empty" id="menuEmpty" hidden style="padding:40px 20px">
            <x-icon name="search" :size="38" />
            <b>Menu tidak ditemukan</b>
            Coba kata kunci atau kategori lain.
        </div>
    @endif

    <div class="c-cartbar-space" aria-hidden="true"></div>

    {{-- Bar keranjang bawah (mobile-first) --}}
    <button type="button" class="c-cartbar" id="openCart" hidden>
        <span class="c-cartbar-left">
            <span class="c-cart-count" id="cartCount">0</span>
            <span class="c-cartbar-text">
                <b id="cartItemLabel">0 item</b>
                <small>Lihat keranjang &amp; pesan</small>
            </span>
        </span>
        <span class="c-cartbar-total tnum" id="cartTotal">Rp 0</span>
    </button>

    {{-- Sheet keranjang + checkout --}}
    <dialog id="cartDlg" class="sheet" aria-labelledby="cartTitle">
        <div class="sheet-grip" aria-hidden="true"></div>
        <div class="sheet-head">
            <div>
                <h3 id="cartTitle">Keranjang Pesanan</h3>
                <small>Meja {{ $table }} · {{ $store['name'] }}</small>
            </div>
            <button type="button" class="icon-btn" data-close aria-label="Tutup keranjang"><x-icon name="x" :size="18" /></button>
        </div>

        <div class="sheet-body">
            <div class="cart-empty" id="cartEmpty">
                <x-icon name="cart" :size="42" />
                <b>Keranjang masih kosong</b>
                <span>Tambahkan menu favoritmu dulu, ya.</span>
            </div>

            <div class="c-cart-lines" id="cartLines"></div>

            <div class="c-checkout-fields" id="checkoutFields" hidden>
                <div class="c-form-block">
                    <div class="field">
                        <label for="customerName">Nama pemanggil <span class="muted">(opsional)</span></label>
                        <input id="customerName" type="text" class="input" maxlength="60" placeholder="mis. Rina" autocomplete="name">
                    </div>
                    <div class="field">
                        <label for="orderNotes">Catatan pesanan <span class="muted">(opsional)</span></label>
                        <textarea id="orderNotes" class="textarea" rows="2" maxlength="500" placeholder="mis. Es sedikit, tanpa gula, sambal dipisah…"></textarea>
                    </div>
                </div>

                <div class="c-form-block">
                    <div class="field">
                        <label>Metode pembayaran</label>
                        <div class="pay-options">
                            @foreach ($paymentMethods as $code => $m)
                                <label class="pay-option">
                                    <input type="radio" name="payment_method" value="{{ $code }}" @checked($code === 'cash')>
                                    <span class="pay-option-body">
                                        <span class="pay-ico"><x-icon :name="$m['icon']" :size="18" /></span>
                                        <span class="pay-text"><b>{{ $m['label'] }}</b><small>{{ $m['desc'] }}</small></span>
                                        <span class="pay-check"><x-icon name="check" :size="13" /></span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="c-summary">
                    <div class="sumrow"><span>Subtotal</span><span class="tnum" id="sumSub">Rp 0</span></div>
                    <div class="sumrow total"><span>Total</span><span class="tnum" id="sumTotal">Rp 0</span></div>
                </div>
            </div>

            <p class="pay-msg" id="orderMsg" role="alert"></p>
        </div>

        <div class="sheet-foot">
            <div class="sheet-total">
                <small>Total bayar</small>
                <b class="tnum" id="sheetTotal">Rp 0</b>
            </div>
            <button type="button" class="btn btn-primary btn-lg" id="btnCheckout" disabled>
                <x-icon name="check" :size="18" /> <span>Pesan Sekarang</span>
            </button>
        </div>
    </dialog>

    {{-- Mina — barista virtual (visual novel chatbot) --}}
    <x-vn-chatbot />

    <script type="application/json" id="order-data">@json($orderData)</script>
</main>
@endsection

@push('scripts')
    <script src="{{ asset('js/order.js') }}"></script>
    <script src="{{ asset('js/vn-chatbot.js') }}"></script>
@endpush
