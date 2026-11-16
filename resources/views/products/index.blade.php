@extends('layouts.app')

@section('title', 'Produk & Stok')

@php
    $isAdmin = auth()->user()->isAdmin();
    $hasFilter = $filters['q'] !== '' || $filters['category'] || $filters['status'];
    $pe = $errors->getBag('product');
    $se = $errors->getBag('stock');
    $pageState = [
        'storeUrl' => route('products.store'),
        'openProduct' => $pe->any(),
        'openStock' => $se->any(),
        'editId' => old('_edit_id'),
        'stockId' => old('_stock_id'),
    ];
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Produk &amp; Stok</h1>
        <p>{{ $isAdmin ? 'Kelola daftar produk, harga, dan stok barang.' : 'Daftar produk dan sisa stok saat ini.' }}</p>
    </div>
    @if ($isAdmin)
        <div class="page-actions">
            <button type="button" class="btn btn-primary" data-product-new><x-icon name="plus" :size="18" /> Tambah produk</button>
        </div>
    @endif
</div>

{{-- Ringkasan --}}
<div class="grid grid-4" style="margin-bottom:16px">
    <article class="card kpi">
        <div class="kpi-top"><span>Total Produk</span><span class="kpi-ico"><x-icon name="box" :size="20" /></span></div>
        <div class="kpi-value">{{ number_format($summary->total, 0, ',', '.') }}</div>
    </article>
    <a href="{{ route('products.index', ['status' => 'low']) }}" class="card kpi" style="color:inherit;text-decoration:none">
        <div class="kpi-top"><span>Stok Menipis</span><span class="kpi-ico amber"><x-icon name="alert" :size="20" /></span></div>
        <div class="kpi-value">{{ $summary->low_count }}</div>
    </a>
    <a href="{{ route('products.index', ['status' => 'out']) }}" class="card kpi" style="color:inherit;text-decoration:none">
        <div class="kpi-top"><span>Stok Habis</span><span class="kpi-ico" style="background:var(--danger-soft);color:var(--danger)"><x-icon name="ban" :size="20" /></span></div>
        <div class="kpi-value">{{ $summary->out_count }}</div>
    </a>
    @if ($isAdmin)
        <article class="card kpi">
            <div class="kpi-top"><span>Nilai Stok (modal)</span><span class="kpi-ico green"><x-icon name="wallet" :size="20" /></span></div>
            <div class="kpi-value">{{ rupiah($summary->stock_value) }}</div>
        </article>
    @endif
</div>

