# Koperasi Pemuka — Aplikasi Simpan Pinjam Warga Perumahan

Aplikasi web untuk mengelola koperasi simpan pinjam warga perumahan. Alamat produksi: **https://koperasi.pemuka.my.id**.
Dibangun dengan Laravel 12 (PHP 8.2+, MySQL/MariaDB) dan **tidak butuh Node.js/build tool**, jadi cocok untuk hosting cPanel biasa.

## Fitur

| Modul | Isi |
|---|---|
| **Anggota** | Data warga per blok & no. rumah, no. HP/WA, status aktif/keluar, akun login portal; **impor dari Excel** (.xlsx/.csv) dengan pratinjau & saldo awal simpanan |
| **Kartu Anggota** | Cetak kartu ukuran KTP (10 per lembar A4) dengan QR verifikasi; kartu digital di portal anggota; halaman publik `/verifikasi/...` menampilkan status aktif |
| **Simpanan** | Pokok, wajib (per periode bulan), sukarela; setoran & penarikan; **setor wajib massal** satu bulan sekaligus |
| **Pinjaman** | Pengajuan → persetujuan → pencairan; bunga flat per bulan; biaya admin dipotong saat cair; jadwal angsuran otomatis; pembayaran 1 atau beberapa angsuran sekaligus (pelunasan); denda; plafon & tenor maksimal |
| **Tagihan** | Daftar angsuran terlambat & jatuh tempo, tombol **pengingat WhatsApp** (wa.me, gratis) |
| **Kas Umum** | Biaya operasional, pendapatan lain, modal/hibah; saldo kas dihitung otomatis dari semua transaksi |
| **Laporan** | Laporan bulanan (arus kas, hasil usaha, pencairan, tunggakan) siap cetak/PDF; saldo per anggota + unduh CSV (Excel) |
| **SHU** | Hitung SHU tahunan: jasa modal (menurut saldo simpanan) & jasa usaha (menurut bunga yang dibayar), persentase bisa diatur; finalisasi ke simpanan sukarela atau tunai |
| **Portal Anggota** | Warga login sendiri: lihat saldo, riwayat, jadwal angsuran, SHU, dan **ajukan pinjaman online** |
| **Keamanan** | Peran Admin / Bendahara / Anggota, log aktivitas, batas percobaan login, sesi terenkripsi, HTTPS |

### Aturan bisnis
- Setiap nominal disimpan dalam rupiah bulat (tanpa desimal), jadi tidak ada selisih karena pembulatan.
- Simpanan **pokok & wajib** hanya bisa ditarik setelah anggota **keluar**. Simpanan sukarela bisa ditarik kapan saja, maksimal sebesar saldonya.
- Angsuran flat: pokok/bulan = pokok ÷ tenor (sisa pembulatan masuk ke angsuran terakhir), bunga/bulan = pokok × bunga%.
- Saldo kas = semua setoran + angsuran + bunga + admin + denda + kas masuk − penarikan − pencairan − kas keluar.
- SHU = (bunga + admin + denda + pendapatan lain) − biaya operasional, dalam satu tahun buku.
- Koreksi transaksi (hapus simpanan, batalkan pembayaran angsuran terakhir) hanya bisa dilakukan Admin dan tercatat di log.

## Cara deploy ke cPanel (GitHub Actions + FTP)

```
push ke main ─► GitHub Actions: tes ─► composer install (tanpa paket dev) ─► branch `production`
                                   └─► upload via FTP ke folder koperasi/ ─► POST /_deploy (migrasi database)
```

Server **tidak perlu Composer, Terminal, maupun Node.js**.

### Langkah 1: Secrets di GitHub (sekali saja)
Buka **Settings › Secrets and variables › Actions**, lalu isi di tab **Secrets**:

| Secret | Isi |
|---|---|
| `FTP_SERVER` | host FTP, misalnya `mutis.iixcp.rumahweb.net` atau `ftp.pemuka.my.id` |
| `FTP_USERNAME` | user FTP/cPanel |
| `FTP_PASSWORD` | password FTP |
| `DEPLOY_TOKEN` | teks acak minimal 32 karakter, misalnya dari https://1password.com/password-generator |

