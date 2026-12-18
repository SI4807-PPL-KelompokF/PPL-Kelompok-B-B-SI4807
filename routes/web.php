<?php

use App\Http\Controllers\AdminAuditTrailController;
use App\Http\Controllers\AdminFakultasProdiController;
use App\Http\Controllers\AdminLaporanController;
use App\Http\Controllers\AdminMesinLabController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LaboranAntreanController;
use App\Http\Controllers\LaboranHasilUjiController;
use App\Http\Controllers\LaboranSopController;
use App\Http\Controllers\LaboranSuspendController;
use App\Http\Controllers\LaboranValidasiKtmController;
use App\Http\Controllers\DiskusiTiketController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PengajuanUjiController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Seluruh logika bisnis ditempatkan pada Controller & Service sesuai
| standar arsitektur Telyuji (tanpa Route Closure).
|
*/

// =========================================================================
// 1. RUTE PUBLIK & AUTENTIKASI
// =========================================================================
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/lacak-sampel/{nomorTiket}', [LandingController::class, 'track'])
    ->where('nomorTiket', '[A-Za-z0-9\-_]+')
    ->middleware('throttle:60,1')
    ->name('public.track');

Route::get('/verifikasi-lhu/{nomorTiket}', [\App\Http\Controllers\VerifikasiLhuController::class, 'show'])
    ->where('nomorTiket', '[A-Za-z0-9\-_]+')
    ->middleware('throttle:60,1')
    ->name('verifikasi-lhu.show');

Route::get('/api/fakultas/{fakultasId}/prodi', [AdminFakultasProdiController::class, 'getProdiByFakultas'])
    ->name('api.fakultas.prodi');

Auth::routes();

