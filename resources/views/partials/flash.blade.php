@if (session('success'))<div class="alert success">{{ session('success') }}</div>@endif
@if (session('error'))<div class="alert error">{{ session('error') }}</div>@endif
@if ($errors->any())
    <div class="alert error"><strong>Periksa kembali isian:</strong>
        <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
@if (session('akun_baru'))
    <div class="alert warn">
        <strong>Akun login portal anggota</strong><br>
        Login: <span class="secret">{{ session('akun_baru.username') }}</span>
        &nbsp; PIN: <span class="secret">{{ session('akun_baru.password') }}</span><br>
        <small>Catat / kirim sekarang. PIN ini tidak akan ditampilkan lagi. Anggota bisa menggantinya setelah login (menu Ganti PIN).</small>
        @if (! empty(session('akun_baru.wa')))<div style="margin-top:6px"><a class="btn sm wa" href="{{ session('akun_baru.wa') }}" target="_blank" rel="noopener">Kirim info login via WA</a></div>@endif
    </div>
@endif
