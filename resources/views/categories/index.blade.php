@extends('layouts.app')

@section('title', 'Kategori')

@php $ce = $errors->getBag('category'); @endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Kategori</h1>
        <p>Kelompokkan produk agar mudah dicari di kasir.</p>
    </div>
</div>

<div class="grid grid-side">
    <section class="card card-pad">
        <h2 class="card-title" style="margin-bottom:14px">Tambah kategori</h2>
        <form method="POST" action="{{ route('categories.store') }}" class="stack" style="gap:12px">
            @csrf
            <div class="field">
                <label for="c-name">Nama kategori</label>
                <input id="c-name" name="name" class="input @if($ce->has('name') && ! old('_edit')) invalid @endif" value="{{ old('_edit') ? '' : old('name') }}" maxlength="40" required placeholder="mis. Makanan Berat">
                @if ($ce->has('name') && ! old('_edit'))<span class="err">{{ $ce->first('name') }}</span>@endif
            </div>
            <button class="btn btn-primary" type="submit"><x-icon name="plus" :size="18" /> Tambah</button>
        </form>
    </section>

    <section class="card">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nama</th><th class="r">Produk</th><th class="r">Aksi</th></tr></thead>
                <tbody>
                @forelse ($categories as $c)
                    <tr>
                        <td>
                            <form method="POST" action="{{ route('categories.update', $c) }}" style="display:flex;gap:8px;align-items:center" data-no-lock>
                                @csrf @method('PUT')
                                <input type="hidden" name="_edit" value="{{ $c->id }}">
                                <input name="name" class="input" value="{{ old('_edit') == $c->id ? old('name') : $c->name }}" maxlength="40" required aria-label="Nama kategori" style="max-width:260px">
                                <button class="btn btn-soft btn-sm" type="submit">Simpan</button>
                            </form>
                            @if (old('_edit') == $c->id && $ce->has('name'))<span class="err" style="font-size:12.5px;color:var(--danger);font-weight:600">{{ $ce->first('name') }}</span>@endif
                        </td>
                        <td class="r tnum">{{ $c->products_count }}</td>
                        <td>
                            <div class="row-actions">
                                <form method="POST" action="{{ route('categories.destroy', $c) }}"
                                      data-confirm="Hapus kategori &quot;{{ $c->name }}&quot;? {{ $c->products_count }} produk akan menjadi tanpa kategori." data-confirm-title="Hapus kategori" data-confirm-ok="Ya, hapus" data-confirm-danger>
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger-soft btn-sm btn-icon" type="submit" aria-label="Hapus {{ $c->name }}"><x-icon name="trash" :size="16" /></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3"><div class="empty"><x-icon name="tag" :size="38" /><b>Belum ada kategori</b></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
