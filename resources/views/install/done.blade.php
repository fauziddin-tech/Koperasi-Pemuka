@include('install._head')
<body class="auth">
<div class="card">
    <div class="brand"><span class="logo logo-mono">K</span><span>Instalasi Berhasil<small>Database siap dan akun admin sudah dibuat.</small></span></div>
    <div class="alert success">Silakan login dengan username <strong>{{ $username }}</strong> dan password yang tadi Anda isi.</div>
    <p class="muted">Langkah berikutnya: buka menu <strong>Pengaturan</strong> untuk mengatur simpanan pokok, simpanan wajib, bunga, dan pembagian SHU. Lalu tambahkan anggota.</p>
    <a class="btn primary" href="{{ url('/login') }}">Ke Halaman Login</a>
</div>
</body>
</html>
