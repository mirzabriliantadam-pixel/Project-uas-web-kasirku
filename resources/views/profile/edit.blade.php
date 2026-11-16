@extends('layouts.app')

@section('title', 'Profil Saya')

@php
    $pe = $errors->getBag('profile');
    $pw = $errors->getBag('password');
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Profil saya</h1>
        <p>Atur nama dan keamanan akun Anda.</p>
    </div>
</div>

<div class="grid grid-2" style="align-items:start;max-width:960px">
    <section class="card card-pad">
        <div style="display:flex;align-items:center;gap:14px;margin-bottom:18px">
            <span class="avatar" style="width:56px;height:56px;font-size:19px">{{ $user->initials }}</span>
            <div>
                <div class="cell-main" style="font-size:17px">{{ $user->name }}</div>
                <div class="cell-sub">{{ '@'.$user->username }} · {{ $user->role_label }}</div>
            </div>
        </div>
        <form method="POST" action="{{ route('profile.update') }}" class="stack" style="gap:14px">
            @csrf @method('PUT')
            <div class="field">
                <label for="p-name">Nama lengkap</label>
                <input id="p-name" name="name" class="input @if($pe->has('name')) invalid @endif" value="{{ old('name', $user->name) }}" maxlength="80" required>
                @if ($pe->has('name'))<span class="err">{{ $pe->first('name') }}</span>@endif
            </div>
            <div class="field">
                <label>Login terakhir</label>
                <div class="muted">{{ $user->last_login_at?->translatedFormat('d F Y, H:i') ?? '—' }}</div>
            </div>
            <button class="btn btn-primary" type="submit" style="align-self:flex-start">Simpan profil</button>
        </form>
    </section>

    <section class="card card-pad" id="password">
        <h2 class="card-title" style="margin-bottom:14px">Ganti password</h2>
        <form method="POST" action="{{ route('profile.password') }}" class="stack" style="gap:14px" autocomplete="off">
            @csrf @method('PUT')
            <div class="field">
                <label for="pw-old">Password lama</label>
                <input id="pw-old" name="current_password" type="password" class="input @if($pw->has('current_password')) invalid @endif" autocomplete="current-password" required>
                @if ($pw->has('current_password'))<span class="err">{{ $pw->first('current_password') }}</span>@endif
            </div>
            <div class="field">
                <label for="pw-new">Password baru</label>
                <input id="pw-new" name="password" type="password" class="input @if($pw->has('password')) invalid @endif" minlength="8" autocomplete="new-password" required>
                @if ($pw->has('password'))<span class="err">{{ $pw->first('password') }}</span>@else<span class="hint">Minimal 8 karakter.</span>@endif
            </div>
            <div class="field">
                <label for="pw-conf">Ulangi password baru</label>
                <input id="pw-conf" name="password_confirmation" type="password" class="input" minlength="8" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary" type="submit" style="align-self:flex-start"><x-icon name="key" :size="18" /> Ganti password</button>
        </form>
    </section>
</div>
@endsection
