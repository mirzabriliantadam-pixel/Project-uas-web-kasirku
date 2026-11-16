@extends('layouts.app')

@section('title', 'Log Aktivitas')

@php
    $tone = fn ($a) => str_contains($a, 'FAIL') || str_contains($a, 'DELETE') || str_contains($a, 'VOID') ? 'badge-out'
        : (str_starts_with($a, 'LOGIN') || str_starts_with($a, 'LOGOUT') ? 'badge-muted' : (str_starts_with($a, 'SALE') ? 'badge-ok' : 'badge-info'));
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Log Aktivitas</h1>
        <p>Jejak audit: siapa melakukan apa dan kapan.</p>
    </div>
</div>

<section class="card">
    <form method="GET" class="toolbar card-pad" style="padding-bottom:14px" data-no-lock>
        <div class="grow input-group">
            <x-icon name="search" :size="18" />
            <input type="search" name="q" class="input" value="{{ $q }}" placeholder="Cari aksi atau keterangan…" aria-label="Cari log">
        </div>
        <button class="btn btn-soft" type="submit">Cari</button>
        @if ($q !== '')<a href="{{ route('logs.index') }}" class="btn btn-ghost">Reset</a>@endif
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Keterangan</th><th>IP</th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr>
                    <td class="tnum">{{ $l->created_at->translatedFormat('d M Y') }}<div class="cell-sub">{{ $l->created_at->format('H:i:s') }}</div></td>
                    <td class="cell-main">{{ $l->user?->name ?? 'Sistem / tamu' }}</td>
                    <td><span class="badge badge-plain {{ $tone($l->action) }}">{{ $l->action }}</span></td>
                    <td>{{ $l->description }}</td>
                    <td class="cell-sub tnum">{{ $l->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty"><x-icon name="shield" :size="38" /><b>Belum ada aktivitas</b></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</section>
@endsection
