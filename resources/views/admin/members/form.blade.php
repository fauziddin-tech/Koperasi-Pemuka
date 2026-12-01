@extends('layouts.app')
@section('title', $member->exists ? 'Ubah Anggota' : 'Tambah Anggota')
@section('content')
<div class="page-head"><h1>{{ $member->exists ? 'Ubah Data Anggota' : 'Tambah Anggota Baru' }}</h1></div>
<div class="card" style="max-width:760px">
    <form method="post" action="{{ $member->exists ? route('admin.members.update', $member) : route('admin.members.store') }}" class="stack">
        @csrf @if ($member->exists) @method('put') @endif
        <div class="grid g2">
            <div class="field"><label>No. Anggota</label><input type="text" name="no_anggota" value="{{ old('no_anggota', $member->no_anggota) }}" required maxlength="20"></div>
            <div class="field"><label>Tanggal Masuk</label><input type="date" name="tanggal_masuk" value="{{ old('tanggal_masuk', optional($member->tanggal_masuk)->toDateString()) }}" required></div>
        </div>
        <div class="field"><label>Nama Lengkap</label><input type="text" name="nama" value="{{ old('nama', $member->nama) }}" required maxlength="255"></div>
        <div class="grid g3">
            <div class="field"><label>Blok</label><input type="text" name="blok" value="{{ old('blok', $member->blok) }}" maxlength="20" placeholder="mis. A3"></div>
            <div class="field"><label>No. Rumah</label><input type="text" name="no_rumah" value="{{ old('no_rumah', $member->no_rumah) }}" maxlength="20"></div>
            <div class="field"><label>No. HP / WhatsApp</label><input type="text" name="no_hp" value="{{ old('no_hp', $member->no_hp) }}" maxlength="20" placeholder="08xxxxxxxxxx" inputmode="tel"></div>
        </div>
        <div class="field"><label>NIK <small>(opsional)</small></label><input type="text" name="nik" value="{{ old('nik', $member->nik) }}" maxlength="20" inputmode="numeric"></div>
        <div class="field"><label>Alamat / Catatan <small>(opsional)</small></label><textarea name="alamat" rows="2">{{ old('alamat', $member->alamat) }}</textarea></div>
        @unless ($member->exists)
            <label class="check"><input type="checkbox" name="bayar_pokok" value="1" @checked(old('bayar_pokok', true))> Catat setoran simpanan pokok {{ rp($pokok) }} sekarang</label>
            <label class="check"><input type="checkbox" name="buat_akun" value="1" @checked(old('buat_akun', true))> Buatkan akun login portal anggota (login dengan No. HP + PIN 6 angka)</label>
        @endunless
        <div class="actions">
            <button class="btn primary">Simpan</button>
            <a class="btn" href="{{ $member->exists ? route('admin.members.show', $member) : route('admin.members.index') }}">Batal</a>
        </div>
    </form>
</div>
@endsection
