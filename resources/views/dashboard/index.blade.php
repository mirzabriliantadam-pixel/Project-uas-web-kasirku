@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $user = auth()->user();
    $hour = (int) now()->format('H');
    $greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
    $methodIcon = ['cash' => 'cash', 'qris' => 'qr', 'transfer' => 'bank', 'ewallet' => 'wallet'];
    $methodLabel = config('kasirku.payment_methods');
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $greet }}, {{ \Illuminate\Support\Str::before($user->name, ' ') }} ☕</h1>
        <p>Ringkasan penjualan <strong>{{ strtolower($periods[$period]) }}</strong> &amp; pesanan berjalan hari ini.</p>
    </div>
    <div class="page-actions">
        <div class="chips" role="tablist" aria-label="Periode">
            @foreach ($periods as $key => $label)
                <a href="{{ route('dashboard', ['period' => $key]) }}" class="chip {{ $period === $key ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
        <a href="{{ route('pos') }}" class="btn btn-ghost"><x-icon name="cart" :size="18" /> Kasir</a>
        <a href="{{ route('orders.index') }}" class="btn btn-primary"><x-icon name="chef" :size="18" /> Pesanan Masuk
            @if ($activeOrderCount > 0)<span class="btn-pill">{{ $activeOrderCount }}</span>@endif
        </a>
    </div>
</div>

{{-- KPI --}}
<div class="grid grid-4">
    <article class="card kpi hero">
        <div class="kpi-top"><span>Total Omzet</span><span class="kpi-ico"><x-icon name="wallet" :size="20" /></span></div>
        <div class="kpi-value">{{ rupiah($omzet) }}</div>
        <div class="kpi-note">Pendapatan lunas setelah diskon</div>
    </article>

    <article class="card kpi">
        <div class="kpi-top"><span>Transaksi Lunas</span><span class="kpi-ico blue"><x-icon name="receipt" :size="20" /></span></div>
        <div class="kpi-value">{{ number_format($trxCount, 0, ',', '.') }}</div>
        <div class="kpi-note">{{ $todaySelfOrders }} pesanan self-order hari ini</div>
    </article>

    <article class="card kpi">
        <div class="kpi-top"><span>Pesanan Berjalan</span><span class="kpi-ico amber"><x-icon name="chef" :size="20" /></span></div>
        <div class="kpi-value">{{ $activeOrderCount }}</div>
        <div class="kpi-note">{{ $pendingCount }} menunggu bayar · {{ $processingCount }} diproses</div>
    </article>

    @if ($user->isAdmin())
        <article class="card kpi">
            <div class="kpi-top"><span>Keuntungan Bersih</span><span class="kpi-ico green"><x-icon name="sparkle" :size="20" /></span></div>
            <div class="kpi-value" style="color:var(--success)">{{ rupiah($laba) }}</div>
            <div class="kpi-note">Rata-rata nota {{ rupiah($average) }}</div>
        </article>
    @else
        <article class="card kpi">
            <div class="kpi-top"><span>Rata-rata / Transaksi</span><span class="kpi-ico green"><x-icon name="trend" :size="20" /></span></div>
            <div class="kpi-value">{{ rupiah($average) }}</div>
            <div class="kpi-note">{{ $lowStockCount }} menu perlu restock</div>
        </article>
    @endif
</div>