// =========================================================================
// 2. RUTE PENGGUNA TERAUTENTIKASI (PEMOHON & UMUM)
// =========================================================================
Route::middleware('auth')->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // PBI-01: Profil Akademik & Validasi Identitas KTM
    Route::get('/profil', [ProfileController::class, 'show'])->name('profil.show');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');
    Route::get('/profil/prodi', [ProfileController::class, 'prodiByFakultas'])->name('profil.prodi');
    Route::get('/profil/identitas/preview', [ProfileController::class, 'previewIdentitas'])->name('profil.identitas.preview');
    Route::get('/profil/avatar', [ProfileController::class, 'previewAvatar'])->name('profil.avatar');
    Route::delete('/profil/avatar', [ProfileController::class, 'destroyAvatar'])->name('profil.avatar.destroy');

    // Pengaturan Keamanan Akun: Ubah Kata Sandi (Admin, Laboran, Pemohon)
    Route::get('/pengaturan/kata-sandi', [PasswordChangeController::class, 'edit'])->name('password.change.edit');
    Route::put('/pengaturan/kata-sandi', [PasswordChangeController::class, 'update'])->name('password.change.update');

    // SPK-27: Pusat Notifikasi Dalam Aplikasi (Semua Peran Login)
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifikasi/{id}/baca', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // PBI-07, PBI-08, PBI-09, & PBI-14: Pengajuan, Resi E-Ticket, Timeline, & Unduh LHU
    Route::middleware('not_suspended')->group(function () {
        Route::get('/pengajuan/buat', [PengajuanUjiController::class, 'create'])->name('pengajuan.create');
        Route::post('/pengajuan', [PengajuanUjiController::class, 'store'])->name('pengajuan.store');
    });
    Route::get('/pengajuan/{nomorTiket}', [PengajuanUjiController::class, 'show'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('pengajuan.show');
    // SPK-25: Edit & Pembatalan Pengajuan Pemohon (Status Menunggu Verifikasi)
    Route::get('/pengajuan/{nomorTiket}/edit', [PengajuanUjiController::class, 'edit'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('pengajuan.edit');
    Route::match(['put', 'patch'], '/pengajuan/{nomorTiket}', [PengajuanUjiController::class, 'update'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('pengajuan.update');
    Route::match(['post', 'patch'], '/pengajuan/{nomorTiket}/batal', [PengajuanUjiController::class, 'cancel'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('pengajuan.cancel');
    Route::get('/pengajuan/{nomorTiket}/resi/unduh', [PengajuanUjiController::class, 'downloadResi'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('pengajuan.resi.download');
    Route::get('/pengajuan/{nomorTiket}/resi/preview', [PengajuanUjiController::class, 'previewResi'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('pengajuan.resi.preview');
    Route::get('/pengajuan/{nomorTiket}/resi/cetak', [PengajuanUjiController::class, 'printResi'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('pengajuan.resi.print');
    Route::get('/pengajuan/{nomorTiket}/surat-pengantar/unduh', [PengajuanUjiController::class, 'downloadSuratPengantar'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('pengajuan.surat-pengantar.download');
    Route::get('/pengajuan/{nomorTiket}/surat-pengantar/pratinjau', [PengajuanUjiController::class, 'previewSuratPengantar'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('pengajuan.surat-pengantar.preview');
    Route::get('/pengajuan/{nomorTiket}/unduh-lhu', [HomeController::class, 'downloadHasil'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('pemohon.pengujian.download');

    // PBI-17 (SPK-17): Diskusi & Catatan Tiket Pengajuan
    Route::post('/pengajuan/{nomorTiket}/diskusi', [DiskusiTiketController::class, 'store'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('pengajuan.diskusi.store');
});

// =========================================================================
// 3. RUTE OPERASIONAL LABORAN (PBI-01, PBI-06, PBI-10, PBI-13/14/15)
// =========================================================================
Route::prefix('laboran')->name('laboran.')->middleware(['auth', 'laboran'])->group(function () {
    // PBI-10: Validasi penerimaan fisik/digital & progres pengujian
    Route::get('/antrean', [LaboranAntreanController::class, 'index'])->name('antrean.index');
    Route::post('/antrean/{nomorTiket}/terima-fisik', [LaboranAntreanController::class, 'terimaFisik'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('antrean.terima-fisik');
    Route::post('/antrean/{nomorTiket}/verifikasi-digital', [LaboranAntreanController::class, 'verifikasiDigital'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('antrean.verifikasi-digital');
    Route::post('/antrean/{nomorTiket}/proses-mesin', [LaboranAntreanController::class, 'prosesMesin'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('antrean.proses-mesin');
    Route::post('/antrean/{nomorTiket}/tolak', [LaboranAntreanController::class, 'tolak'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('antrean.tolak');
    Route::match(['post', 'patch'], '/antrean/{nomorTiket}/assign-pic', [LaboranAntreanController::class, 'assignPic'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('antrean.assign-pic');
    Route::match(['post', 'patch'], '/antrean/{nomorTiket}/konfirmasi-pengambilan', [LaboranAntreanController::class, 'konfirmasiPengambilan'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('antrean.konfirmasi-pengambilan');

    // PBI-13/14/15: Unggah & Revisi Dokumen Hasil Uji (LHU)
    Route::get('/pengujian', [LaboranHasilUjiController::class, 'index'])->name('pengujian.index');
    Route::post('/pengujian/{nomorTiket}/unggah-hasil', [LaboranHasilUjiController::class, 'upload'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('pengujian.upload');
    Route::get('/pengujian/{nomorTiket}/unduh-hasil', [LaboranHasilUjiController::class, 'download'])
        ->where('nomorTiket', '[A-Za-z0-9\-_]+')
        ->name('pengujian.download');

    // PBI-01: Validasi Identitas & KTM Pemohon
    Route::get('/validasi-ktm', [LaboranValidasiKtmController::class, 'index'])->name('validasi.ktm.index');
    Route::post('/validasi-ktm/{user}/setuju', [LaboranValidasiKtmController::class, 'approve'])->name('validasi.ktm.approve');
    Route::post('/validasi-ktm/{user}/tolak', [LaboranValidasiKtmController::class, 'reject'])->name('validasi.ktm.reject');
    Route::get('/validasi-ktm/{user}/preview', [LaboranValidasiKtmController::class, 'previewKtm'])->name('validasi.ktm.preview');

    // PBI-02 (SPK-2): Manajemen Pelanggaran & Penangguhan (Suspend) Pemohon oleh Laboran (Syalfa)
    Route::get('/suspend', [LaboranSuspendController::class, 'index'])->name('suspend.index');
    Route::post('/suspend/{user}', [LaboranSuspendController::class, 'suspend'])->name('suspend.store');
    Route::match(['post', 'patch'], '/suspend/{user}/unsuspend', [LaboranSuspendController::class, 'unsuspend'])->name('suspend.unsuspend');

    // PBI-06: Kelola SOP Penyiapan Sampel
    Route::get('/sop', [LaboranSopController::class, 'index'])->name('sop.index');
    Route::get('/sop/{mesin}/edit', [LaboranSopController::class, 'edit'])->name('sop.edit');
    Route::put('/sop/{mesin}', [LaboranSopController::class, 'update'])->name('sop.update');
    Route::delete('/sop/{mesin}', [LaboranSopController::class, 'destroy'])->name('sop.destroy');
});

// =========================================================================
// 4. RUTE ADMINISTRATOR (PBI-03, PBI-04, PBI-16, & Manajemen Pengguna)
// =========================================================================
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    // PBI-16: Dashboard Analitik Penggunaan Laboratorium
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // PBI-15: Rekam Jejak Audit Trail Sistem
    Route::get('/audit-trail', [AdminAuditTrailController::class, 'index'])->name('audit-trail.index');

    // PBI-18 (SPK-18): Laporan Riwayat Pengujian & Ekspor Excel/PDF
    Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/export-excel', [AdminLaporanController::class, 'exportExcel'])->name('laporan.export-excel');
    Route::get('/laporan/export-pdf', [AdminLaporanController::class, 'exportPdf'])->name('laporan.export-pdf');

    // SPK-30: alias sesuai tiket, mengarah ke halaman audit trail yang sudah ada
    Route::redirect('/audit-log', '/admin/audit-trail')->name('audit-log.redirect');

    // Manajemen Pengguna Civitas Akademika
    Route::get('/pengguna', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/pengguna', [AdminUserController::class, 'store'])->name('users.store');
    Route::put('/pengguna/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::delete('/pengguna/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    // PBI-03: Master Data Fakultas & Program Studi
    Route::get('/master-fakultas-prodi', [AdminFakultasProdiController::class, 'index'])->name('master.fakultas-prodi.index');
    Route::post('/fakultas', [AdminFakultasProdiController::class, 'storeFakultas'])->name('fakultas.store');
    Route::put('/fakultas/{fakultas}', [AdminFakultasProdiController::class, 'updateFakultas'])->name('fakultas.update');
    Route::delete('/fakultas/{fakultas}', [AdminFakultasProdiController::class, 'destroyFakultas'])->name('fakultas.destroy');

    Route::post('/prodi', [AdminFakultasProdiController::class, 'storeProdi'])->name('prodi.store');
    Route::put('/prodi/{prodi}', [AdminFakultasProdiController::class, 'updateProdi'])->name('prodi.update');
    Route::delete('/prodi/{prodi}', [AdminFakultasProdiController::class, 'destroyProdi'])->name('prodi.destroy');

    // PBI-04: Katalog Mesin & Status Operasional
    Route::resource('mesin', AdminMesinLabController::class)->except(['show']);
    Route::patch('/mesin/{mesin}/toggle', [AdminMesinLabController::class, 'toggleStatus'])->name('mesin.toggle');
});
