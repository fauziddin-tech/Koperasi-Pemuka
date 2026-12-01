# Koperasi Pemuka — Aplikasi Simpan Pinjam Warga Perumahan

Aplikasi web untuk mengelola koperasi simpan pinjam warga perumahan. Alamat produksi: **https://koperasi.pemuka.my.id**.
Dibangun dengan Laravel 12 (PHP 8.2+, MySQL/MariaDB) dan **tidak butuh Node.js/build tool**, jadi cocok untuk hosting cPanel biasa.

## Fitur

| Modul | Isi |
|---|---|
| **Anggota** | Data warga per blok & no. rumah, no. HP/WA, status aktif/keluar, akun login portal |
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

## Cara deploy ke cPanel lewat GitHub

Alur kerjanya:

```
push ke main ──► GitHub Actions: tes + composer install ──► branch `production` (sudah berisi vendor)
                                                                     │
                       cPanel » Git Version Control: Update from Remote + Deploy HEAD Commit
                                                                     │
                       deploy/cpanel-deploy.sh: migrate database, buat admin, cache
```

Server cPanel **tidak perlu Composer ataupun Terminal**.

### Langkah 1 — Database (sekali saja)
cPanel » **MySQL® Databases**:
1. Buat database, misalnya `koperasi`. Nama lengkapnya akan menjadi `namaakun_koperasi`.
2. Buat user dengan password yang kuat.
3. Tambahkan user tersebut ke database dengan hak **ALL PRIVILEGES**.

### Langkah 2 — Izinkan cPanel membaca repo privat (sekali saja)
1. cPanel » **SSH Access** » *Manage SSH Keys* » **Generate a New Key**. Kosongkan passphrase, lalu klik *Authorize*.
2. Buka *View/Download* public key (`id_rsa.pub`) dan salin isinya.
3. GitHub » repo ini » **Settings » Deploy keys » Add deploy key**. Tempel key tadi dan biarkan *read-only*.

### Langkah 3 — Clone repo di cPanel (sekali saja)
cPanel » **Git™ Version Control** » **Create**:
- **Clone URL:** `git@github.com:spasr1890-hub/Koperasi-Pemuka.git`
- **Repository Path:** `koperasi`, yaitu `/home/NAMAAKUN/koperasi`. Folder ini sengaja di luar `public_html`.
- **Repository Name:** `Koperasi Pemuka`

Setelah selesai, buka **Manage** » tab *Basic Information*, lalu ganti **Checked-Out Branch** ke **`production`**.

> Branch `production` dibuat otomatis oleh GitHub Actions setelah push pertama ke `main`. Jika belum ada, buka tab **Actions** di GitHub dan jalankan workflow *Test & Build production*.

### Langkah 4 — Subdomain
cPanel » **Domains** » **Create A New Domain**:
- Domain: `koperasi.pemuka.my.id`
- **Hilangkan centang** *Share document root*
- Document Root: **`koperasi/public`**

Setelah itu aktifkan **Force HTTPS Redirect**, lalu pastikan sertifikat SSL sudah terbit (menu **SSL/TLS Status** » *Run AutoSSL*).

Pastikan juga versi PHP domain ini **8.2 atau 8.3** di **MultiPHP Manager**.

### Langkah 5 — Deploy pertama
1. Di Git Version Control » **Manage** » tab **Pull or Deploy**, klik **Deploy HEAD Commit**. Deploy pertama ini akan membuat file `.env`, lalu berhenti.
2. Buka **File Manager** » folder `koperasi`. Aktifkan *Show Hidden Files*, lalu edit `.env`:
   ```
   DB_DATABASE=namaakun_koperasi
   DB_USERNAME=namaakun_koperasi
   DB_PASSWORD=password-database
   ADMIN_USERNAME=admin
   ADMIN_PASSWORD=password-admin-yang-kuat
   ```
3. Klik **Deploy HEAD Commit** sekali lagi. Langkah ini membuat tabel database dan akun admin.
4. Buka https://koperasi.pemuka.my.id dan login sebagai admin.
5. **Hapus baris `ADMIN_PASSWORD`** dari `.env`.
6. Atur nama koperasi, nominal simpanan, dan bunga di menu **Pengaturan**.

### Update aplikasi berikutnya
Push ke `main` dan tunggu GitHub Actions selesai (centang hijau). Setelah itu, di cPanel » Git Version Control » Manage » **Pull or Deploy**:
1. Klik **Update from Remote**.
2. Klik **Deploy HEAD Commit**.

### Backup
Aktifkan backup harian di cPanel (menu **Backup** / **JetBackup** jika tersedia). Paling penting untuk dibackup adalah database dan file `.env`.

## Pengembangan lokal

```bash
composer install
cp .env.example .env   # ubah DB_CONNECTION=sqlite untuk percobaan cepat
php artisan key:generate
php artisan migrate --seed --seeder=DemoSeeder   # data contoh
php artisan serve
```

Akun contoh dari `DemoSeeder` (password semuanya `password123`):
- `admin` (Admin)
- `bendahara` (Bendahara)
- `kp-0001` (Anggota)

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
- `deploy/cpanel-deploy.sh` + `.cpanel.yml`: deploy di cPanel
- `.github/workflows/build.yml`: tes dan pembuatan branch `production`
