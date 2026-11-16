@extends('layouts.app')

@section('title', 'Nota '.$trx->invoice_no)

@section('content')
<div class="page-head">
    <div>
        <h1>Nota {{ $trx->invoice_no }}</h1>
        <p>{{ $trx->created_at->translatedFormat('l, d F Y · H:i') }}</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('reports.index', ['period' => 'all']) }}" class="btn btn-ghost">← Kembali</a>
        <button type="button" class="btn btn-primary" onclick="window.print()"><x-icon name="print" :size="18" /> Cetak</button>
    </div>
</div>

<div class="nota-page">
    <div class="card" style="overflow:hidden">@include('partials.receipt', ['trx' => $trx])</div>

    @if ($trx->is_void && $trx->voidedBy)
        <p class="muted" style="margin-top:12px;text-align:center">Dibatalkan oleh {{ $trx->voidedBy->name }}.</p>
    @endif
</div>
@endsection
