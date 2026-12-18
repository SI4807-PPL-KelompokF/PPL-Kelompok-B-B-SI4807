<?php

namespace Tests\Browser;

use App\Models\DiskusiTiket;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi17DiskusiDuskTest extends DuskTestCase
{
    private static function getOrCreateUser(string $email, string $name, string $role): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'nama_lengkap' => $name,
                'password' => Hash::make('Telyuji#2026'),
                'role' => $role,
            ]
        );
    }

    private static function getOrCreateTiket(User $pemohon): TiketPengujian
    {
        return TiketPengujian::updateOrCreate(
            ['nomor_tiket' => 'TLY-PBI17-DUSK-001'],
            [
                'user_id' => $pemohon->id,
                'nama_pemohon' => $pemohon->name,
                'nim_nip' => '1301220099',
                'fakultas' => 'Fakultas Informatika (FIF)',
                'nama_sampel' => 'Sampel Dusk PBI-17',
                'instrumen' => 'Spektrofotometer UV-Vis Terintegrasi',
                'laboratorium' => 'Lab Kimia Terpadu Telkom University',
                'status' => TiketPengujian::STATUS_MENUNGGU,
                'tanggal_uji' => '2026-11-28',
                'submitted_at' => now(),
                'barcode_token' => strtoupper(bin2hex(random_bytes(16))),
            ]
        );
    }

    /**
     * Skenario A: Pemohon membuka halaman detail tiket, mengirim pesan valid,
     * dan Laboran menerima notifikasi pada Bell Icon tanpa duplikasi.
     */
    public function testPemohonCanSendMessageAndTriggerLaboranNotification()
    {
        $pemohon = self::getOrCreateUser(
            'pemohon.pbi17.dusk@student.telkomuniversity.ac.id',
            'Pemohon PBI17 Dusk',
            User::ROLE_PEMOHON
        );
        $laboran = self::getOrCreateUser(
            'laboran.pbi17.dusk@student.telkomuniversity.ac.id',
            'Laboran PBI17 Dusk',
            User::ROLE_LABORAN
        );
        $tiket = self::getOrCreateTiket($pemohon);

        DiskusiTiket::where('tiket_pengujian_id', $tiket->id)->delete();
        DB::table('notifications')->where('notifiable_id', $laboran->id)->delete();
        DB::table('notifications')->where('notifiable_id', $pemohon->id)->delete();

        $this->browse(function (Browser $browser) use ($pemohon, $laboran, $tiket) {
            $browser->loginAs($pemohon)
                ->visit(route('pengajuan.show', $tiket->nomor_tiket))
                ->scrollIntoView('@section-diskusi-tiket')
                ->waitForText('Diskusi & Catatan Tiket')

                // Komponen diskusi & empty state tampil
                ->assertPresent('@section-diskusi-tiket')
                ->assertSee('Diskusi & Catatan Tiket')
                ->assertSee('Ruang komunikasi antara Pemohon dan Laboran')
                ->assertPresent('@diskusi-empty-state')
                ->assertSee('Belum ada pesan');

                // Kirim pesan valid
            $browser->scrollIntoView('@btn-kirim-diskusi')
                ->type('@input-diskusi-pesan', 'Halo, sampel sudah saya kirimkan ke lab.')
                ->press('@btn-kirim-diskusi')
                ->waitUntil("return document.querySelector('[dusk=\"alert-diskusi-sukses\"]') !== null;", 10);

            $browser->assertPresent('@alert-diskusi-sukses')
                ->assertScript(
                    "document.body.textContent.includes('Halo, sampel sudah saya kirimkan ke lab.')"
                )
                ->assertScript(
                    "document.body.textContent.includes(" . json_encode($pemohon->displayName()) . ")"
                )
                ->assertScript("document.body.textContent.includes('Pemohon')")
                ->assertScript("document.body.textContent.includes('WIB')")
                ->assertMissing('@diskusi-empty-state');

            // Verifikasi notifikasi Laboran muncul pada Bell Icon
            $browser->loginAs($laboran)
                ->visit(route('laboran.antrean.index'))
                ->waitFor('@notif-bell-btn')
                ->assertPresent('@notif-unread-badge')
                ->click('@notif-bell-btn')
                ->waitFor('@notif-dropdown')
                ->assertSee('Pesan Diskusi Baru pada ' . $tiket->nomor_tiket);
        });

        // Pastikan tepat 1 notifikasi diskusi_baru untuk laboran & 0 untuk pemohon
        $this->assertEquals(
            1,
            DB::table('notifications')
                ->where('notifiable_id', $laboran->id)
                ->where('data', 'like', '%diskusi_baru%')
                ->count()
        );
        $this->assertEquals(
            0,
            DB::table('notifications')
                ->where('notifiable_id', $pemohon->id)
                ->where('data', 'like', '%diskusi_baru%')
                ->count()
        );
    }

    /**
     * Skenario B: Laboran membuka antrean, menuju diskusi tiket, membalas pesan,
     * dan Pemohon melihat balasan serta menerima notifikasi.
     */
    public function testLaboranCanOpenFromAntreanReplyAndNotifyPemohon()
    {
        $pemohon = self::getOrCreateUser(
            'pemohon.pbi17.dusk@student.telkomuniversity.ac.id',
            'Pemohon PBI17 Dusk',
            User::ROLE_PEMOHON
        );
        $laboran = self::getOrCreateUser(
            'laboran.pbi17.dusk@student.telkomuniversity.ac.id',
            'Laboran PBI17 Dusk',
            User::ROLE_LABORAN
        );
        $tiket = self::getOrCreateTiket($pemohon);

        DiskusiTiket::where('tiket_pengujian_id', $tiket->id)->delete();
        DiskusiTiket::create([
            'tiket_pengujian_id' => $tiket->id,
            'user_id' => $pemohon->id,
            'pesan' => 'Kapan hasil pengujian selesai?',
            'waktu_kirim' => now(),
        ]);
        DB::table('notifications')->where('notifiable_id', $pemohon->id)->delete();

        $this->browse(function (Browser $browser) use ($pemohon, $laboran, $tiket) {
            // Laboran membuka antrean dan mengklik link diskusi tiket
    $browser->loginAs($laboran)
        ->visit(route('laboran.antrean.index'))
        ->waitForText($tiket->nomor_tiket)
        ->assertPresent('[dusk="btn-diskusi-' . $tiket->nomor_tiket . '"]')
        ->click('[dusk="btn-diskusi-' . $tiket->nomor_tiket . '"]')
        ->waitForText('Diskusi & Catatan Tiket')
        ->assertSee('Kapan hasil pengujian selesai?')
        ->assertSee($pemohon->displayName());

    // Laboran membalas
    $browser->scrollIntoView('@btn-kirim-diskusi')
        ->type('@input-diskusi-pesan', 'Estimasi 2 hari kerja, terima kasih.')
        ->press('@btn-kirim-diskusi')
        ->waitUntil("return document.querySelector('[dusk=\"alert-diskusi-sukses\"]') !== null;", 10);

            // Pemohon melihat balasan dan notifikasi Bell Icon
            $browser->loginAs($pemohon)
                ->visit(route('pengajuan.show', $tiket->nomor_tiket))
                ->scrollIntoView('@section-diskusi-tiket')
                ->waitForText('Diskusi & Catatan Tiket')
                ->assertSee('Kapan hasil pengujian selesai?')
                ->assertSee('Estimasi 2 hari kerja, terima kasih.')
                ->assertSee($laboran->displayName())
                ->assertPresent('@notif-unread-badge');

            $browser->driver->executeScript('window.scrollTo(0, 0);');
            $browser->pause(500);
            $browser->click('@notif-bell-btn');
            $browser->waitFor('@notif-dropdown')
                ->assertSee('Pesan Diskusi Baru pada ' . $tiket->nomor_tiket);
        });
    }

        /**
     * Skenario F: Laboran memulai diskusi dari halaman Hasil Uji
     * tanpa menunggu pesan pertama dari Pemohon.
     */
    public function testLaboranCanStartDiscussionFromHasilUjiWithoutPemohonMessage()
    {
        $pemohon = self::getOrCreateUser(
            'pemohon.pbi17.dusk@student.telkomuniversity.ac.id',
            'Pemohon PBI17 Dusk',
            User::ROLE_PEMOHON
        );

        $laboran = self::getOrCreateUser(
            'laboran.pbi17.dusk@student.telkomuniversity.ac.id',
            'Laboran PBI17 Dusk',
            User::ROLE_LABORAN
        );

        $tiket = self::getOrCreateTiket($pemohon);

        // Hasil Uji hanya menampilkan tiket Sedang Diuji atau Selesai.
        $tiket->update([
            'status' => TiketPengujian::STATUS_SEDANG_DIUJI,
        ]);

        // Pastikan belum ada pesan sebelumnya.
        DiskusiTiket::where('tiket_pengujian_id', $tiket->id)->delete();

        // Bersihkan notifikasi Pemohon untuk pengujian ini.
        DB::table('notifications')
            ->where('notifiable_id', $pemohon->id)
            ->delete();

        $pesanLaboran = 'Informasi awal dari Laboran mengenai jadwal pengujian.';
        $diskusiSelector = '[dusk="btn-diskusi-hasil-uji-' . $tiket->nomor_tiket . '"]';

        $this->browse(function (Browser $browser) use (
            $pemohon,
            $laboran,
            $tiket,
            $pesanLaboran,
            $diskusiSelector
        ) {

// Setelah itu, buka halaman Hasil Uji.
// Cek apakah Laboran bisa membuka detail tiket secara langsung.
    // Laboran membuka halaman Hasil Uji.
$browser->loginAs($laboran)
    ->visit('/laboran/pengujian')
    ->pause(1000);

// Klik tombol Diskusi Tiket.
$browser->waitFor($diskusiSelector, 10)
    ->click($diskusiSelector)
    ->waitForText('Diskusi & Catatan Tiket')
    ->scrollIntoView('@section-diskusi-tiket')
    ->assertPresent('@diskusi-empty-state')
    ->assertSee('Belum ada pesan');

            // Laboran mengirim pesan pertama.
           $browser->scrollIntoView('@input-diskusi-pesan')
                ->type('@input-diskusi-pesan', $pesanLaboran)
                ->scrollIntoView('@btn-kirim-diskusi')
                ->pause(700)
                ->press('@btn-kirim-diskusi')
                ->waitUntil(
                    "return document.querySelector('[dusk=\"alert-diskusi-sukses\"]') !== null;",
                    10
                )
                ->assertPresent('@alert-diskusi-sukses')
                ->assertScript(
                    "document.body.textContent.includes(" . json_encode($pesanLaboran) . ")"
                );

            // Pemohon menerima pesan dan notifikasi.
            $browser->loginAs($pemohon)
                ->visit(route('pengajuan.show', $tiket->nomor_tiket))
                ->scrollIntoView('@section-diskusi-tiket')
                ->waitForText($pesanLaboran)
                ->assertSee($laboran->displayName())
                ->assertSee($pesanLaboran)
                ->assertPresent('@notif-unread-badge');

            $browser->driver->executeScript('window.scrollTo(0, 0);');
            $browser->pause(500);
            $browser->click('@notif-bell-btn')
                ->waitFor('@notif-dropdown')
                ->assertSee('Pesan Diskusi Baru pada ' . $tiket->nomor_tiket);
        });

        // Pastikan pesan benar-benar tersimpan atas nama Laboran.
        $this->assertDatabaseHas('diskusi_tiket', [
            'tiket_pengujian_id' => $tiket->id,
            'user_id' => $laboran->id,
            'pesan' => $pesanLaboran,
        ]);

        // Pastikan Pemohon menerima tepat satu notifikasi.
        $this->assertEquals(
            1,
            DB::table('notifications')
                ->where('notifiable_id', $pemohon->id)
                ->where('data', 'like', '%diskusi_baru%')
                ->count()
        );
    }

    /**
     * Skenario C: Validasi pesan kosong menampilkan error.
     */
    public function testEmptyMessageShowsValidationError()
    {
        $pemohon = self::getOrCreateUser(
            'pemohon.pbi17.dusk@student.telkomuniversity.ac.id',
            'Pemohon PBI17 Dusk',
            User::ROLE_PEMOHON
        );
        $tiket = self::getOrCreateTiket($pemohon);
        DiskusiTiket::where('tiket_pengujian_id', $tiket->id)->delete();

        $this->browse(function (Browser $browser) use ($pemohon, $tiket) {
            $browser->loginAs($pemohon)
                ->visit(route('pengajuan.show', $tiket->nomor_tiket))
                ->scrollIntoView('@section-diskusi-tiket')
                ->waitForText('Diskusi & Catatan Tiket')
                ->scrollIntoView('@btn-kirim-diskusi')
                ->pause(200)
                ->press('@btn-kirim-diskusi')
                ->waitUntil("return document.querySelector('[dusk=\"error-diskusi-pesan\"]') !== null;", 10)
                ->scrollIntoView('@section-diskusi-tiket')
                ->assertPresent('@section-diskusi-tiket')
                ->assertPresent('@error-diskusi-pesan')
                ->assertScript(
                    "document.querySelector('[dusk=\"error-diskusi-pesan\"]').textContent.includes('Pesan tidak boleh kosong.')"
                );
        });
    }

    /**
     * Skenario D: Light Mode, Dark Mode, dan responsivitas mobile tanpa overflow horizontal.
     */
    public function testDarkModeAndMobileResponsiveness()
    {
        $pemohon = self::getOrCreateUser(
            'pemohon.pbi17.dusk@student.telkomuniversity.ac.id',
            'Pemohon PBI17 Dusk',
            User::ROLE_PEMOHON
        );
        $tiket = self::getOrCreateTiket($pemohon);

        $this->browse(function (Browser $browser) use ($pemohon, $tiket) {
            $browser->loginAs($pemohon)
                ->resize(1280, 800)
                ->visit(route('pengajuan.show', $tiket->nomor_tiket))
                ->scrollIntoView('@section-diskusi-tiket')
                ->waitForText('Diskusi & Catatan Tiket')
                ->assertPresent('@section-diskusi-tiket');

            $browser->driver->executeScript('window.scrollTo(0, 0);');
            $browser->pause(500);

            $browser->click('@theme-toggle')
                ->assertScript('document.documentElement.classList.contains("dark")')
                ->assertVisible('@section-diskusi-tiket')
                ->assertVisible('@input-diskusi-pesan')
                ->assertVisible('@btn-kirim-diskusi')

                // Kembalikan ke Light Mode
                ->click('@theme-toggle')
                ->assertScript('!document.documentElement.classList.contains("dark")')

                // Cek responsivitas mobile (375px) tidak overflow horizontal
                ->resize(375, 812)
                ->pause(200)
                ->assertScript('document.documentElement.scrollWidth <= window.innerWidth + 1')
                ->resize(1280, 800);
        });
    }

    /**
     * Skenario E: Keamanan - Pemohon tidak dapat mengakses tiket milik pemohon lain.
     */
    public function testPemohonCannotAccessOtherPemohonTicket()
    {
        $pemohon1 = self::getOrCreateUser(
            'pemohon.pbi17.dusk@student.telkomuniversity.ac.id',
            'Pemohon PBI17 Dusk',
            User::ROLE_PEMOHON
        );
        $pemohon2 = self::getOrCreateUser(
            'pemohon2.pbi17.dusk@student.telkomuniversity.ac.id',
            'Pemohon2 PBI17 Dusk',
            User::ROLE_PEMOHON
        );
        $tiket = self::getOrCreateTiket($pemohon1);

        $this->browse(function (Browser $browser) use ($pemohon2, $tiket) {
            $browser->loginAs($pemohon2)
                ->visit(route('pengajuan.show', $tiket->nomor_tiket))
                ->assertSee('403');
        });
    }
}
