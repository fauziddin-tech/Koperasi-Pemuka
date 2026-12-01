@extends('layouts.app')
@section('title', 'Akun Pengurus')
@section('content')
<div class="page-head"><div><h1>Akun Pengurus</h1><small>Admin: akses penuh termasuk pengaturan &amp; koreksi. Bendahara: mencatat transaksi.</small></div></div>
<div class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>Nama</th><th>Username</th><th>Peran / Status / Reset Password</th></tr></thead>
        <tbody>@foreach ($users as $user)
            <tr><td>{{ $user->name }}</td><td>{{ $user->username }}</td>
                <td><form method="post" action="{{ route('admin.users.update', $user) }}" class="actions">
                    @csrf @method('put')
                    <select name="role" style="width:auto">@foreach (['admin' => 'Admin', 'bendahara' => 'Bendahara'] as $k => $v)<option value="{{ $k }}" @selected($user->role === $k)>{{ $v }}</option>@endforeach</select>
                    <select name="is_active" style="width:auto"><option value="1" @selected($user->is_active)>Aktif</option><option value="0" @selected(! $user->is_active)>Nonaktif</option></select>
                    <input type="password" name="password" placeholder="password baru (opsional)" style="width:200px" autocomplete="new-password">
                    <button class="btn sm">Simpan</button>
                </form></td></tr>
        @endforeach</tbody>
    </table></div>
</div>
<div class="card" style="max-width:640px">
    <h2>Tambah Pengurus</h2>
    <form method="post" action="{{ route('admin.users.store') }}" class="stack">
        @csrf
        <div class="grid g2">
            <div class="field"><label>Nama</label><input type="text" name="name" value="{{ old('name') }}" required></div>
            <div class="field"><label>Username</label><input type="text" name="username" value="{{ old('username') }}" required autocapitalize="none"></div>
            <div class="field"><label>Peran</label><select name="role"><option value="bendahara">Bendahara</option><option value="admin">Admin</option></select></div>
            <div class="field"><label>Password</label><input type="password" name="password" required minlength="8" autocomplete="new-password"></div>
        </div>
        <div><button class="btn primary">Tambah</button></div>
    </form>
</div>
@endsection