<section class="card">
    <form method="GET" action="{{ route('products.index') }}" class="toolbar card-pad" style="padding-bottom:14px" data-no-lock>
        <div class="grow input-group">
            <x-icon name="search" :size="18" />
            <input type="search" name="q" class="input" value="{{ $filters['q'] }}" placeholder="Cari nama atau SKU…" aria-label="Cari produk">
        </div>
        <select name="category" class="select" aria-label="Kategori" onchange="this.form.submit()">
            <option value="">Semua kategori</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected((string) $filters['category'] === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <select name="status" class="select" aria-label="Status stok" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <option value="ok" @selected($filters['status'] === 'ok')>Aman</option>
            <option value="low" @selected($filters['status'] === 'low')>Menipis</option>
            <option value="out" @selected($filters['status'] === 'out')>Habis</option>
        </select>
        <button class="btn btn-soft" type="submit">Cari</button>
        @if ($hasFilter)<a href="{{ route('products.index') }}" class="btn btn-ghost">Reset</a>@endif
    </form>

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Produk</th>
                <th>Kategori</th>
                @if ($isAdmin)<th class="r">Modal</th>@endif
                <th class="r">Harga jual</th>
                <th class="r">Stok</th>
                <th>Status</th>
                @if ($isAdmin)<th class="r">Aksi</th>@endif
            </tr>
            </thead>
            <tbody>
            @forelse ($products as $p)
                @php
                    $payload = [
                        'name' => $p->name, 'sku' => $p->sku, 'category_id' => $p->category_id,
                        'cost_price' => $p->cost_price, 'price' => $p->price, 'min_stock' => $p->min_stock,
                        'unit' => $p->unit, 'is_active' => $p->is_active,
                        'update_url' => route('products.update', $p),
                    ];
                    $label = ['ok' => ['Aman', 'badge-ok'], 'low' => ['Menipis', 'badge-low'], 'out' => ['Habis', 'badge-out']][$p->stock_status];
                @endphp
                <tr>
                    <td>
                        <div class="cell-main">{{ $p->name }} @unless ($p->is_active)<span class="badge badge-muted badge-plain" style="margin-left:6px">Nonaktif</span>@endunless</div>
                        <div class="cell-sub">{{ $p->sku }}</div>
                    </td>
                    <td>{{ $p->category?->name ?? '—' }}</td>
                    @if ($isAdmin)<td class="r tnum">{{ rupiah($p->cost_price) }}</td>@endif
                    <td class="r tnum">
                        <span class="cell-main">{{ rupiah($p->price) }}</span>
                        @if ($isAdmin)<div class="cell-sub" style="color:{{ $p->margin < 0 ? 'var(--danger)' : 'var(--success)' }}">{{ $p->margin >= 0 ? '+' : '−' }}{{ rupiah(abs($p->margin)) }}</div>@endif
                    </td>
                    <td class="r tnum"><span class="cell-main">{{ $p->stock }}</span> <span class="cell-sub">{{ $p->unit }}</span></td>
                    <td><span class="badge {{ $label[1] }}">{{ $label[0] }}</span></td>
                    @if ($isAdmin)
                        <td>
                            <div class="row-actions">
                                <button type="button" class="btn btn-soft btn-sm" data-stock
                                        data-name="{{ $p->name }}" data-current="{{ $p->stock }}" data-unit="{{ $p->unit }}"
                                        data-url="{{ route('products.adjust', $p) }}" data-id="{{ $p->id }}">
                                    <x-icon name="sliders" :size="15" /> Stok
                                </button>
                                <button type="button" class="btn btn-ghost btn-sm btn-icon" data-product-edit data-product="{{ json_encode($payload) }}" data-id="{{ $p->id }}" aria-label="Edit {{ $p->name }}" title="Edit"><x-icon name="edit" :size="16" /></button>
                                <form method="POST" action="{{ route('products.destroy', $p) }}"
                                      data-confirm="Hapus &quot;{{ $p->name }}&quot;? Riwayat transaksi lama tetap tersimpan." data-confirm-title="Hapus produk" data-confirm-ok="Ya, hapus" data-confirm-danger>
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger-soft btn-sm btn-icon" aria-label="Hapus {{ $p->name }}" title="Hapus"><x-icon name="trash" :size="16" /></button>
                                </form>
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $isAdmin ? 7 : 5 }}">
                    <div class="empty"><x-icon name="box" :size="38" />
                        <b>{{ $hasFilter ? 'Tidak ada produk yang cocok' : 'Belum ada produk' }}</b>
                        {{ $hasFilter ? 'Ubah kata kunci atau filter.' : ($isAdmin ? 'Klik “Tambah produk” untuk memulai.' : 'Minta admin menambahkan produk.') }}
                    </div>
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $products->links() }}
</section>

