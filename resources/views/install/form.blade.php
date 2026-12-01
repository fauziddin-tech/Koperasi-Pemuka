@include('install._head')
<body class="auth">
<div class="card">
    <div class="brand"><span class="logo logo-mono">K</span><span>Instalasi Aplikasi Koperasi<small>Isi sekali saja. Setelah berhasil, halaman ini otomatis terkunci.</small></span></div>
    @if ($errors->any())
        <div class="alert error"><strong>Periksa kembali:</strong><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    <form method="post" action="{{ url('/install') }}" class="stack" autocomplete="off">
        <div class="step">1. Koperasi</div>
        <div class="grid g2">
            <div class="field"><label>Nama koperasi</label><input type="text" name="nama_koperasi" value="{{ $old['nama_koperasi'] ?? 'Koperasi Simpan Pinjam Warga Pemuka' }}" required></div>
            <div class="field"><label>Alamat website</label><input type="text" name="app_url" value="{{ $old['app_url'] ?? $defaultUrl }}" required></div>
        </div>

        <div class="step">2. Database MySQL</div>
        <div class="hint" style="margin-top:-8px">Buat dulu di cPanel » <strong>MySQL® Databases</strong>: database, user, lalu tambahkan user ke database dengan <em>ALL PRIVILEGES</em>.</div>
        <div class="grid g2">
            <div class="field"><label>Nama database</label><input type="text" name="db_database" value="{{ $old['db_database'] ?? '' }}" placeholder="namaakun_koperasi" required></div>
            <div class="field"><label>User database</label><input type="text" name="db_username" value="{{ $old['db_username'] ?? '' }}" placeholder="namaakun_koperasi" required></div>
            <div class="field"><label>Password database</label><input type="password" name="db_password" autocomplete="new-password"></div>
            <div class="grid g2">
                <div class="field"><label>Host</label><input type="text" name="db_host" value="{{ $old['db_host'] ?? 'localhost' }}" required></div>
                <div class="field"><label>Port</label><input type="number" name="db_port" value="{{ $old['db_port'] ?? 3306 }}" required></div>
            </div>
        </div>

        <div class="step">3. Akun Admin / Ketua</div>
        <div class="grid g2">
            <div class="field"><label>Nama lengkap</label><input type="text" name="admin_name" value="{{ $old['admin_name'] ?? '' }}" required></div>
            <div class="field"><label>Username login</label><input type="text" name="admin_username" value="{{ $old['admin_username'] ?? 'admin' }}" required autocapitalize="none"></div>
            <div class="field"><label>Password</label><input type="password" name="admin_password" minlength="8" required autocomplete="new-password"><div class="hint">Minimal 8 karakter.</div></div>
            <div class="field"><label>Ulangi password</label><input type="password" name="admin_password_confirmation" minlength="8" required autocomplete="new-password"></div>
        </div>

        <div class="step">4. Deploy otomatis (opsional)</div>
        <div class="field"><label>Token deploy</label><input type="text" name="deploy_token" value="{{ $old['deploy_token'] ?? '' }}" minlength="32" autocapitalize="none" spellcheck="false">
            <div class="hint">Tempel nilai yang <strong>sama persis</strong> dengan secret <code>DEPLOY_TOKEN</code> di GitHub, agar update dari GitHub otomatis menjalankan migrasi database. Boleh dikosongkan.</div></div>

        <button class="btn primary" type="submit">Instal Sekarang</button>
    </form>
</div>
</body>
</html>