Di tab **Variables** ada tiga pengaturan opsional:
- `FTP_SERVER_DIR`: folder tujuan relatif terhadap root akun FTP. Default `koperasi/`, yang menjadi `/home/NAMAAKUN/koperasi/` bila memakai akun FTP utama cPanel.
- `FTP_PROTOCOL`: default `ftps`. Ubah ke `ftp` jika hosting tidak mendukung FTPS.
- `APP_URL`: default `https://koperasi.pemuka.my.id`.

### Langkah 2: Subdomain dan database di cPanel (sekali saja)
1. **Domains › Create A New Domain**:
   - Domain: `koperasi.pemuka.my.id`
   - Hilangkan centang *Share document root*
   - Document Root: **`koperasi/public`**
   - Lalu aktifkan **Force HTTPS**.
2. **MultiPHP Manager**: pastikan subdomain memakai PHP **8.2 atau 8.3**.
3. **MySQL® Databases**:
   - Buat database, misalnya `namaakun_koperasi`.
   - Buat user, lalu tambahkan user ke database dengan **ALL PRIVILEGES**.

### Langkah 3: Upload pertama
Push ke `main`, atau buka tab **Actions** dan jalankan **Test, Build & Deploy** (*Run workflow*). Upload pertama cukup lama, sekitar 5–15 menit, karena folder `vendor` berisi ribuan file. Update berikutnya hanya mengirim file yang berubah.

### Langkah 4: Instalasi lewat browser
Buka **https://koperasi.pemuka.my.id/install** dan isi formulir:
- nama koperasi
- nama database, user database, dan password database (host biasanya `localhost`)
- nama admin, username, dan password
- **token deploy**: sama persis dengan secret `DEPLOY_TOKEN`

Klik **Instal Sekarang**. Installer akan menguji koneksi database, membuat semua tabel, membuat akun admin, dan menulis file `.env`. Setelah berhasil, halaman `/install` otomatis terkunci.

> Jalankan instalasi segera setelah upload pertama selesai. Sebelum terinstal, halaman `/install` bisa dibuka oleh siapa saja.

### Update berikutnya
Cukup push ke `main`. GitHub Actions akan menjalankan tes, mengupload perubahan, lalu memanggil `/_deploy`, yang dilindungi `DEPLOY_TOKEN`, untuk migrasi database dan cache.

### Alternatif: cPanel Git Version Control
Jika ingin menarik kode dari cPanel tanpa FTP:
1. Clone branch `production` lewat **Git™ Version Control**. Karena repo privat, perlu deploy key SSH.
2. Jalankan **Deploy HEAD Commit**. Langkah ini menjalankan `deploy/cpanel-deploy.sh` sesuai `.cpanel.yml`.

Instalasi pertama tetap dilakukan lewat `/install`.

### Backup
Aktifkan backup harian di cPanel (**Backup** / **JetBackup**). Yang paling penting: database dan file `.env`.

## Pengembangan lokal

```bash
composer install
cp .env.example .env   # ubah DB_CONNECTION=sqlite untuk percobaan cepat
php artisan key:generate
php artisan migrate --seed --seeder=DemoSeeder   # data contoh
php artisan serve
```

Akun contoh dari `DemoSeeder` (pengurus memakai password `password123`):
- `admin` (Admin)
- `bendahara` (Bendahara)
- `081234567801` dengan PIN `482916` (Anggota)

Menjalankan tes:

```bash
php artisan test
```

## Struktur penting
- `app/Services/LoanService.php`: jadwal angsuran, pencairan, pembayaran
- `app/Services/FinanceService.php`: rekap kas, saldo, piutang
- `app/Services/ShuService.php`: perhitungan SHU
- `app/Http/Controllers/Admin/*`: halaman pengurus
- `app/Http/Controllers/Anggota/PortalController.php`: portal anggota
- `public/css/app.css`: seluruh tampilan (tanpa build)
- `app/Http/Controllers/InstallController.php`: wizard instalasi `/install`
- `app/Http/Controllers/DeployController.php`: endpoint pasca-deploy `/_deploy`
- `.github/workflows/build.yml`: tes, branch `production`, upload FTP, migrasi
- `deploy/cpanel-deploy.sh` + `.cpanel.yml`: alternatif deploy lewat cPanel Git
