<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi02SuspendAkunDuskTest extends DuskTestCase
{
    private function upsertUser(string $email, string $role, array $attributes = []): User
    {
        if (!empty($attributes['nomor_induk'])) {
            User::where('nomor_induk', $attributes['nomor_induk'])
                ->where('email', '!=', $email)
                ->update(['nomor_induk' => null]);
        }

        return User::updateOrCreate(
            ['email' => $email],
            array_merge([
                'name' => ucfirst($role) . ' QA PBI-02',
                'nama_lengkap' => ucfirst($role) . ' QA PBI-02',
                'password' => Hash::make('Telyuji#2026'),
                'role' => $role,
                'is_suspended' => false,
                'alasan_suspend' => null,
            ], $attributes)
        );
    }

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
     * Skenario 1 (SPK-32 / PBI-02 Validasi Alasan Wajib):
     * Laboran membuka modal suspend, memeriksa atribut required, mencoba kirim alasan
     * kosong/terlalu pendek (< 5 karakter), melihat banner error, lalu menekan Escape untuk menutup modal.
     */
    public function testLaboranModalSuspendEnforcesMandatoryReasonAndValidation(): void
    {
        $laboran = $this->upsertUser('laboran.qa.pbi02.dusk@telkomuniversity.ac.id', User::ROLE_LABORAN, [
            'name' => 'Raka QA Suspend',
            'nama_lengkap' => 'Raka QA Suspend',
        ]);

        $pemohon = $this->upsertUser('pemohon.validasi.pbi02.dusk@student.telkomuniversity.ac.id', User::ROLE_PEMOHON, [
            'name' => 'Nadia Validasi PBI-02',
            'nama_lengkap' => 'Nadia Validasi PBI-02',
            'nomor_induk' => '102022400611',
            'status_validasi_ktm' => 'Tervalidasi',
            'is_suspended' => false,
            'alasan_suspend' => null,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($laboran, $pemohon) {
                $browser->driver->manage()->deleteAllCookies();

                $browser->loginAs($laboran)
                    ->visit('/laboran/suspend?search=' . urlencode($pemohon->email))
                    ->waitFor("@row-pemohon-{$pemohon->id}", 15)
                    ->assertSeeIn("@status-badge-{$pemohon->id}", 'Aktif');

                $this->jsClick($browser, "@btn-suspend-{$pemohon->id}");

                $browser->waitFor('@modal-tangguhkan', 10)
                    ->assertVisible('@modal-tangguhkan')
                    ->assertAttribute('@input-alasan-suspend', 'required', 'true')
                    ->assertAttribute('@input-alasan-suspend', 'minlength', '5')
                    ->assertSeeIn('#modal-pemohon-info', $pemohon->nama_lengkap);

                // Alasan kosong ditahan oleh validasi HTML5 browser
                $this->jsClick($browser, '@btn-konfirmasi-suspend');
                $browser->pause(200)
                    ->assertVisible('@modal-tangguhkan');

                // Uji tombol Escape menutup modal lalu buka ulang untuk validasi panjang minimal
                $browser->keys('@input-alasan-suspend', '{escape}')
                    ->waitUntilMissing('@modal-tangguhkan', 10);

                $this->jsClick($browser, "@btn-suspend-{$pemohon->id}");
                $browser->waitFor('@modal-tangguhkan', 10)
                    ->select('@select-kategori-pelanggaran', 'Sampel Berbahaya / Melanggar SOP')
                    ->clear('@input-alasan-suspend')
                    ->type('@input-alasan-suspend', 'abc');

                // Browser (minlength="5") menahan input kurang dari 5 karakter sebelum form dikirim
                $this->jsClick($browser, '@btn-konfirmasi-suspend');
                $browser->pause(200)
                    ->assertVisible('@modal-tangguhkan');

                // Jika validasi browser dilewati, validasi server-side tetap menolak alasan < 5 karakter
                $browser->script("document.getElementById('form-suspend').setAttribute('novalidate', 'novalidate');");
                $this->jsClick($browser, '@btn-konfirmasi-suspend');

                $browser->waitFor('@suspend-error-banner', 15)
                    ->assertVisible('@suspend-error-banner');

                $pemohon->refresh();
                $this->assertFalse($pemohon->is_suspended, 'Akun tidak boleh ditangguhkan jika alasan kurang dari 5 karakter.');
                $this->assertNull($pemohon->alasan_suspend);
            });
        } finally {
            $pemohon->delete();
        }
    }

    /**
     * Skenario 2 (SPK-32 / PBI-02 End-to-End Suspend -> Blokir -> Unsuspend -> Pulih):
     * Laboran menangguhkan akun Pemohon, Pemohon diblokir saat membuka /pengajuan/buat
     * dan melihat banner alasan di /home, lalu Laboran mencabut suspend sehingga akses pengajuan pulih kembali.
     */
    public function testEndToEndSuspendBlocksSubmissionAndUnsuspendRestoresAccess(): void
    {
        $laboran = $this->upsertUser('laboran.qa.pbi02.dusk@telkomuniversity.ac.id', User::ROLE_LABORAN, [
            'name' => 'Raka QA Suspend',
            'nama_lengkap' => 'Raka QA Suspend',
        ]);

        $pemohon = $this->upsertUser('pemohon.e2e.pbi02.dusk@student.telkomuniversity.ac.id', User::ROLE_PEMOHON, [
            'name' => 'Dimas Pemohon QA PBI-02',
            'nama_lengkap' => 'Dimas Pemohon QA PBI-02',
            'nomor_induk' => '102022400612',
            'status_validasi_ktm' => 'Tervalidasi',
            'is_suspended' => false,
            'alasan_suspend' => null,
        ]);

        $kategori = 'No-Show / Ghosting (Melewati batas 3x24 jam)';
        $alasan = 'Tidak mengantarkan spesimen fisik hingga batas waktu 3x24 jam berakhir.';

        try {
            $this->browse(function (Browser $browser) use ($laboran, $pemohon, $kategori, $alasan) {
                $browser->driver->manage()->deleteAllCookies();

                // 1. Laboran menangguhkan akun Pemohon pada halaman Kelola Sanksi & Suspend
                $browser->loginAs($laboran)
                    ->visit('/laboran/suspend?search=' . urlencode($pemohon->email))
                    ->waitFor("@row-pemohon-{$pemohon->id}", 15)
                    ->assertSeeIn("@status-badge-{$pemohon->id}", 'Aktif');

                $this->jsClick($browser, "@btn-suspend-{$pemohon->id}");
                $browser->waitFor('@modal-tangguhkan', 10)
                    ->select('@select-kategori-pelanggaran', $kategori)
                    ->clear('@input-alasan-suspend')
                    ->type('@input-alasan-suspend', $alasan);

                $this->jsClick($browser, '@btn-konfirmasi-suspend');

                $browser->waitFor('@suspend-status-alert', 15)
                    ->assertSeeIn('@suspend-status-alert', 'berhasil ditangguhkan')
                    ->waitFor("@row-pemohon-{$pemohon->id}", 15)
                    ->assertSeeIn("@status-badge-{$pemohon->id}", 'Ditangguhkan')
                    ->assertPresent("@btn-unsuspend-{$pemohon->id}");

                $pemohon->refresh();
                $this->assertTrue($pemohon->is_suspended);
                $this->assertSame("[{$kategori}] {$alasan}", $pemohon->alasan_suspend);

                // 2. Pemohon melihat banner alasan di /home (Light & Dark Mode) dan diblokir di /pengajuan/buat
                $browser->driver->manage()->deleteAllCookies();
                $browser->loginAs($pemohon)
                    ->visit('/home')
                    ->waitForText('Dashboard Layanan Pengujian', 15)
                    ->waitFor('@suspended-banner', 10)
                    ->assertVisible('@suspended-banner')
                    ->assertSeeIn('@suspended-banner', $alasan);

                $browser->click('@theme-toggle')->pause(150);
                $isDark = $browser->script("return document.documentElement.classList.contains('dark');")[0] ?? false;
                $this->assertTrue($isDark, 'Dark mode harus aktif saat tombol tema diklik pada /home.');
                $browser->assertVisible('@suspended-banner')
                    ->click('@theme-toggle')
                    ->pause(150);

                $browser->visit('/pengajuan/buat')
                    ->waitForText('Dashboard Layanan Pengujian', 15)
                    ->assertPathIs('/home')
                    ->assertSee($alasan);

                // 3. Laboran mencabut sanksi suspend dari daftar Ditangguhkan
                $browser->driver->manage()->deleteAllCookies();
                $browser->loginAs($laboran)
                    ->visit('/laboran/suspend?status=ditangguhkan&search=' . urlencode($pemohon->email))
                    ->waitFor("@row-pemohon-{$pemohon->id}", 15)
                    ->assertSeeIn("@status-badge-{$pemohon->id}", 'Ditangguhkan');

                $browser->script("window.confirm = function() { return true; };");
                $this->jsClick($browser, "@btn-unsuspend-{$pemohon->id}");

                $browser->waitFor('@suspend-status-alert', 15)
                    ->assertSeeIn('@suspend-status-alert', 'berhasil dicabut');

                $pemohon->refresh();
                $this->assertFalse($pemohon->is_suspended);
                $this->assertNull($pemohon->alasan_suspend);

                // 4. Pemohon kini bersih dari banner suspend dan kembali dapat membuka form /pengajuan/buat
                $browser->driver->manage()->deleteAllCookies();
                $browser->loginAs($pemohon)
                    ->visit('/home')
                    ->waitForText('Dashboard Layanan Pengujian', 15)
                    ->assertMissing('@suspended-banner')
                    ->visit('/pengajuan/buat')
                    ->waitForText('Formulir Pengajuan Pengujian Sampel', 15)
                    ->assertPathIs('/pengajuan/buat');
            });
        } finally {
            $pemohon->delete();
        }
    }
}
