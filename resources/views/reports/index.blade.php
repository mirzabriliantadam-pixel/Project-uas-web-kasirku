@extends('layouts.app')

@section('title', 'Riwayat & Laporan')

@php
    $isAdmin = auth()->user()->isAdmin();
    $quick = ['today' => 'Harian', 'week' => 'Mingguan', 'month' => 'Bulanan', 'all' => 'Semua'];
    $methodIcon = ['cash' => 'cash', 'qris' => 'qr', 'transfer' => 'bank', 'ewallet' => 'wallet'];
    $keep = fn (array $extra) => array_filter(array_merge(request()->except(['page', 'from', 'to', 'period']), $extra), fn ($v) => $v !== null && $v !== '');
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Riwayat &amp; Laporan</h1>
        <p>Pantau omzet{{ $isAdmin ? ', laba,' : '' }} pendapatan harian/bulanan dan seluruh riwayat pesanan.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('reports.export', request()->query()) }}" class="btn btn-ghost"><x-icon name="download" :size="18" /> Ekspor CSV</a>
    </div>
</div>

{{-- Filter --}}
<section class="card card-pad" style="margin-bottom:16px">
    <div class="chips" style="margin-bottom:14px">
        @foreach ($quick as $k => $label)
            <a class="chip {{ $filters['period'] === $k ? 'active' : '' }}" href="{{ route('reports.index', $keep(['period' => $k])) }}">{{ $label }}</a>
        @endforeach
    </div>
    <form method="GET" class="toolbar" data-no-lock>
        <div class="field" style="flex-direction:row;align-items:center;gap:8px">
            <label for="r-from">Dari</label>
            <input id="r-from" type="date" name="from" class="input" value="{{ $filters['from'] }}">
        </div>
        <div class="field" style="flex-direction:row;align-items:center;gap:8px">
            <label for="r-to">Sampai</label>
            <input id="r-to" type="date" name="to" class="input" value="{{ $filters['to'] }}">
        </div>
        <select name="method" class="select" aria-label="Metode">
            <option value="">Semua metode</option>
            @foreach ($methods as $k => $label)
                <option value="{{ $k }}" @selected($filters['method'] === $k)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="status" class="select" aria-label="Status">
            <option value="">Semua status</option>
            <option value="paid" @selected($filters['status'] === 'paid')>Lunas</option>
            <option value="pending" @selected($filters['status'] === 'pending')>Belum Bayar</option>
            <option value="void" @selected($filters['status'] === 'void')>Batal</option>
        </select>
        <input type="number" name="table" min="1" max="{{ config('kasirku.max_tables', 20) }}" class="input" style="width:110px" value="{{ $filters['table'] }}" placeholder="Meja" aria-label="Nomor meja">
        <div class="grow input-group">
            <x-icon name="search" :size="18" />
            <input type="search" name="q" class="input" value="{{ $filters['q'] }}" placeholder="No. nota / meja / nama…" aria-label="Cari transaksi">
        </div>
        <button class="btn btn-primary" type="submit"><x-icon name="filter" :size="16" /> Terapkan</button>
    </form>
</section>

{{-- Ringkasan --}}
<div class="grid {{ $isAdmin ? 'grid-4' : 'grid-3' }}" style="margin-bottom:16px">
    <article class="card kpi hero">
        <div class="kpi-top"><span>Omzet</span><span class="kpi-ico"><x-icon name="wallet" :size="20" /></span></div>
        <div class="kpi-value">{{ rupiah($summary->omzet) }}</div>
        <div class="kpi-note">Diskon diberikan: {{ rupiah($summary->diskon) }}</div>
    </article>
    <article class="card kpi">
        <div class="kpi-top"><span>Transaksi lunas</span><span class="kpi-ico blue"><x-icon name="receipt" :size="20" /></span></div>
        <div class="kpi-value">{{ number_format($summary->trx, 0, ',', '.') }}</div>
        <div class="kpi-note">{{ $pendingCount }} belum bayar · {{ $voidCount }} dibatalkan</div>
    </article>
    @if ($isAdmin)
        <article class="card kpi">
            <div class="kpi-top"><span>Laba bersih</span><span class="kpi-ico green"><x-icon name="sparkle" :size="20" /></span></div>
            <div class="kpi-value" style="color:var(--success)">{{ rupiah($summary->laba) }}</div>
            <div class="kpi-note">Margin {{ $summary->omzet > 0 ? round($summary->laba / $summary->omzet * 100) : 0 }}%</div>
        </article>
    @endif
    <article class="card kpi">
        <div class="kpi-top"><span>Rata-rata nota</span><span class="kpi-ico amber"><x-icon name="trend" :size="20" /></span></div>
        <div class="kpi-value">{{ rupiah($summary->trx > 0 ? round($summary->omzet / $summary->trx) : 0) }}</div>
    </article>
</div>