{{-- Pesanan aktif --}}
<section class="card" style="margin-top:16px">
    <div class="card-head">
        <div>
            <h2><x-icon name="chef" :size="18" /> Pesanan Aktif</h2>
            <small>{{ $pendingCount }} menunggu pembayaran · {{ $confirmedCount }} dikonfirmasi · {{ $processingCount }} sedang diproses</small>
        </div>
        <a href="{{ route('orders.index') }}" class="btn btn-soft btn-sm">Kelola semua <x-icon name="arrow-right" :size="15" /></a>
    </div>
    <div class="card-body">
        @if ($activeOrders->isEmpty())
            <div class="empty" style="padding:22px 0 8px">
                <x-icon name="coffee" :size="36" />
                <b>Belum ada pesanan berjalan</b>
                Pesanan dari pelanggan yang scan QR meja akan muncul di sini secara otomatis.
            </div>
        @else
            <div class="order-mini-grid">
                @foreach ($activeOrders as $o)
                    <article class="order-mini">
                        <div class="order-mini-top">
                            <span class="table-chip"><x-icon name="table" :size="15" /> {{ $o->table_number ? 'Meja '.$o->table_number : 'Kasir' }}</span>
                            <span class="badge {{ $o->order_status_badge }}">{{ $o->order_status_label }}</span>
                        </div>
                        <div class="order-mini-meta">
                            <b>{{ $o->invoice_no }}</b>
                            <span>{{ $o->created_at->diffForHumans() }}</span>
                        </div>
                        <ul class="order-mini-items">
                            @foreach ($o->items->take(3) as $it)
                                <li><span>{{ $it->qty }}× {{ $it->name }}</span><span>{{ rupiah($it->subtotal) }}</span></li>
                            @endforeach
                            @if ($o->items->count() > 3)<li class="muted"><span>+{{ $o->items->count() - 3 }} item lain</span></li>@endif
                        </ul>
                        <div class="order-mini-foot">
                            <strong class="tnum">{{ rupiah($o->total) }}</strong>
                            @if ($o->order_status === 'pending')
                                <form method="POST" action="{{ route('orders.status', $o) }}">
                                    @csrf <input type="hidden" name="action" value="confirm">
                                    <button class="btn btn-primary btn-sm" type="submit"><x-icon name="check" :size="15" /> Konfirmasi Bayar</button>
                                </form>
                            @elseif ($o->order_status === 'confirmed')
                                <form method="POST" action="{{ route('orders.status', $o) }}">
                                    @csrf <input type="hidden" name="action" value="process">
                                    <button class="btn btn-primary btn-sm" type="submit"><x-icon name="flame" :size="15" /> Dimasak / Buat</button>
                                </form>
                            @elseif ($o->order_status === 'processing')
                                <form method="POST" action="{{ route('orders.status', $o) }}">
                                    @csrf <input type="hidden" name="action" value="done">
                                    <button class="btn btn-primary btn-sm" type="submit"><x-icon name="check" :size="15" /> Selesai</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>

