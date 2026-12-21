@extends('layouts.app')

@section('title', 'Pengguna')

@php
    $ue = $errors->getBag('user');
    $me = auth()->id();
    $usersState = ['storeUrl' => route('users.store'), 'open' => $ue->any(), 'editId' => old('_edit_id')];
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Pengguna</h1>
        <p>Kelola akun admin dan kasir. Kasir tidak bisa melihat laba atau mengubah data produk.</p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-primary" data-user-new><x-icon name="plus" :size="18" /> Tambah akun</button>
    </div>
</div>

<section class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Pengguna</th><th>Peran</th><th>Status</th><th>Login terakhir</th><th class="r">Aksi</th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:12px">
                            <span class="avatar">{{ $u->initials }}</span>
                            <div><div class="cell-main">{{ $u->name }} @if ($u->id === $me)<span class="badge badge-info badge-plain" style="margin-left:4px">Anda</span>@endif</div><div class="cell-sub">{{ '@'.$u->username }}</div></div>
                        </div>
                    </td>
                    <td><span class="badge badge-plain {{ $u->isAdmin() ? 'badge-info' : 'badge-muted' }}">{{ $u->role_label }}</span></td>
                    <td><span class="badge {{ $u->is_active ? 'badge-ok' : 'badge-muted' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="cell-sub">{{ $u->last_login_at?->diffForHumans() ?? 'Belum pernah' }}</td>
                    <td>
                        <div class="row-actions">
                            <button type="button" class="btn btn-ghost btn-sm" data-user-edit data-id="{{ $u->id }}"
                                    data-user="{{ json_encode(['name' => $u->name, 'username' => $u->username, 'role' => $u->role, 'is_active' => $u->is_active, 'self' => $u->id === $me, 'url' => route('users.update', $u)]) }}">
                                <x-icon name="edit" :size="15" /> Edit
                            </button>
                            @if ($u->id !== $me)
                                <form method="POST" action="{{ route('users.destroy', $u) }}" data-confirm="Hapus akun &quot;{{ $u->username }}&quot;? Riwayat transaksinya tetap tersimpan." data-confirm-title="Hapus akun" data-confirm-ok="Ya, hapus" data-confirm-danger>
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger-soft btn-sm btn-icon" type="submit" aria-label="Hapus {{ $u->username }}"><x-icon name="trash" :size="16" /></button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>

<dialog id="userDlg">
    <form method="POST" id="userForm" action="{{ route('users.store') }}" autocomplete="off" style="display:flex;flex-direction:column;min-height:0">
        @csrf
        <input type="hidden" name="_method" id="userMethod" value="PUT" disabled>
        <input type="hidden" name="_edit_id" id="userEditId" value="{{ old('_edit_id') }}">
        <div class="dlg-head"><h3 id="userTitle">Tambah akun</h3><button type="button" class="icon-btn" data-close aria-label="Tutup"><x-icon name="x" :size="18" /></button></div>
        <div class="dlg-body">
            @if ($ue->any())
                <div class="alert alert-danger" style="margin-bottom:14px"><x-icon name="alert" :size="18" /><span>{{ $ue->first() }}</span></div>
            @endif
            <div class="form-grid">
                <div class="field full">
                    <label for="u-name">Nama lengkap</label>
                    <input id="u-name" name="name" class="input" maxlength="80" required value="{{ old('name') }}">
                </div>
                <div class="field">
                    <label for="u-username">Username</label>
                    <input id="u-username" name="username" class="input" maxlength="32" required value="{{ old('username') }}" autocapitalize="none" placeholder="huruf kecil, angka, _ . -">
                </div>
                <div class="field">
                    <label for="u-role">Peran</label>
                    <select id="u-role" name="role" class="select">
                        <option value="kasir" @selected(old('role', 'kasir') === 'kasir')>Kasir</option>
                        <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                    </select>
                </div>
                <div class="field full">
                    <label for="u-pass" id="u-pass-label">Password</label>
                    <div class="pw-wrap">
                        <input id="u-pass" name="password" type="password" class="input" minlength="8" maxlength="128" autocomplete="new-password" placeholder="Minimal 8 karakter">
                        <button type="button" class="pw-toggle" data-pw-toggle aria-label="Tampilkan password"><x-icon name="eye" :size="18" /></button>
                    </div>
                    <span class="hint" id="u-pass-hint"></span>
                </div>
                <div class="field full" id="u-active-wrap" hidden>
                    <input type="hidden" name="is_active" value="0">
                    <label class="check"><input type="checkbox" name="is_active" value="1" id="u-active" checked> Akun aktif (bisa login)</label>
                </div>
            </div>
        </div>
        <div class="dlg-foot">
            <button type="button" class="btn btn-ghost" data-close>Batal</button>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </form>
</dialog>

<script type="application/json" id="page-state">@json($usersState)</script>
@endsection

@push('scripts')
<script>
(function () {
    const st = JSON.parse(document.getElementById('page-state').textContent);
    const dlg = document.getElementById('userDlg');
    const form = document.getElementById('userForm');
    const $ = (id) => document.getElementById(id);

    function mode(editId, url) {
        const edit = !!editId;
        $('userTitle').textContent = edit ? 'Edit akun' : 'Tambah akun';
        form.action = edit ? url : st.storeUrl;
        $('userMethod').disabled = !edit;
        $('userEditId').value = editId || '';
        $('u-username').readOnly = edit;
        $('u-pass').required = !edit;
        $('u-pass-label').textContent = edit ? 'Password baru' : 'Password';
        $('u-pass-hint').textContent = edit ? 'Kosongkan jika tidak ingin mengganti password.' : '';
        $('u-active-wrap').hidden = !edit;
    }

    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-user-new]')) {
            form.reset();
            ['u-name', 'u-username', 'u-pass'].forEach((i) => { $(i).value = ''; });
            $('u-role').value = 'kasir';
            dlg.querySelector('.alert-danger')?.remove();
            mode(null);
            $('u-role').disabled = false;
            $('u-active').disabled = false;
            KK.open(dlg);
            $('u-name').focus();
        }
        const b = e.target.closest('[data-user-edit]');
        if (b) {
            const d = JSON.parse(b.dataset.user);
            dlg.querySelector('.alert-danger')?.remove();
            $('u-name').value = d.name;
            $('u-username').value = d.username;
            $('u-role').value = d.role;
            $('u-pass').value = '';
            $('u-active').checked = d.is_active;
            mode(b.dataset.id, d.url);
            $('u-role').disabled = d.self;      // tidak bisa menurunkan peran sendiri
            $('u-active').disabled = d.self;
            KK.open(dlg);
            $('u-name').focus();
        }
    });

    // Select yang disabled tidak terkirim: aktifkan lagi saat submit & kirim nilai yang sama
    form.addEventListener('submit', () => { $('u-role').disabled = false; $('u-active').disabled = false; });

    if (st.open) {
        const b = st.editId ? document.querySelector('[data-user-edit][data-id="' + st.editId + '"]') : null;
        mode(st.editId, b ? JSON.parse(b.dataset.user).url : null);
        KK.open(dlg);
    }
})();
</script>
@endpush
