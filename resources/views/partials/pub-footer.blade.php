<footer>
    <div class="wrap">
        <div><strong style="color:#eef5f0">{{ setting('nama_koperasi') }}</strong>@if (setting('alamat_koperasi'))<br>{{ setting('alamat_koperasi') }}@endif</div>
        <div><a href="{{ route('daftar.status') }}">Cek status pendaftaran</a> · <a href="{{ route('login') }}">Masuk</a> · &copy; {{ date('Y') }}</div>
    </div>
</footer>
