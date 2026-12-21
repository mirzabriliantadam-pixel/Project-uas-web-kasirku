@extends('layouts.app')

@section('title', 'Pesanan Masuk')

@php
    $methodIcon = ['cash' => 'cash', 'qris' => 'qr', 'transfer' => 'bank', 'ewallet' => 'wallet'];
    $autoRefresh = in_array($status, ['active', 'pending', 'confirmed', 'processing'], true);
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Pesanan Masuk</h1>
        <p>Kelola pesanan pelanggan: konfirmasi pembayaran → masak/buat → selesai.</p>
    </div>
    <div class="page-actions">
        <form method="GET" action="{{ route('orders.index') }}" class="toolbar" data-no-lock>
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="input-group">
                <x-icon name="search" :size="17" />
                <input type="search" name="q" class="input" value="{{ $q }}" placeholder="Cari nota / meja / nama…" aria-label="Cari pesanan" style="min-width:210px">
            </div>
            <button class="btn btn-soft" type="submit">Cari</button>
            <button type="button" class="btn btn-ghost" onclick="window.location.reload()"><x-icon name="refresh" :size="16" /> Muat ulang</button>
        </form>
    </div>
</div>

{{-- Tab status --}}
<div class="chips order-tabs" role="tablist" aria-label="Filter status pesanan">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('orders.index', array_filter(['status' => $key, 'q' => $q])) }}"
           class="chip {{ $status === $key ? 'active' : '' }}">
            {{ $label }}
            <span class="chip-count">{{ $counts[$key] ?? 0 }}</span>
        </a>
    @endforeach
</div>

@if ($status === 'active' && $orders->total() > 0)
    <p class="muted auto-refresh-note" data-auto-refresh="{{ $autoRefresh ? '1' : '0' }}">
        <x-icon name="clock" :size="15" /> Halaman diperbarui otomatis setiap 15 detik · terakhir {{ now()->format('H:i:s') }}
    </p>
@endif

<div class="order-grid">
    @forelse ($orders as $o)
        <article class="card order-card order-{{ $o->order_status }}">
            <header class="order-card-head">
                <div class="order-table">
                    <span class="table-badge {{ $o->table_number ? '' : 'kasir' }}">
                        @if ($o->table_number)
                            <small>Meja</small><b>{{ $o->table_number }}</b>
                        @else
                            <x-icon name="store" :size="22" /><small>Kasir</small>
                        @endif
                    </span>
                    <div>
                        <div class="order-invoice">{{ $o->invoice_no }}</div>
                        <div class="cell-sub">{{ $o->created_at->translatedFormat('d M Y, H:i') }} · {{ $o->created_at->diffForHumans() }}</div>
                    </div>
                </div>
                <div class="order-tags">
                    <span class="badge {{ $o->order_status_badge }}">{{ $o->order_status_label }}</span>
                    <span class="badge badge-plain {{ $o->is_self_order ? 'badge-info' : 'badge-muted' }}">{{ $o->is_self_order ? 'Self Order' : 'Kasir' }}</span>
                </div>
            </header>

            <div class="order-card-body">
                @if ($o->customer_name)
                    <div class="order-customer"><x-icon name="user" :size="15" /> {{ $o->customer_name }}</div>
                @endif

                <ul class="order-items">
                    @foreach ($o->items as $it)
                        <li>
                            <span class="qty">{{ $it->qty }}×</span>
                            <span class="nm">{{ $it->name }}</span>
                            <span class="pr tnum">{{ rupiah($it->subtotal) }}</span>
                        </li>
                    @endforeach
                </ul>

                @if ($o->order_notes)
                    <div class="order-note">
                        <x-icon name="note" :size="15" />
                        <span><b>Catatan:</b> {{ $o->order_notes }}</span>
                    </div>
                @endif

                <div class="order-summary">
                    <span class="method"><x-icon :name="$methodIcon[$o->payment_method] ?? 'cash'" :size="16" /> {{ $o->method_label }}</span>
                    <span class="badge badge-plain {{ $o->payment_status_badge }}">{{ $o->payment_status_label }}</span>
                    <strong class="order-total tnum">{{ rupiah($o->total) }}</strong>
                </div>

                @if ($o->order_status === 'cancelled' && $o->void_reason)
                    <div class="alert alert-danger" style="padding:9px 12px;font-size:12.5px">
                        <x-icon name="x-circle" :size="16" /><span>Dibatalkan: {{ $o->void_reason }}</span>
                    </div>
                @endif
            </div>

            <footer class="order-card-foot">
                @if ($o->order_status === 'pending')
                    <form method="POST" action="{{ route('orders.status', $o) }}">
                        @csrf <input type="hidden" name="action" value="confirm">
                        <button type="submit" class="btn btn-primary"><x-icon name="check" :size="17" /> Konfirmasi Bayar</button>
                    </form>
                    <button type="button" class="btn btn-danger-soft" data-cancel
                            data-url="{{ route('orders.status', $o) }}" data-invoice="{{ $o->invoice_no }}"
                            data-table="{{ $o->table_number ? 'Meja '.$o->table_number : 'Kasir' }}">
                        <x-icon name="ban" :size="16" /> Batalkan
                    </button>
                @elseif ($o->order_status === 'confirmed')
                    <form method="POST" action="{{ route('orders.status', $o) }}">
                        @csrf <input type="hidden" name="action" value="process">
                        <button type="submit" class="btn btn-primary"><x-icon name="flame" :size="17" /> Dimasak / Dibuat</button>
                    </form>
                    <button type="button" class="btn btn-danger-soft" data-cancel
                            data-url="{{ route('orders.status', $o) }}" data-invoice="{{ $o->invoice_no }}"
                            data-table="{{ $o->table_number ? 'Meja '.$o->table_number : 'Kasir' }}">
                        <x-icon name="ban" :size="16" /> Batalkan
                    </button>
                @elseif ($o->order_status === 'processing')
                    <form method="POST" action="{{ route('orders.status', $o) }}">
                        @csrf <input type="hidden" name="action" value="done">
                        <button type="submit" class="btn btn-primary"><x-icon name="check-circle" :size="17" /> Tandai Selesai</button>
                    </form>
                    <button type="button" class="btn btn-danger-soft" data-cancel
                            data-url="{{ route('orders.status', $o) }}" data-invoice="{{ $o->invoice_no }}"
                            data-table="{{ $o->table_number ? 'Meja '.$o->table_number : 'Kasir' }}">
                        <x-icon name="ban" :size="16" /> Batalkan
                    </button>
                @elseif ($o->order_status === 'done')
                    <span class="order-done-note"><x-icon name="check-circle" :size="17" /> Pesanan selesai {{ $o->completed_at?->diffForHumans() ?? '' }}</span>
                    <a href="{{ route('transactions.show', $o) }}" class="btn btn-ghost btn-sm" target="_blank" rel="noopener"><x-icon name="receipt" :size="15" /> Nota</a>
                @else
                    <span class="order-done-note muted"><x-icon name="x-circle" :size="17" /> Pesanan dibatalkan</span>
                    <a href="{{ route('transactions.show', $o) }}" class="btn btn-ghost btn-sm" target="_blank" rel="noopener"><x-icon name="receipt" :size="15" /> Nota</a>
                @endif
            </footer>
        </article>
    @empty
        <div class="card empty" style="grid-column:1/-1;padding:54px 20px">
            <x-icon name="chef" :size="44" />
            <b>{{ $q !== '' ? 'Tidak ada pesanan yang cocok' : 'Belum ada pesanan di daftar ini' }}</b>
            {{ $q !== '' ? 'Coba kata kunci lain atau ganti tab status.' : 'Pesanan baru dari pelanggan akan muncul di sini.' }}
        </div>
    @endforelse