<div class="grid grid-main mt">
    <div class="stack">
        {{-- Grafik 7 hari --}}
        <section class="card">
            <div class="card-head">
                <h2>Omzet 7 hari terakhir</h2>
                <small>Total: {{ rupiah($chart->sum('total')) }}</small>
            </div>
            <div class="card-body">
                <div class="chart" role="img" aria-label="Grafik batang omzet 7 hari terakhir">
                    @foreach ($chart as $d)
                        <div class="col {{ $d['today'] ? 'today' : '' }}" title="{{ $d['date'] }}: {{ rupiah($d['total']) }}">
                            <div class="area">
                                <div class="bar-v" style="height: {{ $d['total'] > 0 ? max(3, round($d['total'] / $chartMax * 100)) : 0 }}%">
                                    @if ($d['total'] > 0)<span class="val">{{ rupiah_short($d['total']) }}</span>@endif
                                </div>
                            </div>
                            <div class="lbl">{{ $d['label'] }}<small>{{ $d['date'] }}</small></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Transaksi terbaru --}}
        <section class="card">
            <div class="card-head">
                <h2>Transaksi terbaru</h2>
                <a href="{{ route('reports.index', ['period' => 'all']) }}" class="btn btn-ghost btn-sm">Lihat semua</a>
            </div>
            <div class="table-wrap" style="margin-top:14px">
                <table>
                    <thead><tr><th>Nota</th><th>Meja / Kasir</th><th>Bayar</th><th class="r">Total</th></tr></thead>
                    <tbody>
                    @forelse ($recent as $t)
                        <tr class="{{ $t->is_void ? 'is-void' : '' }}">
                            <td>
                                <a href="{{ route('transactions.show', $t) }}" class="cell-main" target="_blank" rel="noopener">{{ $t->invoice_no }}</a>
                                <div class="cell-sub">{{ $t->created_at->translatedFormat('d M, H:i') }}</div>
                            </td>
                            <td>
                                @if ($t->table_number)
                                    <span class="table-chip sm"><x-icon name="table" :size="13" /> Meja {{ $t->table_number }}</span>
                                @else
                                    {{ $t->user?->name ?? '—' }}
                                @endif
                            </td>
                            <td><span class="method"><x-icon :name="$methodIcon[$t->payment_method] ?? 'cash'" :size="16" /> {{ $t->method_label }}</span></td>
                            <td class="r">
                                <span class="cell-main tnum">{{ rupiah($t->total) }}</span>
                                @if ($t->is_void)<div><span class="badge badge-void">Batal</span></div>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty"><x-icon name="receipt" :size="34" /><b>Belum ada transaksi</b>Transaksi pertama akan muncul di sini.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="stack">
        {{-- Stok kritis --}}
        <section class="card">
            <div class="card-head">
                <h2>Peringatan stok</h2>
                @if ($lowStockCount > 0)<span class="badge badge-low badge-plain">{{ $lowStockCount }} menu</span>@endif
            </div>
            <div class="card-body">
                @if ($lowStock->isEmpty())
                    <div class="empty" style="padding:18px 0 4px"><x-icon name="check" :size="34" /><b>Semua stok aman</b>Tidak ada menu yang menipis.</div>
                @else
                    <ul class="list">
                        @foreach ($lowStock as $p)
                            <li>
                                <div class="grow">
                                    <div class="ttl">{{ $p->name }}</div>
                                    <div class="cell-sub">Batas {{ $p->min_stock }} {{ $p->unit }}</div>
                                </div>
                                <span class="badge {{ $p->stock <= 0 ? 'badge-out' : 'badge-low' }}">{{ $p->stock <= 0 ? 'Habis' : 'Sisa '.$p->stock }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('products.index', ['status' => 'low']) }}" class="btn btn-soft btn-sm btn-block" style="margin-top:14px">Kelola stok</a>
                @endif
            </div>
        </section>

        {{-- Terlaris --}}
        <section class="card">
            <div class="card-head"><h2>Menu terlaris</h2></div>
            <div class="card-body">
                @if ($top->isEmpty())
                    <div class="empty" style="padding:18px 0 4px"><x-icon name="coffee" :size="34" /><b>Belum ada penjualan</b>Pada periode ini.</div>
                @else
                    <ol class="list">
                        @foreach ($top as $i => $row)
                            <li>
                                <span class="rank {{ $i === 0 ? 'r1' : '' }}">{{ $i + 1 }}</span>
                                <div class="grow">
                                    <div class="ttl">{{ $row->name }}</div>
                                    <div class="bar"><i style="width: {{ round($row->qty / $topMax * 100) }}%"></i></div>
                                </div>
                                <strong class="tnum">{{ $row->qty }}×</strong>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </section>

        {{-- Metode pembayaran --}}
        <section class="card">
            <div class="card-head"><h2>Metode pembayaran</h2></div>
            <div class="card-body">
                @if ($methods->isEmpty())
                    <p class="muted">Belum ada data pada periode ini.</p>
                @else
                    @php $methodTotal = max(1, $methods->sum('total')); @endphp
                    <ul class="list">
                        @foreach ($methods as $m)
                            <li>
                                <span class="kpi-ico" style="width:34px;height:34px"><x-icon :name="$methodIcon[$m->payment_method] ?? 'cash'" :size="18" /></span>
                                <div class="grow">
                                    <div class="ttl">{{ $methodLabel[$m->payment_method] ?? $m->payment_method }}</div>
                                    <div class="cell-sub">{{ $m->trx }} transaksi · {{ round($m->total / $methodTotal * 100) }}%</div>
                                </div>
                                <strong class="tnum">{{ rupiah($m->total) }}</strong>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection
