<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Anggota;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\MemberPhotoController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SlipController;
use App\Http\Controllers\TransferController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

// Verifikasi kartu anggota (hasil pindai QR) — publik
Route::get('/verifikasi/{kode}', [CardController::class, 'verify'])->name('kartu.verifikasi')->middleware('throttle:30,1');
Route::get('/verifikasi-slip/{kode}', [SlipController::class, 'verifikasi'])->name('slip.verifikasi')->middleware('throttle:30,1');
Route::get('/verifikasi/{kode}/foto', [MemberPhotoController::class, 'verify'])->name('kartu.verifikasi.foto')->middleware('throttle:60,1');

// Pendaftaran anggota online (publik)
Route::get('/daftar', [RegistrationController::class, 'create'])->name('daftar.create');
Route::post('/daftar', [RegistrationController::class, 'store'])->name('daftar.store')->middleware('throttle:5,10');
Route::get('/daftar/selesai', [RegistrationController::class, 'selesai'])->name('daftar.selesai');
Route::get('/daftar/status', [RegistrationController::class, 'status'])->name('daftar.status')->middleware('throttle:20,1');

// Halaman depan publik; pengguna yang sudah login langsung diarahkan ke berandanya
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::put('/password', [AuthController::class, 'updatePassword'])->name('password.update');

    Route::get('/slip/simpanan/{saving}', [SlipController::class, 'simpanan'])->name('slip.simpanan');
    Route::get('/slip/angsuran', [SlipController::class, 'angsuran'])->name('slip.angsuran');
    Route::get('/bukti-transfer/{paymentConfirmation}', [TransferController::class, 'bukti'])->name('transfer.bukti');

    // Foto anggota: pengurus untuk semua anggota, anggota hanya untuk dirinya sendiri
    Route::get('/foto-anggota/{member}', [MemberPhotoController::class, 'show'])->name('foto.show');
    Route::post('/foto-anggota/{member}', [MemberPhotoController::class, 'store'])->name('foto.store')->middleware('throttle:20,1');
    Route::delete('/foto-anggota/{member}', [MemberPhotoController::class, 'destroy'])->name('foto.destroy');

    // ===== Pengurus (admin & bendahara) =====
    Route::prefix('admin')->name('admin.')->middleware('role:admin,bendahara')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::get('kartu', [CardController::class, 'print'])->name('cards.print');
        Route::get('anggota/impor', [Admin\MemberImportController::class, 'form'])->name('members.import');
        Route::get('anggota/impor/template', [Admin\MemberImportController::class, 'template'])->name('members.import.template');
        Route::post('anggota/impor', [Admin\MemberImportController::class, 'preview'])->name('members.import.upload');
        Route::get('anggota/impor/pratinjau', [Admin\MemberImportController::class, 'showPreview'])->name('members.import.preview');
        Route::post('anggota/impor/simpan', [Admin\MemberImportController::class, 'store'])->name('members.import.store');
        Route::get('anggota/impor/hasil', [Admin\MemberImportController::class, 'result'])->name('members.import.result');

        Route::resource('anggota', Admin\MemberController::class)
            ->parameters(['anggota' => 'member'])->except('destroy')->names('members');
        Route::post('anggota/{member}/akun', [Admin\MemberController::class, 'akun'])->name('members.akun');
        Route::post('anggota/{member}/keluar', [Admin\MemberController::class, 'keluar'])->name('members.keluar');

        Route::get('pendaftaran', [Admin\RegistrationController::class, 'index'])->name('registrations.index');
        Route::get('pendaftaran/{registration}', [Admin\RegistrationController::class, 'show'])->name('registrations.show');
        Route::post('pendaftaran/{registration}/terima', [Admin\RegistrationController::class, 'approve'])->name('registrations.approve');
        Route::post('pendaftaran/{registration}/tolak', [Admin\RegistrationController::class, 'reject'])->name('registrations.reject');

        Route::get('simpanan', [Admin\SavingController::class, 'index'])->name('savings.index');
        Route::get('simpanan/baru', [Admin\SavingController::class, 'create'])->name('savings.create');
        Route::post('simpanan', [Admin\SavingController::class, 'store'])->name('savings.store');
        Route::get('simpanan/wajib-massal', [Admin\SavingController::class, 'massal'])->name('savings.massal');
        Route::post('simpanan/wajib-massal', [Admin\SavingController::class, 'storeMassal'])->name('savings.massal.store');
        Route::delete('simpanan/{saving}', [Admin\SavingController::class, 'destroy'])->name('savings.destroy')->middleware('role:admin');

        Route::get('pinjaman', [Admin\LoanController::class, 'index'])->name('loans.index');
        Route::get('pinjaman/baru', [Admin\LoanController::class, 'create'])->name('loans.create');
        Route::post('pinjaman', [Admin\LoanController::class, 'store'])->name('loans.store');
        Route::get('pinjaman/{loan}', [Admin\LoanController::class, 'show'])->name('loans.show');
        Route::post('pinjaman/{loan}/setujui', [Admin\LoanController::class, 'approve'])->name('loans.approve');
        Route::post('pinjaman/{loan}/tolak', [Admin\LoanController::class, 'reject'])->name('loans.reject');
        Route::post('pinjaman/{loan}/bayar', [Admin\LoanController::class, 'pay'])->name('loans.pay');
        Route::post('angsuran/{installment}/batal', [Admin\LoanController::class, 'cancelPayment'])->name('installments.cancel')->middleware('role:admin');
        Route::get('tagihan', [Admin\LoanController::class, 'tagihan'])->name('loans.tagihan');
        Route::get('transfer', [Admin\TransferController::class, 'index'])->name('transfers.index');
        Route::get('transfer/{paymentConfirmation}', [Admin\TransferController::class, 'show'])->name('transfers.show');
        Route::post('transfer/{paymentConfirmation}/terima', [Admin\TransferController::class, 'approve'])->name('transfers.approve');
        Route::post('transfer/{paymentConfirmation}/tolak', [Admin\TransferController::class, 'reject'])->name('transfers.reject');

        Route::get('inventaris', [Admin\AssetController::class, 'index'])->name('assets.index');
        Route::get('inventaris/baru', [Admin\AssetController::class, 'create'])->name('assets.create');
        Route::post('inventaris', [Admin\AssetController::class, 'store'])->name('assets.store');
        Route::get('inventaris/{asset}', [Admin\AssetController::class, 'show'])->name('assets.show');
        Route::get('inventaris/{asset}/ubah', [Admin\AssetController::class, 'edit'])->name('assets.edit');
        Route::put('inventaris/{asset}', [Admin\AssetController::class, 'update'])->name('assets.update');
        Route::post('inventaris/{asset}/lepas', [Admin\AssetController::class, 'dispose'])->name('assets.dispose');
        Route::delete('inventaris/{asset}', [Admin\AssetController::class, 'destroy'])->name('assets.destroy')->middleware('role:admin');

        Route::get('kas-bank', [Admin\KasController::class, 'index'])->name('kas.index');
        Route::get('kas-bank/{kasAccount}/buku', [Admin\KasController::class, 'buku'])->name('kas.buku');
        Route::post('kas-bank/pindah', [Admin\KasController::class, 'transfer'])->name('kas.transfer');
        Route::delete('kas-bank/pindah/{kasTransfer}', [Admin\KasController::class, 'destroyTransfer'])->name('kas.transfer.destroy')->middleware('role:admin');
        Route::post('kas-bank/akun', [Admin\KasController::class, 'storeAkun'])->name('kas.akun.store')->middleware('role:admin');
        Route::put('kas-bank/akun/{kasAccount}', [Admin\KasController::class, 'updateAkun'])->name('kas.akun.update')->middleware('role:admin');

        Route::get('kas', [Admin\CashController::class, 'index'])->name('cash.index');
        Route::post('kas', [Admin\CashController::class, 'store'])->name('cash.store');
        Route::delete('kas/{cashEntry}', [Admin\CashController::class, 'destroy'])->name('cash.destroy')->middleware('role:admin');

        Route::get('laporan', [Admin\ReportController::class, 'bulanan'])->name('reports.bulanan');
        Route::get('laporan/rat', [Admin\ReportController::class, 'rat'])->name('reports.rat');
        Route::get('laporan/saldo-anggota', [Admin\ReportController::class, 'saldoAnggota'])->name('reports.saldo');
        Route::get('laporan/saldo-anggota.csv', [Admin\ReportController::class, 'saldoAnggotaCsv'])->name('reports.saldo.csv');

        Route::get('shu', [Admin\ShuController::class, 'index'])->name('shu.index');
        Route::post('shu', [Admin\ShuController::class, 'store'])->name('shu.store')->middleware('role:admin');
        Route::get('shu/{shuPeriod}', [Admin\ShuController::class, 'show'])->name('shu.show');
        Route::post('shu/{shuPeriod}/final', [Admin\ShuController::class, 'finalize'])->name('shu.finalize')->middleware('role:admin');

        Route::middleware('role:admin')->group(function () {
            Route::get('pengaturan', [Admin\SettingController::class, 'edit'])->name('settings.edit');
            Route::put('pengaturan', [Admin\SettingController::class, 'update'])->name('settings.update');
            Route::get('pengguna', [Admin\UserController::class, 'index'])->name('users.index');
            Route::post('pengguna', [Admin\UserController::class, 'store'])->name('users.store');
            Route::put('pengguna/{user}', [Admin\UserController::class, 'update'])->name('users.update');
            Route::get('log-aktivitas', [Admin\UserController::class, 'logs'])->name('logs');
            Route::get('sistem', [Admin\SystemController::class, 'index'])->name('system.index');
            Route::post('sistem/cadangan', [Admin\SystemController::class, 'backup'])->name('system.backup')->middleware('throttle:5,1');
            Route::get('sistem/cadangan/{nama}', [Admin\SystemController::class, 'download'])->name('system.download')->where('nama', '[A-Za-z0-9.\-]+');
            Route::get('whatsapp', [Admin\WhatsAppController::class, 'index'])->name('wa.index');
            Route::put('whatsapp', [Admin\WhatsAppController::class, 'update'])->name('wa.update');
            Route::put('whatsapp/wajib', [Admin\WhatsAppController::class, 'updateWajib'])->name('wa.wajib.update');
            Route::post('whatsapp/uji', [Admin\WhatsAppController::class, 'test'])->name('wa.test')->middleware('throttle:10,1');
            Route::post('whatsapp/jalankan', [Admin\WhatsAppController::class, 'run'])->name('wa.run')->middleware('throttle:5,1');
        });
    });

    // ===== Portal Anggota =====
    Route::prefix('saya')->name('anggota.')->middleware('role:anggota')->group(function () {
        Route::get('/', [Anggota\PortalController::class, 'dashboard'])->name('dashboard');
        Route::get('simpanan', [Anggota\PortalController::class, 'simpanan'])->name('simpanan');
        Route::get('pinjaman', [Anggota\PortalController::class, 'pinjaman'])->name('pinjaman');
        Route::get('pinjaman/ajukan', [Anggota\PortalController::class, 'ajukan'])->name('pinjaman.ajukan');
        Route::post('pinjaman/ajukan', [Anggota\PortalController::class, 'storeAjukan'])->name('pinjaman.store');
        Route::get('pinjaman/{loan}', [Anggota\PortalController::class, 'showPinjaman'])->name('pinjaman.show');
        Route::get('pinjaman/{loan}/transfer', [TransferController::class, 'create'])->name('transfer.create');
        Route::post('pinjaman/{loan}/transfer', [TransferController::class, 'store'])->name('transfer.store')->middleware('throttle:10,1');
        Route::get('shu', [Anggota\PortalController::class, 'shu'])->name('shu');
        Route::get('kartu', [CardController::class, 'mine'])->name('kartu');
    });
});
