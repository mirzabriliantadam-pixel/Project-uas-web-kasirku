@extends('layouts.app')

@section('title', 'Riwayat Stok')

@php
    $badge = ['in' => 'badge-ok', 'out' => 'badge-out', 'adjust' => 'badge-info', 'sale' => 'badge-muted', 'void' => 'badge-low'];
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Riwayat Stok</h1>
        <p>Jejak setiap stok masuk, keluar, penjualan, dan pembatalan.</p>
    </div>
</div>

<section class="card">
    <form method="GET" class="toolbar card-pad" style="padding-bottom:14px" data-no-lock>
        <div class="grow input-group">
            <x-icon name="search" :size="18" />
            <input type="search" name="q" class="input" value="{{ $filters['q'] }}" placeholder="Cari nama produk…" aria-label="Cari produk">
        </div>
        <select name="type" class="select" aria-label="Jenis" onchange="this.form.submit()">
            <option value="">Semua jenis</option>
            @foreach ($types as $k => $label)
                <option value="{{ $k }}" @selected($filters['type'] === $k)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-soft" type="submit">Cari</button>
        @if ($filters['q'] !== '' || $filters['type'])<a href="{{ route('stock.movements') }}" class="btn btn-ghost">Reset</a>@endif
    </form>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Waktu</th><th>Produk</th><th>Jenis</th><th class="r">Perubahan</th><th class="r">Stok akhir</th><th>Oleh</th><th>Catatan</th></tr></thead>
            <tbody>
            @forelse ($movements as $m)
                <tr>
                    <td class="tnum">{{ $m->created_at->translatedFormat('d M Y') }}<div class="cell-sub">{{ $m->created_at->format('H:i') }}</div></td>
                    <td class="cell-main">{{ $m->product?->name ?? '—' }}</td>
                    <td><span class="badge {{ $badge[$m->type] ?? 'badge-muted' }}">{{ $m->type_label }}</span></td>
                    <td class="r tnum {{ $m->qty >= 0 ? 'mv-in' : 'mv-out' }}">{{ $m->qty >= 0 ? '+' : '−' }}{{ abs($m->qty) }}</td>
                    <td class="r tnum">{{ $m->stock_after }}</td>
                    <td>{{ $m->user?->name ?? '—' }}</td>
                    <td class="cell-sub">{{ $m->note ?? '' }}</td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty"><x-icon name="history" :size="38" /><b>Belum ada riwayat</b>Pergerakan stok akan tercatat di sini.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $movements->links() }}
</section>
@endsection
