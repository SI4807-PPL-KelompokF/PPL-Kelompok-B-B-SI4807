<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi02SuspendPemohonDuskTest extends DuskTestCase
{
    private function getOrCreateDuskUser(string $email, string $role, array $attributes = []): User
    {
        if (!empty($attributes['nomor_induk'])) {
            User::where('nomor_induk', $attributes['nomor_induk'])
                ->where('email', '!=', $email)
                ->update(['nomor_induk' => null]);
        }

        return User::updateOrCreate(
            ['email' => $email],
            array_merge([
                'name' => ucfirst($role) . ' SPK-2 Dusk',
                'nama_lengkap' => ucfirst($role) . ' SPK-2 Dusk',
                'password' => Hash::make('Telyuji#2026'),
                'role' => $role,
                'is_suspended' => false,
                'alasan_suspend' => null,
            ], $attributes)
        );
    }

    /**
     * Helper klik elemen via JS setelah scrollIntoView agar bebas dari ElementClickInterceptedException.
     */
    private function jsClick(Browser $browser, string $duskSelector): void
    {
        $name = ltrim($duskSelector, '@');
        $browser->script("
            const el = document.querySelector('[dusk=\"{$name}\"]');
            if (el) {
                el.scrollIntoView({block: 'center', behavior: 'instant'});
                el.click();
            }
        ");
    }

    /**
     * Skenario 1 (PBI-02 / SPK-2):
     * Laboran membuka halaman Kelola Sanksi & Suspend, memeriksa strip metrik, filter tab,
     * pencarian, serta kompatibilitas Dark Mode.
     */
    public function testLaboranCanViewSuspendPageFilterSearchAndToggleDarkMode(): void
    {
        $laboran = $this->getOrCreateDuskUser('laboran.pbi02.dusk@telkomuniversity.ac.id', User::ROLE_LABORAN, [
            'name' => 'Raka Pratama, S.T.',
            'nama_lengkap' => 'Raka Pratama, S.T.',
        ]);

        $pemohonAktif = $this->getOrCreateDuskUser('pemohon.aktif.pbi02.dusk@telkomuniversity.ac.id', User::ROLE_PEMOHON, [
            'name' => 'Pemohon Aktif SPK2',
            'nama_lengkap' => 'Pemohon Aktif SPK2',
            'nomor_induk' => '102022400211',
            'is_suspended' => false,
            'alasan_suspend' => null,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($laboran, $pemohonAktif) {
                $browser->logout();
                $browser->driver->manage()->deleteAllCookies();

                $browser->loginAs($laboran)
                    ->visit('/laboran/suspend?search=' . urlencode($pemohonAktif->email))
                    ->waitForText('Kelola Sanksi & Suspend', 15)
                    ->assertPresent('@metric-total')
                    ->assertPresent('@metric-aktif')
                    ->assertPresent('@metric-ditangguhkan')
                    ->assertPresent('@tab-semua')
                    ->assertPresent('@tab-aktif')
                    ->assertPresent('@tab-ditangguhkan')
                    ->assertPresent('@input-search')
                    ->assertPresent('@table-suspend')
                    ->waitFor("@row-pemohon-{$pemohonAktif->id}", 15)
                    ->assertSeeIn("@status-badge-{$pemohonAktif->id}", 'Aktif');

                // Uji kompatibilitas Dark Mode lalu kembalikan ke Light Mode
                $browser->click('@theme-toggle')
                    ->pause(150);
                $hasDarkClass = $browser->script("return document.documentElement.classList.contains('dark');")[0] ?? false;
                $this->assertTrue($hasDarkClass, 'Dark mode harus aktif saat tombol tema diklik.');

                $browser->click('@theme-toggle')
                    ->pause(150);

                // Uji tab filter Aktif
                $browser->click('@tab-aktif')
                    ->waitForText('Daftar Akun Pemohon & Status Akses', 15)
                    ->assertQueryStringHas('status', 'aktif');
            });
        } finally {
            $pemohonAktif->delete();
        }
    }

    /**
     * Skenario 2 (PBI-02 / SPK-2 End-to-End Suspend):
     * Laboran menangguhkan (suspend) akun Pemohon melalui modal,
     * lalu Pemohon melihat banner peringatan di /home dan diblokir saat mengakses /pengajuan/buat.
     */
    public function testLaboranCanSuspendPemohonAndPemohonIsBlockedFromPengajuan(): void
    {
        $laboran = $this->getOrCreateDuskUser('laboran.pbi02.dusk@telkomuniversity.ac.id', User::ROLE_LABORAN, [
            'name' => 'Raka Pratama, S.T.',
            'nama_lengkap' => 'Raka Pratama, S.T.',
        ]);

        $pemohon = $this->getOrCreateDuskUser('pemohon.suspend.pbi02.dusk@telkomuniversity.ac.id', User::ROLE_PEMOHON, [
            'name' => 'Pemohon Suspend SPK2',
            'nama_lengkap' => 'Pemohon Suspend SPK2',
            'nomor_induk' => '102022400212',
            'status_validasi_ktm' => 'Tervalidasi',
            'is_suspended' => false,
            'alasan_suspend' => null,
        ]);

        $kategori = 'No-Show / Ghosting (Melewati batas 3x24 jam)';
        $detailAlasan = 'Tidak menyerahkan sampel melewati batas waktu 3x24 jam.';

        try {
            $this->browse(function (Browser $browser) use ($laboran, $pemohon, $kategori, $detailAlasan) {
                $browser->logout();
                $browser->driver->manage()->deleteAllCookies();

                // 1. Laboran membuka halaman suspend & buka modal untuk pemohon target
                $browser->loginAs($laboran)
                    ->visit('/laboran/suspend?search=' . urlencode($pemohon->email))
                    ->waitFor("@row-pemohon-{$pemohon->id}", 15)
                    ->assertSeeIn("@status-badge-{$pemohon->id}", 'Aktif')
                    ->assertPresent("@btn-suspend-{$pemohon->id}");

                $this->jsClick($browser, "@btn-suspend-{$pemohon->id}");

                $browser->waitFor('@modal-tangguhkan', 10)
                    ->assertVisible('@modal-tangguhkan')
                    ->assertSeeIn('#modal-pemohon-info', $pemohon->nama_lengkap)
                    ->select('@select-kategori-pelanggaran', $kategori)
                    ->clear('@input-alasan-suspend')
                    ->type('@input-alasan-suspend', $detailAlasan);

                $this->jsClick($browser, '@btn-konfirmasi-suspend');

                $browser->waitFor('@suspend-status-alert', 15)
                    ->assertSeeIn('@suspend-status-alert', 'berhasil ditangguhkan')
                    ->waitFor("@row-pemohon-{$pemohon->id}", 15)
                    ->assertSeeIn("@status-badge-{$pemohon->id}", 'Ditangguhkan')
                    ->assertSeeIn("@row-pemohon-{$pemohon->id}", $detailAlasan)
                    ->assertPresent("@btn-unsuspend-{$pemohon->id}");

                $pemohon->refresh();
                $this->assertTrue($pemohon->is_suspended, 'Status is_suspended di database harus bernilai true.');
                $this->assertSame("[{$kategori}] {$detailAlasan}", $pemohon->alasan_suspend);

                // 2. Pemohon yang ditangguhkan melihat banner merah di /home dan ditolak di /pengajuan/buat
                $browser->logout();
                $browser->driver->manage()->deleteAllCookies();

                $browser->loginAs($pemohon)
                    ->visit('/home')
                    ->waitForText('Dashboard Layanan Pengujian', 15)
                    ->waitFor('@suspended-banner', 10)
                    ->assertVisible('@suspended-banner')
                    ->assertSeeIn('@suspended-banner', 'Akun Anda Sedang Ditangguhkan (Suspended)')
                    ->assertSeeIn('@suspended-banner', $detailAlasan);

                $browser->visit('/pengajuan/buat')
                    ->waitForText('Dashboard Layanan Pengujian', 15)
                    ->assertPathIs('/home')
                    ->assertSee($detailAlasan);
            });
        } finally {
            $pemohon->delete();
        }
    }

    /**
     * Skenario 3 (PBI-02 / SPK-2 End-to-End Unsuspend):
     * Laboran mencabut status suspend Pemohon, sehingga Pemohon bisa mengakses form pengajuan lagi.
     */
    public function testLaboranCanUnsuspendPemohonAndRestorePengajuanAccess(): void
    {
        $laboran = $this->getOrCreateDuskUser('laboran.pbi02.dusk@telkomuniversity.ac.id', User::ROLE_LABORAN, [
            'name' => 'Raka Pratama, S.T.',
            'nama_lengkap' => 'Raka Pratama, S.T.',
        ]);

        $pemohon = $this->getOrCreateDuskUser('pemohon.unsuspend.pbi02.dusk@telkomuniversity.ac.id', User::ROLE_PEMOHON, [
            'name' => 'Pemohon Unsuspend SPK2',
            'nama_lengkap' => 'Pemohon Unsuspend SPK2',
            'nomor_induk' => '102022400213',
            'status_validasi_ktm' => 'Tervalidasi',
            'is_suspended' => true,
            'alasan_suspend' => '[Sampel Berbahaya / Melanggar SOP] Sampel tidak sesuai SOP lab.',
        ]);

        try {
            $this->browse(function (Browser $browser) use ($laboran, $pemohon) {
                $browser->logout();
                $browser->driver->manage()->deleteAllCookies();

                // 1. Laboran mencabut suspend pemohon
                $browser->loginAs($laboran)
                    ->visit('/laboran/suspend?status=ditangguhkan&search=' . urlencode($pemohon->email))
                    ->waitFor("@row-pemohon-{$pemohon->id}", 15)
                    ->assertSeeIn("@status-badge-{$pemohon->id}", 'Ditangguhkan')
                    ->assertPresent("@btn-unsuspend-{$pemohon->id}");

                $browser->script("window.confirm = function() { return true; };");
                $this->jsClick($browser, "@btn-unsuspend-{$pemohon->id}");

                $browser->waitFor('@suspend-status-alert', 15)
                    ->assertSeeIn('@suspend-status-alert', 'berhasil dicabut');

                $pemohon->refresh();
                $this->assertFalse($pemohon->is_suspended, 'Status is_suspended harus kembali false setelah unsuspend.');
                $this->assertNull($pemohon->alasan_suspend, 'Kolom alasan_suspend harus dikosongkan.');

                $browser->visit('/laboran/suspend?status=aktif&search=' . urlencode($pemohon->email))
                    ->waitFor("@row-pemohon-{$pemohon->id}", 15)
                    ->assertSeeIn("@status-badge-{$pemohon->id}", 'Aktif')
                    ->assertPresent("@btn-suspend-{$pemohon->id}");

                // 2. Pemohon kembali dapat mengakses form pengajuan tanpa banner suspend
                $browser->logout();
                $browser->driver->manage()->deleteAllCookies();

                $browser->loginAs($pemohon)
                    ->visit('/home')
                    ->waitForText('Dashboard Layanan Pengujian', 15)
                    ->assertMissing('@suspended-banner');

                $browser->visit('/pengajuan/buat')
                    ->waitForText('Formulir Pengajuan Pengujian Sampel', 15)
                    ->assertPathIs('/pengajuan/buat');
            });
        } finally {
            $pemohon->delete();
        }
    }
}