<section class="card">
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>No. Nota</th><th>Waktu</th><th>Meja</th><th>Pelanggan / Kasir</th><th>Item</th><th>Metode</th><th class="r">Total</th>@if ($isAdmin)<th class="r">Laba</th>@endif<th>Status</th><th class="r">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse ($transactions as $t)
                <tr class="{{ $t->is_void ? 'is-void' : '' }}">
                    <td class="cell-main">{{ $t->invoice_no }}
                        @if ($t->is_self_order)<div class="cell-sub">Self Order</div>@endif
                    </td>
                    <td class="tnum">{{ $t->created_at->translatedFormat('d M Y') }}<div class="cell-sub">{{ $t->created_at->format('H:i') }}</div></td>
                    <td>
                        @if ($t->table_number)
                            <span class="table-chip sm"><x-icon name="table" :size="13" /> Meja {{ $t->table_number }}</span>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td>{{ $t->customer_name ?: ($t->user?->name ?? '—') }}</td>
                    <td class="tnum">{{ $t->item_count }} item</td>
                    <td><span class="method"><x-icon :name="$methodIcon[$t->payment_method] ?? 'cash'" :size="16" /> {{ $t->method_label }}</span></td>
                    <td class="r tnum cell-main">{{ rupiah($t->total) }}@if ($t->discount > 0)<div class="cell-sub">diskon {{ rupiah($t->discount) }}</div>@endif</td>
                    @if ($isAdmin)<td class="r tnum" style="color:var(--success);font-weight:700">{{ rupiah($t->profit) }}</td>@endif
                    <td>
                        <span class="badge {{ $t->payment_status_badge }}">{{ $t->payment_status_label }}</span>
                        @if ($t->is_self_order || $t->order_status !== 'done')
                            <div style="margin-top:4px"><span class="badge badge-plain {{ $t->order_status_badge }}">{{ $t->order_status_label }}</span></div>
                        @endif
                    </td>
                    <td>
                        <div class="row-actions">
                            <button type="button" class="btn btn-ghost btn-sm" data-nota="{{ route('transactions.show', ['transaction' => $t, 'partial' => 1]) }}"><x-icon name="eye" :size="15" /> Nota</button>
                            @if ($isAdmin && ! $t->is_void)
                                <button type="button" class="btn btn-danger-soft btn-sm" data-void="{{ route('transactions.void', $t) }}" data-no="{{ $t->invoice_no }}"><x-icon name="ban" :size="15" /> Batal</button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $isAdmin ? 10 : 9 }}"><div class="empty"><x-icon name="receipt" :size="38" /><b>Tidak ada transaksi</b>Coba ubah rentang tanggal atau filter.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $transactions->links() }}
</section>

{{-- Dialog nota --}}
<dialog id="notaDlg" class="receipt-dlg">
    <div class="dlg-head"><h3>Detail nota</h3><button type="button" class="icon-btn" data-close aria-label="Tutup"><x-icon name="x" :size="18" /></button></div>
    <div class="receipt-wrap" id="notaBody" style="margin:16px 22px"></div>
    <div class="dlg-foot">
        <button type="button" class="btn btn-ghost" data-close>Tutup</button>
        <button type="button" class="btn btn-primary" onclick="window.print()"><x-icon name="print" :size="18" /> Cetak</button>
    </div>
</dialog>

@if ($isAdmin)
    <dialog id="voidDlg" class="sm">
        <form method="POST" id="voidForm" action="#" style="display:flex;flex-direction:column;min-height:0">
            @csrf
            <div class="dlg-head"><h3>Batalkan transaksi</h3><button type="button" class="icon-btn" data-close aria-label="Tutup"><x-icon name="x" :size="18" /></button></div>
            <div class="dlg-body stack" style="gap:12px">
                <p class="muted">Nota <b id="voidNo" style="color:var(--text)"></b> akan dibatalkan dan stok barang dikembalikan. Tindakan ini tidak bisa diurungkan.</p>
                <div class="field">
                    <label for="v-reason">Alasan pembatalan</label>
                    <input id="v-reason" name="reason" class="input" maxlength="200" required placeholder="mis. Salah input / pelanggan batal">
                </div>
            </div>
            <div class="dlg-foot">
                <button type="button" class="btn btn-ghost" data-close>Kembali</button>
                <button type="submit" class="btn btn-danger">Ya, batalkan</button>
            </div>
        </form>
    </dialog>
@endif
@endsection

@push('scripts')
<script>
    document.addEventListener('click', async (e) => {
        const nota = e.target.closest('[data-nota]');
        if (nota) {
            const body = document.getElementById('notaBody');
            body.innerHTML = '<p class="muted" style="padding:24px;text-align:center">Memuat…</p>';
            KK.open('notaDlg');
            try {
                const res = await fetch(nota.dataset.nota, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                if (!res.ok) throw new Error();
                body.innerHTML = await res.text();
            } catch (err) {
                body.innerHTML = '<p class="muted" style="padding:24px;text-align:center">Gagal memuat nota.</p>';
            }
            return;
        }
        const v = e.target.closest('[data-void]');
        if (v) {
            document.getElementById('voidForm').action = v.dataset.void;
            document.getElementById('voidNo').textContent = v.dataset.no;
            document.getElementById('v-reason').value = '';
            KK.open('voidDlg');
            document.getElementById('v-reason').focus();
        }
    });
</script>
@endpush