</div>

{{ $orders->links() }}

{{-- Dialog pembatalan --}}
<dialog id="cancelDlg" class="sm">
    <form method="POST" id="cancelForm" action="#">
        @csrf
        <input type="hidden" name="action" value="cancel">
        <div class="dlg-head">
            <h3>Batalkan pesanan</h3>
            <button type="button" class="icon-btn" data-close aria-label="Tutup"><x-icon name="x" :size="18" /></button>
        </div>
        <div class="dlg-body stack" style="gap:12px">
            <p class="muted">Pesanan <b id="cancelNo" style="color:var(--text)"></b> (<span id="cancelTable"></span>) akan dibatalkan dan stok menu dikembalikan.</p>
            <div class="field">
                <label for="cancelReason">Alasan pembatalan</label>
                <input id="cancelReason" name="reason" class="input" maxlength="200" required placeholder="mis. Pelanggan batal / salah pesan">
            </div>
        </div>
        <div class="dlg-foot">
            <button type="button" class="btn btn-ghost" data-close>Kembali</button>
            <button type="submit" class="btn btn-danger">Ya, batalkan</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script>
(function () {
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-cancel]');
        if (!btn) return;
        document.getElementById('cancelForm').action = btn.dataset.url;
        document.getElementById('cancelNo').textContent = btn.dataset.invoice;
        document.getElementById('cancelTable').textContent = btn.dataset.table;
        document.getElementById('cancelReason').value = '';
        KK.open('cancelDlg');
        setTimeout(function () { document.getElementById('cancelReason').focus(); }, 60);
    });

    // Auto-refresh daftar pesanan aktif agar pesanan baru cepat terlihat
    var note = document.querySelector('[data-auto-refresh="1"]');
    if (note) {
        var refreshing = false;
        setInterval(function () {
            if (document.hidden || refreshing) return;
            var openDlg = document.querySelector('dialog[open]');
            var typing = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement && document.activeElement.tagName);
            if (openDlg || typing) return;
            refreshing = true;
            var url = new URL(window.location.href);
            url.searchParams.set('_r', Date.now());
            fetch(url.toString(), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.ok ? r.text() : null; })
                .then(function (html) {
                    if (!html) return;
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var fresh = doc.querySelector('.order-grid');
                    var cur = document.querySelector('.order-grid');
                    var freshTabs = doc.querySelector('.order-tabs');
                    var curTabs = document.querySelector('.order-tabs');
                    if (fresh && cur) cur.innerHTML = fresh.innerHTML;
                    if (freshTabs && curTabs) curTabs.innerHTML = freshTabs.innerHTML;
                    var freshNote = doc.querySelector('.auto-refresh-note');
                    if (freshNote && note) note.innerHTML = freshNote.innerHTML;
                })
                .catch(function () {})
                .finally(function () { refreshing = false; });
        }, 15000);
    }
})();
</script>
@endpush
