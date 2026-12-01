<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $nama }} · Simpan Pinjam Warga</title>
    <meta name="description" content="{{ $nama }}: menabung bersama, pinjaman dengan jasa ringan, dan keuntungan (SHU) kembali ke anggota. Semua tercatat transparan dan bisa dicek dari HP.">
    <meta property="og:title" content="{{ $nama }}">
    <meta property="og:description" content="Menabung bersama, saling menolong. Simpan pinjam warga yang transparan.">
    <meta property="og:type" content="website">
    <meta name="theme-color" content="#12382A">
    @include('partials.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/home.css') }}?v=5">
</head>
<body>

@include('partials.pub-nav')

<section class="hero">
    <div class="wrap">
        <div>
            <p class="eyebrow">Koperasi simpan pinjam warga</p>
            <h1>Menabung bersama, <span>saling menolong.</span></h1>
            <p class="lead">Simpanan warga dikelola bersama untuk membantu sesama warga dengan pinjaman berjasa ringan. Hasil usahanya kembali ke anggota, dan semuanya tercatat rapi.</p>
            <div class="cta">
                @if ($daftarOnline)
                <a class="btn btn-gold" href="{{ route('daftar.create') }}">Daftar Jadi Anggota</a>
                <a class="btn btn-ghost" href="{{ route('login') }}">Masuk ke Portal</a>
                @else
                <a class="btn btn-gold" href="{{ route('login') }}">Masuk ke Portal Anggota</a>
                <a class="btn btn-ghost" href="#simulasi">Hitung Simulasi Pinjaman</a>
                @endif
            </div>
            <div class="trust">
                @if ($anggota > 0)<div><b>{{ number_format($anggota, 0, ',', '.') }}</b>anggota aktif</div>@endif
                <div><b>{{ rtrim(rtrim(number_format($bunga, 2, ',', '.'), '0'), ',') }}%</b>jasa flat per bulan</div>
                <div><b>24 jam</b>cek saldo dari HP</div>
            </div>
        </div>
        <div class="mock" aria-hidden="true">
            <div class="float f1"><span class="dot"><x-icon name="check" /></span> Setoran wajib tercatat</div>
            <div class="phone">
                <div class="screen">
                    <span class="muted" style="font-size:12px">Portal anggota</span>
                    <span class="hi">Halo, Bapak/Ibu</span>
                    <div class="bal"><small>Total simpanan</small><b>Rp 600.000</b></div>
                    <div class="row">
                        <div class="chip">Pokok<b>100rb</b></div>
                        <div class="chip">Wajib<b>250rb</b></div>
                        <div class="chip">Sukarela<b>250rb</b></div>
                    </div>
                    <div class="due">Angsuran berikutnya<b>Rp 230.000</b>Jatuh tempo 1 Desember</div>
                    <div class="pay">Bayar via Transfer</div>
                </div>
            </div>
            <div class="float f2"><span class="dot"><x-icon name="message" /></span> Pengingat WhatsApp otomatis</div>
        </div>
    </div>
</section>

<section class="sec" id="cara-kerja">
    <div class="wrap">
        <div class="sec-head reveal">
            <p class="eyebrow">Cara kerja</p>
            <h2>Uang warga berputar untuk warga</h2>
            <p class="muted">Bukan ke pinjol, bukan ke rentenir. Dana dikumpulkan bersama, dipinjamkan ke anggota yang membutuhkan, dan hasilnya dibagi kembali.</p>
        </div>
        <div class="steps">
            <div class="step reveal"><div class="n">1</div><h3>Warga menabung</h3><p>Simpanan pokok, wajib, dan sukarela tercatat atas nama masing-masing.</p></div>
            <div class="step reveal"><div class="n">2</div><h3>Dana terkumpul</h3><p>Disimpan di kas dan rekening koperasi, dapat diperiksa kapan saja.</p></div>
            <div class="step reveal"><div class="n">3</div><h3>Dipinjamkan</h3><p>Anggota yang butuh meminjam dengan jasa ringan dan cicilan jelas.</p></div>
            <div class="step reveal"><div class="n">4</div><h3>SHU dibagi</h3><p>Sisa hasil usaha setiap tahun kembali ke anggota.</p></div>
        </div>
    </div>
