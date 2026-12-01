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
        Username: <span class="secret">{{ session('akun_baru.username') }}</span>
        &nbsp; Password: <span class="secret">{{ session('akun_baru.password') }}</span><br>
        <small>Catat / kirim sekarang. Password ini tidak akan ditampilkan lagi. Anggota bisa menggantinya setelah login.</small>
    </div>
@endif
