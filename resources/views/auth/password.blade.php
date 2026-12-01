@extends('layouts.app')
@section('title', 'Ganti Password')
@section('content')
<div class="page-head"><h1>Ganti Password</h1></div>
<div class="card" style="max-width:460px">
    <form method="post" action="{{ route('password.update') }}" class="stack">
        @csrf @method('put')
        <div class="field"><label>Password lama</label><input type="password" name="current_password" required autocomplete="current-password"></div>
        <div class="field"><label>Password baru</label><input type="password" name="password" required minlength="8" autocomplete="new-password"><div class="hint">Minimal 8 karakter.</div></div>
        <div class="field"><label>Ulangi password baru</label><input type="password" name="password_confirmation" required autocomplete="new-password"></div>
        <button class="btn primary">Simpan</button>
    </form>
</div>
@endsection