</section>

<section class="sec alt" id="simpanan">
    <div class="wrap">
        <div class="sec-head reveal">
            <p class="eyebrow">Simpanan</p>
            <h2>Tiga jenis simpanan, semuanya milik Anda</h2>
        </div>
        <div class="cards3">
            <div class="card reveal"><span class="tag">Sekali saat bergabung</span><h3>Simpanan Pokok</h3><div class="amt">{{ rp($pokok) }}</div><p>Tanda keanggotaan, dikembalikan utuh saat keluar.</p></div>
            <div class="card reveal"><span class="tag">Setiap bulan</span><h3>Simpanan Wajib</h3><div class="amt">{{ rp($wajib) }}</div><p>Modal bersama untuk dipinjamkan, diingatkan lewat WhatsApp.</p></div>
            <div class="card reveal"><span class="tag gold">Bebas kapan saja</span><h3>Simpanan Sukarela</h3><div class="amt" style="color:#9a6a0c">Sesuka hati</div><p>Tabungan pribadi yang bisa ditarik saat dibutuhkan.</p></div>
        </div>
    </div>
</section>

<section class="sec" id="simulasi">
    <div class="wrap">
        <div class="sec-head reveal">
            <p class="eyebrow">Simulasi pinjaman</p>
            <h2>Cicilan jelas sejak awal</h2>
            <p class="muted">Geser untuk melihat perkiraan angsuran per bulan.</p>
        </div>
        <div class="sim reveal">
            <div class="sim-form">
                <div class="field">
                    <label for="jml">Jumlah pinjaman <output id="jml-out"></output></label>
                    <input type="range" id="jml" min="500000" max="{{ max(500000, $maksPinjaman) }}" step="100000" value="{{ min(2000000, max(500000, $maksPinjaman)) }}">
                </div>
                <div class="field">
                    <label for="tenor">Lama angsuran <output id="tenor-out"></output></label>
                    <input type="range" id="tenor" min="1" max="{{ max(1, $maksTenor) }}" step="1" value="{{ min(10, max(1, $maksTenor)) }}">
                </div>
                <p class="sim-note">Jasa flat {{ rtrim(rtrim(number_format($bunga, 2, ',', '.'), '0'), ',') }}% per bulan dari pokok · biaya administrasi {{ rtrim(rtrim(number_format($admin, 2, ',', '.'), '0'), ',') }}% dipotong saat pencairan · plafon {{ rp($maksPinjaman) }}. Angka bersifat perkiraan; ketentuan final mengikuti persetujuan pengurus.</p>
            </div>
            <div class="sim-out" aria-live="polite">
                <small>Angsuran per bulan</small>
                <div class="big" id="angsuran">-</div>
                <div class="bar"><i id="bar-pokok"></i><i id="bar-jasa"></i></div>
                <dl>
                    <dt>Pokok / bulan</dt><dd id="o-pokok">-</dd>
                    <dt>Jasa / bulan</dt><dd id="o-jasa">-</dd>
                    <dt>Total dikembalikan</dt><dd id="o-total">-</dd>
                    <dt>Dana diterima (setelah admin)</dt><dd id="o-terima">-</dd>
                </dl>
            </div>
        </div>
    </div>
</section>

