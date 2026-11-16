@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $user = auth()->user();
    $hour = (int) now()->format('H');
    $greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
    $methodIcon = ['cash' => 'cash', 'qris' => 'qr', 'transfer' => 'bank'];
    $methodLabel = config('kasirku.payment_methods');
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $greet }}, {{ \Illuminate\Support\Str::before($user->name, ' ') }} 👋</h1>
        <p>Ringkasan penjualan <strong>{{ strtolower($periods[$period]) }}</strong>.</p>
    </div>
    <div class="page-actions">
        <div class="chips" role="tablist" aria-label="Periode">
            @foreach ($periods as $key => $label)
                <a href="{{ route('dashboard', ['period' => $key]) }}" class="chip {{ $period === $key ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
        <a href="{{ route('pos') }}" class="btn btn-primary"><x-icon name="cart" :size="18" /> Buka Kasir</a>
    </div>
</div>

{{-- KPI --}}
<div class="grid grid-4">
    <article class="card kpi hero">
        <div class="kpi-top"><span>Total Omzet</span><span class="kpi-ico"><x-icon name="wallet" :size="20" /></span></div>
        <div class="kpi-value">{{ rupiah($omzet) }}</div>
        <div class="kpi-note">Pendapatan kotor setelah diskon</div>
    </article>

    <article class="card kpi">
        <div class="kpi-top"><span>Transaksi Sukses</span><span class="kpi-ico blue"><x-icon name="receipt" :size="20" /></span></div>
        <div class="kpi-value">{{ number_format($trxCount, 0, ',', '.') }}</div>
        <div class="kpi-note">Nota lunas (tidak termasuk batal)</div>
    </article>

    <article class="card kpi">
        <div class="kpi-top"><span>Rata-rata / Transaksi</span><span class="kpi-ico amber"><x-icon name="trend" :size="20" /></span></div>
        <div class="kpi-value">{{ rupiah($average) }}</div>
        <div class="kpi-note">Nilai belanja rata-rata pelanggan</div>
    </article>

    @if ($user->isAdmin())
        <article class="card kpi">
            <div class="kpi-top"><span>Keuntungan Bersih</span><span class="kpi-ico green"><x-icon name="sparkle" :size="20" /></span></div>
            <div class="kpi-value" style="color:var(--success)">{{ rupiah($laba) }}</div>
            <div class="kpi-note">Harga jual − harga modal</div>
        </article>
    @else
        <article class="card kpi">
            <div class="kpi-top"><span>Stok Perlu Perhatian</span><span class="kpi-ico amber"><x-icon name="alert" :size="20" /></span></div>
            <div class="kpi-value">{{ $lowStockCount }}</div>
            <div class="kpi-note">Produk menipis atau habis</div>
        </article>
    @endif
</div>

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
                    <thead><tr><th>Nota</th><th>Kasir</th><th>Bayar</th><th class="r">Total</th></tr></thead>
                    <tbody>
                    @forelse ($recent as $t)
                        <tr class="{{ $t->is_void ? 'is-void' : '' }}">
                            <td>
                                <a href="{{ route('transactions.show', $t) }}" class="cell-main" target="_blank" rel="noopener">{{ $t->invoice_no }}</a>
                                <div class="cell-sub">{{ $t->created_at->translatedFormat('d M, H:i') }}</div>
                            </td>
                            <td>{{ $t->user?->name ?? '—' }}</td>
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
                @if ($lowStockCount > 0)<span class="badge badge-low badge-plain">{{ $lowStockCount }} produk</span>@endif
            </div>
            <div class="card-body">
                @if ($lowStock->isEmpty())
                    <div class="empty" style="padding:18px 0 4px"><x-icon name="check" :size="34" /><b>Semua stok aman</b>Tidak ada produk yang menipis.</div>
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
            <div class="card-head"><h2>Produk terlaris</h2></div>
            <div class="card-body">
                @if ($top->isEmpty())
                    <div class="empty" style="padding:18px 0 4px"><x-icon name="box" :size="34" /><b>Belum ada penjualan</b>Pada periode ini.</div>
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
