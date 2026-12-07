<?php

namespace Tests\Browser;

use App\Models\TiketPengujian;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Spk27NotificationCenterDuskTest extends DuskTestCase
{
    public function testBellNotificationDropdownMarkAllReadAndDarkModeAcrossRoles(): void
    {
        $pemohon = User::updateOrCreate(
            ['email' => 'pemohon.spk27.dusk@telkomuniversity.ac.id'],
            [
                'name' => 'Pemohon Notif Dusk',
                'nama_lengkap' => 'Pemohon Notif Dusk',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_PEMOHON,
            ]
        );

        $laboran = User::updateOrCreate(
            ['email' => 'laboran.spk27.dusk@telkomuniversity.ac.id'],
            [
                'name' => 'Laboran Notif Dusk',
                'nama_lengkap' => 'Laboran Notif Dusk',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_LABORAN,
            ]
        );

        $tiket = TiketPengujian::updateOrCreate(
            ['nomor_tiket' => 'TLY-DUSK27-001'],
            [
                'user_id' => $pemohon->id,
                'nama_pemohon' => $pemohon->displayName(),
                'nim_nip' => '102022400277',
                'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
                'prodi' => 'S1 Sistem Informasi',
                'nama_sampel' => 'Sampel Notifikasi Dusk',
                'instrumen' => 'Spektrofotometer UV-Vis',
                'laboratorium' => 'Lab Material Maju',
                'jenis_sampel' => 'fisik',
                'status' => TiketPengujian::STATUS_SELESAI,
                'tanggal_uji' => date('Y-m-d'),
                'barcode_token' => 'DUSK27-TOKEN',
            ]
        );

        // Bersihkan notifikasi lama akun Dusk lalu kirim 2 notifikasi baru untuk Pemohon & 1 untuk Laboran
        $pemohon->notifications()->delete();
        $laboran->notifications()->delete();

        $service = app(NotifikasiService::class);
        $service->notifyKtmApproved($pemohon, $laboran);
        $service->notifyPesanDiskusiBaru($tiket, $laboran, 'Hasil pengujian Anda telah siap diperiksa.');
        $service->notifyLaboranPengajuanBaru($tiket);

        try {
            $this->browse(function (Browser $browser) use ($pemohon, $laboran) {
                // 1. Pemohon melihat badge "2", membuka dropdown bell, menguji Dark & Light mode, lalu menandai semua dibaca
                $browser->driver->manage()->deleteAllCookies();
                $browser->loginAs($pemohon)
                    ->visit('/home')
                    ->waitForText('Dashboard Layanan Pengujian', 15)
                    ->waitFor('@notif-bell-btn', 15)
                    ->assertPresent('@notif-unread-badge')
                    ->assertSeeIn('@notif-unread-badge', '2')
                    ->click('@notif-bell-btn')
                    ->waitFor('@notif-dropdown', 10)
                    ->assertVisible('@notif-dropdown')
                    ->with('@notif-dropdown', function (Browser $dropdown) {
                        $dropdown->assertSee('Identitas & KTM Tervalidasi')
                            ->assertSee('Pesan Diskusi Baru pada TLY-DUSK27-001')
                            ->assertSee('Tandai semua sudah dibaca');
                    });

                // Uji kompatibilitas Dark Mode: aktifkan tema gelap, buka dropdown bell di Dark Mode, lalu kembalikan ke Light Mode
                $browser->click('@theme-toggle')
                    ->pause(150);
                $hasDarkClass = $browser->script("return document.documentElement.classList.contains('dark');")[0] ?? false;
                $this->assertTrue($hasDarkClass, 'Dark mode harus aktif saat tombol tema diklik.');
                $browser->click('@notif-bell-btn')
                    ->waitFor('@notif-dropdown', 10)
                    ->assertVisible('@notif-dropdown')
                    ->click('@theme-toggle')
                    ->pause(150)
                    ->click('@notif-bell-btn')
                    ->waitFor('@notif-dropdown', 10)
                    ->assertVisible('@notif-dropdown');

                // Klik "Tandai semua sudah dibaca" di dropdown
                $browser->click('@notif-mark-all-read')
                    ->waitForText('Semua notifikasi telah ditandai sudah dibaca.', 15)
                    ->waitUntilMissing('@notif-unread-badge', 10);

                // Buka halaman penuh Pusat Notifikasi
                $browser->click('@notif-bell-btn')
                    ->waitFor('@notif-view-all', 10)
                    ->click('@notif-view-all')
                    ->waitForText('Pusat Notifikasi', 15)
                    ->assertSee('Identitas & KTM Tervalidasi');

                // 2. Laboran menerima notifikasi pengajuan baru dan menandai semua sudah dibaca di halaman /notifikasi
                $browser->driver->manage()->deleteAllCookies();
                $browser->loginAs($laboran)
                    ->visit('/notifikasi')
                    ->waitForText('Pusat Notifikasi', 15)
                    ->waitFor('@notif-bell-btn', 15)
                    ->assertPresent('@notif-unread-badge')
                    ->assertSee('Pengajuan Baru TLY-DUSK27-001')
                    ->click('@page-mark-all-read')
                    ->waitFor('@notif-status-alert', 15)
                    ->waitUntilMissing('@notif-unread-badge', 10);
            });
        } finally {
            $pemohon->notifications()->delete();
            $laboran->notifications()->delete();
            $tiket->delete();
        }
    }
}