<section class="sec alt">
    <div class="wrap">
        <div class="sec-head center reveal">
            <p class="eyebrow">Layanan</p>
            <h2>Transparan dan mudah, langsung dari HP</h2>
        </div>
        <div class="feats">
            <div class="feat reveal"><span class="ic-box"><x-icon name="phone" size="22" /></span><div><h3>Cek saldo kapan saja</h3><p>Simpanan, jadwal angsuran, dan riwayat transaksi di portal anggota.</p></div></div>
            <div class="feat reveal"><span class="ic-box"><x-icon name="file-pen" size="22" /></span><div><h3>Ajukan pinjaman online</h3><p>Isi pengajuan dari rumah, status persetujuan langsung terlihat.</p></div></div>
            <div class="feat reveal"><span class="ic-box"><x-icon name="bank" size="22" /></span><div><h3>Bayar via transfer</h3><p>Transfer ke rekening koperasi lalu unggah foto bukti.</p></div></div>
            <div class="feat reveal"><span class="ic-box"><x-icon name="message" size="22" /></span><div><h3>Pengingat WhatsApp</h3><p>Diingatkan sebelum jatuh tempo, tidak ada yang terlewat.</p></div></div>
            <div class="feat reveal"><span class="ic-box"><x-icon name="receipt" size="22" /></span><div><h3>Slip &amp; kartu ber-QR</h3><p>Setiap transaksi punya bukti resmi yang bisa dicek keasliannya.</p></div></div>
            <div class="feat reveal"><span class="ic-box"><x-icon name="chart" size="22" /></span><div><h3>Laporan terbuka</h3><p>Laporan bulanan dan RAT tersusun otomatis untuk anggota.</p></div></div>
        </div>
    </div>
</section>

<section class="sec" id="bergabung">
    <div class="wrap">
        <div class="cta-band reveal">
            <div>
                <h2>Mari bergabung menjadi anggota</h2>
                <p>{{ $daftarOnline ? 'Isi formulir online, setor simpanan pokok, lalu dapatkan akses portal dengan No. HP + PIN.' : 'Daftar ke pengurus, setor simpanan pokok, dan dapatkan akses portal dengan No. HP + PIN.' }}</p>
            </div>
            <div class="actions">
                @if ($daftarOnline)<a class="btn btn-green" style="background:#1f7a55" href="{{ route('daftar.create') }}">Daftar Online Sekarang</a>@endif
                @if ($waDaftar)<a class="btn btn-wa" href="{{ $waDaftar }}" target="_blank" rel="noopener">Hubungi Pengurus via WhatsApp</a>@endif
                <a class="btn btn-green" href="{{ route('login') }}">Sudah anggota? Masuk</a>
            </div>
        </div>
    </div>
</section>

@include('partials.pub-footer')

<script nonce="{{ csp_nonce() }}">
(function () {
    var bunga = {{ $bunga }}, admin = {{ $admin }};
    var jml = document.getElementById('jml'), tenor = document.getElementById('tenor');
    var rp = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
    var $ = function (id) { return document.getElementById(id); };
    function hitung() {
        var p = Number(jml.value), t = Number(tenor.value);
        var pb = Math.floor(p / t), jb = Math.round(p * bunga / 100), adm = Math.round(p * admin / 100);
        $('jml-out').textContent = rp(p); $('tenor-out').textContent = t + ' bulan';
        $('angsuran').textContent = rp(pb + jb);
        $('o-pokok').textContent = rp(pb); $('o-jasa').textContent = rp(jb);
        $('o-total').textContent = rp(p + jb * t); $('o-terima').textContent = rp(p - adm);
        var tot = pb + jb || 1;
        $('bar-pokok').style.width = (pb / tot * 100) + '%'; $('bar-jasa').style.width = (jb / tot * 100) + '%';
    }
    jml.addEventListener('input', hitung); tenor.addEventListener('input', hitung); hitung();

    // Animasi muncul saat digulir
    var els = document.querySelectorAll('.reveal');
    if (!('IntersectionObserver' in window)) { els.forEach(function (e) { e.classList.add('in'); }); return; }
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { threshold: 0.12 });
    els.forEach(function (e, i) { e.style.transitionDelay = (i % 4) * 70 + 'ms'; io.observe(e); });
})();
</script>
</body>
</html>