@if ($isAdmin)
    {{-- ============ DIALOG PRODUK ============ --}}
    <dialog id="productDlg" aria-labelledby="productTitle">
        <form method="POST" id="productForm" action="{{ route('products.store') }}" autocomplete="off" style="display:flex;flex-direction:column;min-height:0">
            @csrf
            <input type="hidden" name="_method" id="productMethod" value="POST" disabled>
            <input type="hidden" name="_edit_id" id="productEditId" value="{{ old('_edit_id') }}">

            <div class="dlg-head">
                <h3 id="productTitle">Tambah produk</h3>
                <button type="button" class="icon-btn" data-close aria-label="Tutup"><x-icon name="x" :size="18" /></button>
            </div>

            <div class="dlg-body">
                @if ($pe->any())
                    <div class="alert alert-danger" style="margin-bottom:14px"><x-icon name="alert" :size="18" /><span>{{ $pe->first() }}</span></div>
                @endif

                <div class="form-grid">
                    <div class="field full">
                        <label for="f-name">Nama produk</label>
                        <input id="f-name" name="name" class="input @if($pe->has('name')) invalid @endif" value="{{ old('name') }}" maxlength="80" required placeholder="mis. Es Teh Manis">
                    </div>
                    <div class="field">
                        <label for="f-sku">SKU / Kode</label>
                        <input id="f-sku" name="sku" class="input @if($pe->has('sku')) invalid @endif" value="{{ old('sku') }}" maxlength="40" placeholder="Otomatis jika kosong">
                    </div>
                    <div class="field">
                        <label for="f-cat">Kategori</label>
                        <select id="f-cat" name="category_id" class="select">
                            <option value="">Tanpa kategori</option>
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}" @selected((string) old('category_id') === (string) $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="f-cost">Harga modal (HPP)</label>
                        <div class="prefix"><span>Rp</span><input id="f-cost" name="cost_price" type="number" min="0" step="100" class="input" value="{{ old('cost_price', 0) }}" required></div>
                    </div>
                    <div class="field">
                        <label for="f-price">Harga jual</label>
                        <div class="prefix"><span>Rp</span><input id="f-price" name="price" type="number" min="0" step="100" class="input" value="{{ old('price', 0) }}" required></div>
                    </div>
                    <div class="field full"><div class="alert alert-info" id="marginHint" style="padding:9px 12px"><x-icon name="trend" :size="18" /><span>Margin: Rp 0</span></div></div>
                    <div class="field" id="stockField">
                        <label for="f-stock">Stok awal</label>
                        <input id="f-stock" name="stock" type="number" min="0" class="input" value="{{ old('stock', 0) }}">
                    </div>
                    <div class="field">
                        <label for="f-min">Batas stok menipis</label>
                        <input id="f-min" name="min_stock" type="number" min="0" class="input" value="{{ old('min_stock', config('kasirku.default_min_stock')) }}" required>
                    </div>
                    <div class="field">
                        <label for="f-unit">Satuan</label>
                        <input id="f-unit" name="unit" class="input" value="{{ old('unit', 'pcs') }}" maxlength="16" required>
                    </div>
                    <div class="field" style="justify-content:flex-end">
                        <input type="hidden" name="is_active" value="0">
                        <label class="check" style="padding-bottom:10px"><input type="checkbox" name="is_active" value="1" id="f-active" @checked(old('is_active', '1') == '1')> Tampilkan di kasir</label>
                    </div>
                </div>
            </div>

            <div class="dlg-foot">
                <button type="button" class="btn btn-ghost" data-close>Batal</button>
                <button type="submit" class="btn btn-primary"><x-icon name="check" :size="18" /> Simpan</button>
            </div>
        </form>
    </dialog>

    {{-- ============ DIALOG STOK ============ --}}
    <dialog id="stockDlg" class="sm" aria-labelledby="stockTitle">
        <form method="POST" id="stockForm" action="#" autocomplete="off" style="display:flex;flex-direction:column;min-height:0">
            @csrf
            <input type="hidden" name="_stock_id" id="stockId" value="{{ old('_stock_id') }}">
            <div class="dlg-head">
                <div>
                    <h3 id="stockTitle">Atur stok</h3>
                    <div class="cell-sub" id="stockSub"></div>
                </div>
                <button type="button" class="icon-btn" data-close aria-label="Tutup"><x-icon name="x" :size="18" /></button>
            </div>
            <div class="dlg-body stack" style="gap:14px">
                @if ($se->any())
                    <div class="alert alert-danger"><x-icon name="alert" :size="18" /><span>{{ $se->first() }}</span></div>
                @endif

                <div class="segmented" role="radiogroup" aria-label="Jenis perubahan">
                    <label><input type="radio" name="type" value="in" {{ old('type', 'in') === 'in' ? 'checked' : '' }}><span><x-icon name="download" :size="16" /> Masuk</span></label>
                    <label><input type="radio" name="type" value="out" {{ old('type') === 'out' ? 'checked' : '' }}><span><x-icon name="upload" :size="16" /> Keluar</span></label>
                    <label><input type="radio" name="type" value="adjust" {{ old('type') === 'adjust' ? 'checked' : '' }}><span><x-icon name="sliders" :size="16" /> Opname</span></label>
                </div>

                <div class="field">
                    <label for="s-qty" id="stockQtyLabel">Jumlah masuk</label>
                    <input id="s-qty" name="qty" type="number" min="0" class="input" value="{{ old('qty', 1) }}" required>
                    <span class="hint" id="stockPreview"></span>
                </div>
                <div class="field">
                    <label for="s-note">Catatan <span class="muted">(opsional)</span></label>
                    <input id="s-note" name="note" class="input" maxlength="200" value="{{ old('note') }}" placeholder="mis. Belanja pasar, barang rusak, hasil stok opname">
                </div>
            </div>
            <div class="dlg-foot">
                <button type="button" class="btn btn-ghost" data-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </dialog>

    <script type="application/json" id="page-state">@json($pageState)</script>
@endif
@endsection

@push('scripts')
    @if ($isAdmin)<script src="{{ asset('js/products.js') }}"></script>@endif
@endpush
