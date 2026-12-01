@extends('daftar.layout')
@section('title', 'Daftar Anggota')
@section('meta')<meta name="description" content="Ajukan pendaftaran anggota {{ setting('nama_koperasi') }} secara online.">@endsection
@section('eyebrow', 'Pendaftaran anggota')
@section('heading', 'Daftar jadi anggota secara online')
@section('lead', 'Isi formulir singkat ini. Pengurus akan memeriksa data Anda dan menghubungi lewat WhatsApp untuk setoran simpanan pokok.')

@section('content')
@php($f = fn ($n) => $errors->has($n) ? 'ff has-err' : 'ff')
<div class="pub-grid">
    <div>
        @if (! $buka)
            <div class="panel">
                <div class="notice warn" style="margin:0">Pendaftaran online sedang ditutup. Silakan hubungi pengurus secara langsung{{ "" }}@if (setting('no_wa_koperasi')) atau <a href="{{ wa_link(setting('no_wa_koperasi'), 'Assalamualaikum, saya ingin mendaftar menjadi anggota koperasi.') }}" target="_blank" rel="noopener">via WhatsApp</a>@endif.</div>
            </div>
        @else
        <form method="post" action="{{ route('daftar.store') }}" class="panel" novalidate>
            @csrf
            @if ($errors->any())<div class="notice bad">Periksa kembali isian yang ditandai merah.</div>@endif
            <h2>Data diri</h2>
            <div class="fgrid">
                <div class="{{ $f('nama') }} full">
                    <label for="nama">Nama lengkap</label>
                    <input id="nama" name="nama" value="{{ old('nama') }}" maxlength="100" autocomplete="name" required>
                    @error('nama')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div class="{{ $f('no_hp') }}">
                    <label for="no_hp">No. HP / WhatsApp</label>
                    <input id="no_hp" name="no_hp" value="{{ old('no_hp') }}" inputmode="tel" autocomplete="tel" placeholder="08xxxxxxxxxx" required>
                    @error('no_hp')<div class="err">{{ $message }}</div>@else<div class="hint">Dipakai untuk login portal anggota.</div>@enderror
                </div>
                <div class="{{ $f('nik') }}">
                    <label for="nik">NIK <i>(opsional)</i></label>
                    <input id="nik" name="nik" value="{{ old('nik') }}" inputmode="numeric" maxlength="16" placeholder="16 angka sesuai KTP">
                    @error('nik')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div class="{{ $f('blok') }}">
                    <label for="blok">Blok</label>
                    <input id="blok" name="blok" value="{{ old('blok') }}" maxlength="20" placeholder="mis. A" required>
                    @error('blok')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div class="{{ $f('no_rumah') }}">
                    <label for="no_rumah">No. rumah</label>
                    <input id="no_rumah" name="no_rumah" value="{{ old('no_rumah') }}" maxlength="20" placeholder="mis. 12" required>
                    @error('no_rumah')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div class="{{ $f('alamat') }} full">
                    <label for="alamat">Alamat lengkap <i>(opsional)</i></label>
                    <input id="alamat" name="alamat" value="{{ old('alamat') }}" maxlength="500" autocomplete="street-address">
                    @error('alamat')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div class="{{ $f('catatan') }} full">
                    <label for="catatan">Pesan untuk pengurus <i>(opsional)</i></label>
                    <textarea id="catatan" name="catatan" rows="3" maxlength="500" placeholder="mis. waktu yang nyaman untuk dihubungi">{{ old('catatan') }}</textarea>
                </div>
                <div class="hp-field" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
                <div class="full">
                    <label class="agree"><input type="checkbox" name="setuju" value="1" @checked(old('setuju'))>
                        <span>Saya warga perumahan ini, data di atas benar, dan saya bersedia membayar simpanan pokok {{ rp((int) setting('simpanan_pokok')) }} serta simpanan wajib {{ rp((int) setting('simpanan_wajib')) }} per bulan sesuai ketentuan koperasi.</span></label>
                    @error('setuju')<div class="ff"><div class="err">{{ $message }}</div></div>@enderror
                </div>
                <div class="full"><button class="btn btn-green" type="submit" style="width:100%">Kirim Pendaftaran</button></div>
            </div>
        </form>
        @endif
    </div>
    <aside>
        <div class="panel">
            <h2>Alur pendaftaran</h2>
            <ol class="side-list">
                <li><b>1</b><span>Kirim formulir ini dan simpan <strong>kode pendaftaran</strong> Anda.</span></li>
                <li><b>2</b><span>Pengurus memeriksa data, biasanya 1–3 hari.</span></li>
                <li><b>3</b><span>Setor simpanan pokok {{ rp((int) setting('simpanan_pokok')) }} (tunai atau transfer).</span></li>
                <li><b>4</b><span>Terima No. HP + PIN untuk masuk ke portal anggota.</span></li>
            </ol>
        </div>
        <div class="panel">
            <h2>Sudah pernah mendaftar?</h2>
            <p class="muted" style="font-size:15px;margin-bottom:14px">Lihat apakah pengajuan Anda sudah diproses.</p>
            <a class="btn btn-line btn-sm" href="{{ route('daftar.status') }}">Cek status pendaftaran</a>
        </div>
    </aside>
</div>
@endsection
