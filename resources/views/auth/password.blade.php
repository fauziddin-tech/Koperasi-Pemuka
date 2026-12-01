@extends('layouts.app')
@section('title', $pin ? 'Ganti PIN' : 'Ganti Password')
@section('content')
<div class="page-head"><h1>{{ $pin ? 'Ganti PIN' : 'Ganti Password' }}</h1></div>
<div class="card" style="max-width:460px">
    <form method="post" action="{{ route('password.update') }}" class="stack">
        @csrf @method('put')
        @if ($pin)
            <div class="field"><label>PIN lama</label><input type="password" name="current_password" required inputmode="numeric" autocomplete="current-password"></div>
            <div class="field"><label>PIN baru (6 angka)</label><input type="password" name="password" required inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="new-password">
                <div class="hint">Hindari PIN mudah ditebak seperti 123456, 111111, atau tanggal lahir.</div></div>
            <div class="field"><label>Ulangi PIN baru</label><input type="password" name="password_confirmation" required inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="new-password"></div>
        @else
            <div class="field"><label>Password lama</label><input type="password" name="current_password" required autocomplete="current-password"></div>
            <div class="field"><label>Password baru</label><input type="password" name="password" required minlength="8" autocomplete="new-password"><div class="hint">Minimal 8 karakter.</div></div>
            <div class="field"><label>Ulangi password baru</label><input type="password" name="password_confirmation" required autocomplete="new-password"></div>
        @endif
        <button class="btn primary">Simpan</button>
    </form>
</div>
@endsection
