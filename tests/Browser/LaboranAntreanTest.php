<?php

namespace Tests\Browser;

use App\Models\AuditTrail;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class LaboranAntreanTest extends DuskTestCase
{
    /**
     * Pengujian Dusk PBI-10 (UC-10):
     * Laboran memvalidasi penerimaan sampel fisik,
     * memproses sampel menggunakan mesin, dan
     * memastikan setiap perubahan tercatat di Audit Trail.
     */
    public function testLaboranCanValidateAndUpdateQueueStatus(): void
    {
        // 1. Membuat atau mengambil akun Laboran untuk pengujian
        $laboran = User::firstOrCreate(
            [
                'email' => 'laboran@telkomuniversity.ac.id',
            ],
            [
                'name' => 'Laboran Testing',
                'password' => bcrypt('password'),
                'role' => User::ROLE_LABORAN,
            ]
        );

        // 2. Membuat atau memperbarui data tiket pengujian
        $tiket = TiketPengujian::updateOrCreate(
            ['nomor_tiket' => 'TLY-TEST-PBI10-0001'],
            [
                'nama_pemohon' => 'Pengguna Testing',
                'nim_nip' => '102022400131',
                'fakultas' => 'Fakultas Informatika',
                'prodi' => 'Sistem Informasi',
                'nama_sampel' => 'Sampel Pengujian Otomatis',
                'deskripsi_sampel' => 'Data untuk pengujian Dusk PBI-10',
                'tujuan_pengujian' => 'Pengujian validasi antrean',
                'jenis_sampel' => 'fisik',
                'instrumen' => 'Mesin Uji Otomatis',
                'laboratorium' => 'Laboratorium Pengujian',
                'status' => TiketPengujian::STATUS_MENUNGGU,
                'tanggal_uji' => now()->toDateString(),
                'submitted_at' => now(),
            ]
        );

        try {
            $this->browse(function (Browser $browser) use ($laboran, $tiket) {

                // 3. Login sebagai Laboran dan membuka halaman antrean
                $browser->loginAs($laboran)
                    ->visit('/laboran/antrean')
                    ->waitForText('Antrean Pengujian', 15)
                    ->assertPathIs('/laboran/antrean')
                    ->assertSee($tiket->nomor_tiket)
                    ->assertSee('Menunggu Verifikasi');

                // 4. Menguji penerimaan sampel fisik
                $urlTerima = route(
                    'laboran.antrean.terima-fisik',
                    $tiket->nomor_tiket
                );

                $browser->script("
                    document.querySelector(
                        'form[action=\"{$urlTerima}\"] button[type=\"submit\"]'
                    ).click();
                ");

                $browser->waitForText('Sampel berhasil diterima', 10)
                    ->assertSee('Dalam Antrean');

                // Memastikan status tiket berubah
                $tiket->refresh();

                $this->assertSame(
                    TiketPengujian::STATUS_DALAM_ANTREAN,
                    $tiket->status,
                    'FAIL: Status tiket tidak berubah menjadi Dalam Antrean.'
                );

                // 5. Menguji proses pengujian menggunakan mesin
                $urlProses = route(
                    'laboran.antrean.proses-mesin',
                    $tiket->nomor_tiket
                );

                $browser->script("
                    document.querySelector(
                        'form[action=\"{$urlProses}\"] button[type=\"submit\"]'
                    ).click();
                ");

                $browser->waitForText('Sedang Diuji', 10)
                    ->assertSee('Sedang Diuji');

                // Memastikan status tiket berubah
                $tiket->refresh();

                $this->assertSame(
                    TiketPengujian::STATUS_SEDANG_DIUJI,
                    $tiket->status,
                    'FAIL: Status tiket tidak berubah menjadi Sedang Diuji.'
                );
            });

            // 6. Memastikan Audit Trail penerimaan sampel tercatat
            $this->assertDatabaseHas('audit_trails', [
                'tiket_pengujian_id' => $tiket->id,
                'aksi' => 'TERIMA_FISIK',
                'berkas_lama' => TiketPengujian::STATUS_MENUNGGU,
                'berkas_baru' => TiketPengujian::STATUS_DALAM_ANTREAN,
            ]);

            // 7. Memastikan Audit Trail proses mesin tercatat
            $this->assertDatabaseHas('audit_trails', [
                'tiket_pengujian_id' => $tiket->id,
                'aksi' => 'PROSES_MESIN',
                'berkas_lama' => TiketPengujian::STATUS_DALAM_ANTREAN,
                'berkas_baru' => TiketPengujian::STATUS_SEDANG_DIUJI,
            ]);

        } finally {

            // 8. Membersihkan data khusus pengujian
            AuditTrail::where(
                'tiket_pengujian_id',
                $tiket->id
            )->delete();

            $tiket->delete();
        }
    }

    /**
     * Pengujian Dusk SPK-11:
     * Laboran menugaskan PIC via dropdown & tombol Ambil Tugas,
     * menyaring daftar menggunakan filter "Tugas Saya Saja",
     * serta memastikan elemen tetap tampil baik di Light dan Dark Mode.
     */
    public function testLaboranCanAssignPicAndFilterTugasSaya(): void
    {
        $laboranUtama = User::updateOrCreate(
            ['email' => 'galuh.spk11.dusk@telkomuniversity.ac.id'],
            [
                'name' => 'Galuh Dusk PIC',
                'nama_lengkap' => 'Galuh Dusk PIC',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_LABORAN,
            ]
        );

        $laboranKedua = User::updateOrCreate(
            ['email' => 'rekan.spk11.dusk@telkomuniversity.ac.id'],
            [
                'name' => 'Rekan Dusk PIC',
                'nama_lengkap' => 'Rekan Dusk PIC',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_LABORAN,
            ]
        );

        $tiketSaya = TiketPengujian::updateOrCreate(
            ['nomor_tiket' => 'TLY-TEST-SPK11-0001'],
            [
                'laboran_in_charge' => null,
                'nama_pemohon' => 'Pemohon SPK-11 Satu',
                'nim_nip' => '102022400901',
                'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
                'prodi' => 'S1 Sistem Informasi',
                'nama_sampel' => 'Sampel Dusk PIC Utama',
                'deskripsi_sampel' => 'Pengujian penugasan PIC via Dusk',
                'tujuan_pengujian' => 'Validasi dropdown PIC',
                'jenis_sampel' => 'fisik',
                'instrumen' => 'Spektrofotometer UV-Vis',
                'laboratorium' => 'Lab Material Maju',
                'status' => TiketPengujian::STATUS_DALAM_ANTREAN,
                'tanggal_uji' => now()->toDateString(),
                'submitted_at' => now(),
            ]
        );

        $tiketLain = TiketPengujian::updateOrCreate(
            ['nomor_tiket' => 'TLY-TEST-SPK11-0002'],
            [
                'laboran_in_charge' => $laboranKedua->id,
                'nama_pemohon' => 'Pemohon SPK-11 Dua',
                'nim_nip' => '102022400902',
                'fakultas' => 'Fakultas Informatika (FIF)',
                'prodi' => 'S1 Informatika',
                'nama_sampel' => 'Sampel Dusk PIC Rekan',
                'deskripsi_sampel' => 'Pengujian filter Tugas Saya Saja via Dusk',
                'tujuan_pengujian' => 'Validasi filter tugas_saya=1',
                'jenis_sampel' => 'fisik',
                'instrumen' => 'GC-MS Analyzer',
                'laboratorium' => 'Lab Kimia Analisis',
                'status' => TiketPengujian::STATUS_MENUNGGU,
                'tanggal_uji' => now()->toDateString(),
                'submitted_at' => now(),
            ]
        );

        try {
            $this->browse(function (Browser $browser) use ($laboranUtama, $laboranKedua, $tiketSaya, $tiketLain) {
                $browser->driver->manage()->deleteAllCookies();
                $browser->loginAs($laboranUtama)
                    ->visit('/laboran/antrean')
                    ->waitForText('Antrean Pengujian', 15)
                    ->assertPathIs('/laboran/antrean')
                    ->assertSee($tiketSaya->nomor_tiket)
                    ->assertSee($tiketLain->nomor_tiket)
                    ->assertSeeIn("@pic-badge-{$tiketSaya->nomor_tiket}", 'Belum ditugaskan');

                // 1. Tugaskan ke laboranKedua lewat dropdown PIC (onchange submit)
                $browser->select("@select-pic-{$tiketSaya->nomor_tiket}", (string) $laboranKedua->id)
                    ->waitFor('@antrean-status-alert', 15)
                    ->assertSeeIn("@antrean-status-alert", $laboranKedua->displayName())
                    ->assertSeeIn("@pic-badge-{$tiketSaya->nomor_tiket}", $laboranKedua->displayName());

                $this->assertSame((int) $laboranKedua->id, (int) $tiketSaya->fresh()->laboran_in_charge);

                // 2. Ambil alih tugas ke diri sendiri menggunakan tombol Ambil Tugas
                $browser->waitFor("@btn-ambil-tugas-{$tiketSaya->nomor_tiket}", 10)
                    ->script("document.querySelector('[dusk=\"btn-ambil-tugas-{$tiketSaya->nomor_tiket}\"]').scrollIntoView({behavior: 'instant', block: 'center'});");
                $browser->pause(150)
                    ->click("@btn-ambil-tugas-{$tiketSaya->nomor_tiket}")
                    ->waitFor('@antrean-status-alert', 15)
                    ->assertSeeIn("@pic-badge-{$tiketSaya->nomor_tiket}", '(Saya)');

                $this->assertSame((int) $laboranUtama->id, (int) $tiketSaya->fresh()->laboran_in_charge);
                $this->assertDatabaseHas('audit_trails', [
                    'tiket_pengujian_id' => $tiketSaya->id,
                    'aksi' => 'TUGASKAN_PIC',
                ]);

                // 3. Aktifkan filter "Tugas Saya Saja"
                $browser->script("document.querySelector('[dusk=\"filter-tugas-saya\"]').scrollIntoView({behavior: 'instant', block: 'center'});");
                $browser->pause(150)
                    ->click('@filter-tugas-saya')
                    ->waitFor('@banner-tugas-saya', 15)
                    ->assertQueryStringHas('tugas_saya', '1')
                    ->assertSee($tiketSaya->nomor_tiket)
                    ->assertDontSee($tiketLain->nomor_tiket);

                // 4. Uji kompatibilitas Dark Mode dan kembalikan ke Light Mode
                $browser->script("window.scrollTo({top: 0, behavior: 'instant'});");
                $browser->pause(150)
                    ->click('@theme-toggle')
                    ->pause(150);
                $isDark = $browser->script("return document.documentElement.classList.contains('dark');")[0] ?? false;
                $this->assertTrue($isDark, 'Dark mode harus aktif saat tombol tema diklik.');
                $browser->assertVisible('@table-antrean')
                    ->assertVisible("@select-pic-{$tiketSaya->nomor_tiket}")
                    ->assertVisible('@filter-tugas-saya')
                    ->click('@theme-toggle')
                    ->pause(150);

                // 5. Nonaktifkan filter dan pastikan seluruh tiket kembali muncul
                $browser->script("document.querySelector('[dusk=\"filter-tugas-saya\"]').scrollIntoView({behavior: 'instant', block: 'center'});");
                $browser->pause(150)
                    ->click('@filter-tugas-saya')
                    ->waitUntilMissing('@banner-tugas-saya', 15)
                    ->assertSee($tiketSaya->nomor_tiket)
                    ->assertSee($tiketLain->nomor_tiket);
            });
        } finally {
            AuditTrail::whereIn('tiket_pengujian_id', [$tiketSaya->id, $tiketLain->id])->delete();
            $tiketSaya->delete();
            $tiketLain->delete();
        }
    }

    /**
     * Pengujian Dusk SPK-12:
     * Laboran menolak pengajuan sampel dengan alasan wajib isi melalui modal,
     * status berubah menjadi Ditolak, AuditTrail tercatat, dan Pemohon melihat
     * alasan penolakan pada halaman /home serta detail tiket di Light & Dark Mode.
     */
    public function testLaboranCanRejectSampleWithReasonAndPemohonSeesReasonOnHome(): void
    {
        $laboran = User::updateOrCreate(
            ['email' => 'galuh.spk12.dusk@telkomuniversity.ac.id'],
            [
                'name' => 'Galuh Dusk Rejector',
                'nama_lengkap' => 'Galuh Dusk Rejector',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_LABORAN,
            ]
        );

        $pemohon = User::updateOrCreate(
            ['email' => 'pemohon.spk12.dusk@student.telkomuniversity.ac.id'],
            [
                'name' => 'Pemohon Dusk SPK-12',
                'nama_lengkap' => 'Pemohon Dusk SPK-12',
                'nomor_induk' => '102022400912',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_PEMOHON,
            ]
        );

        $tiket = TiketPengujian::updateOrCreate(
            ['nomor_tiket' => 'TLY-TEST-SPK12-0001'],
            [
                'user_id' => $pemohon->id,
                'nama_pemohon' => $pemohon->displayName(),
                'nim_nip' => $pemohon->nomor_induk,
                'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
                'prodi' => 'S1 Sistem Informasi',
                'nama_sampel' => 'Sampel Dusk Penolakan SPK-12',
                'deskripsi_sampel' => 'Pengujian alur penolakan sampel dan alasan wajib isi via Dusk',
                'tujuan_pengujian' => 'Validasi penolakan sampel SPK-12',
                'jenis_sampel' => 'fisik',
                'instrumen' => 'Spektrofotometer UV-Vis',
                'laboratorium' => 'Lab Material Maju',
                'status' => TiketPengujian::STATUS_MENUNGGU,
                'alasan_penolakan' => null,
                'rejected_at' => null,
                'tanggal_uji' => now()->toDateString(),
                'submitted_at' => now(),
            ]
        );

        $alasan = 'Vial sampel retak dan label identitas sampel tidak terbaca.';

        try {
            $this->browse(function (Browser $browser) use ($laboran, $pemohon, $tiket, $alasan) {
                $browser->driver->manage()->deleteAllCookies();

                // 1. Login sebagai Laboran dan buka antrean
                $browser->loginAs($laboran)
                    ->visit('/laboran/antrean')
                    ->waitForText('Antrean Pengujian', 15)
                    ->assertPathIs('/laboran/antrean')
                    ->assertSee($tiket->nomor_tiket)
                    ->assertPresent("@btn-tolak-{$tiket->nomor_tiket}");

                // 2. Buka modal penolakan dan verifikasi alasan wajib diisi
                $browser->script("document.querySelector('[dusk=\"btn-tolak-{$tiket->nomor_tiket}\"]').scrollIntoView({behavior: 'instant', block: 'center'});");
                $browser->pause(150)
                    ->click("@btn-tolak-{$tiket->nomor_tiket}")
                    ->waitFor('@modal-tolak-sampel', 10)
                    ->assertVisible('@modal-tolak-sampel')
                    ->assertVisible('@input-alasan-penolakan')
                    ->assertAttribute('@input-alasan-penolakan', 'required', 'true');

                // Coba submit dengan spasi kosong -> ditahan validasi klien dan status tetap Menunggu Verifikasi
                $browser->type('@input-alasan-penolakan', '   ')
                    ->click('@btn-konfirmasi-tolak')
                    ->pause(200)
                    ->assertVisible('@modal-tolak-sampel');

                $this->assertSame(TiketPengujian::STATUS_MENUNGGU, $tiket->fresh()->status);

                // 3. Tutup modal, aktifkan Dark Mode, lalu buka kembali modal untuk memastikan tampil baik di Dark Mode
                $browser->click('@btn-batal-tolak')
                    ->waitUntilMissing('@modal-tolak-sampel', 10)
                    ->script("window.scrollTo({top: 0, behavior: 'instant'});");
                $browser->pause(150)
                    ->click('@theme-toggle')
                    ->pause(150);
                $isDark = $browser->script("return document.documentElement.classList.contains('dark');")[0] ?? false;
                $this->assertTrue($isDark, 'Dark mode harus aktif saat tombol tema diklik.');

                $browser->script("document.querySelector('[dusk=\"btn-tolak-{$tiket->nomor_tiket}\"]').scrollIntoView({behavior: 'instant', block: 'center'});");
                $browser->pause(150)
                    ->click("@btn-tolak-{$tiket->nomor_tiket}")
                    ->waitFor('@modal-tolak-sampel', 10)
                    ->assertVisible('@modal-tolak-sampel');

                // 4. Isi alasan valid lalu konfirmasi penolakan (dalam Dark Mode), lalu kembalikan ke Light Mode
                $browser->clear('@input-alasan-penolakan')
                    ->type('@input-alasan-penolakan', $alasan)
                    ->click('@btn-konfirmasi-tolak')
                    ->waitFor('@antrean-status-alert', 15)
                    ->assertSeeIn('@antrean-status-alert', "Pengajuan tiket {$tiket->nomor_tiket} berhasil ditolak.")
                    ->assertMissing("@row-antrean-{$tiket->nomor_tiket}");

                $browser->script("window.scrollTo({top: 0, behavior: 'instant'});");
                $browser->pause(150)
                    ->click('@theme-toggle')
                    ->pause(150);

                $tiket->refresh();
                $this->assertSame(TiketPengujian::STATUS_DITOLAK, $tiket->status);
                $this->assertSame($alasan, $tiket->alasan_penolakan);
                $this->assertNotNull($tiket->rejected_at);

                $this->assertDatabaseHas('audit_trails', [
                    'tiket_pengujian_id' => $tiket->id,
                    'aksi' => AuditTrail::AKSI_TOLAK_SAMPEL,
                    'status_lama' => TiketPengujian::STATUS_MENUNGGU,
                    'status_baru' => TiketPengujian::STATUS_DITOLAK,
                ]);

                // 5. Login sebagai Pemohon dan verifikasi alasan penolakan tampil di /home (Light & Dark Mode)
                $browser->driver->manage()->deleteAllCookies();

                $browser->loginAs($pemohon)
                    ->visit('/home')
                    ->waitForText('Daftar Pengujian Sampel', 15)
                    ->assertPresent("@row-tiket-{$tiket->nomor_tiket}")
                    ->assertSeeIn("@row-tiket-{$tiket->nomor_tiket}", 'Ditolak')
                    ->assertVisible("@alasan-penolakan-{$tiket->nomor_tiket}")
                    ->assertSeeIn("@alasan-penolakan-{$tiket->nomor_tiket}", $alasan)
                    ->assertDisabled("@download-lhu-disabled-{$tiket->nomor_tiket}");

                $browser->click('@theme-toggle')
                    ->pause(150);
                $isPemohonDark = $browser->script("return document.documentElement.classList.contains('dark');")[0] ?? false;
                $this->assertTrue($isPemohonDark, 'Dark mode pada halaman /home Pemohon harus aktif.');
                $browser->assertVisible("@alasan-penolakan-{$tiket->nomor_tiket}")
                    ->click('@theme-toggle')
                    ->pause(150);

                // 6. Halaman detail tiket Pemohon juga menampilkan banner penolakan dan alasannya
                $browser->visit('/pengajuan/' . $tiket->nomor_tiket)
                    ->waitForText('Pengajuan Spesimen Ditolak oleh Laboran', 15)
                    ->assertSee($alasan);
            });
        } finally {
            $pemohon->notifications()->delete();
            AuditTrail::where('tiket_pengujian_id', $tiket->id)->delete();
            $tiket->delete();
        }
    }

    /**
     * Pengujian Dusk SPK-32 (Perluasan PBI-11 & PBI-12):
     * Laboran melepas penugasan PIC hingga muncul empty state filter "Tugas Saya Saja",
     * lalu menolak tiket berstatus Dalam Antrean memakai tombol alasan cepat (preset)
     * dan memverifikasi alasan penolakan tampil pada /home Pemohon.
     */
    public function testLaboranCanClearPicEmptyTugasSayaAndRejectDalamAntreanViaPreset(): void
    {
        $laboranUtama = User::updateOrCreate(
            ['email' => 'galuh.spk32.qa@telkomuniversity.ac.id'],
            [
                'name' => 'Galuh QA Antrean',
                'nama_lengkap' => 'Galuh QA Antrean',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_LABORAN,
            ]
        );

        $pemohon = User::updateOrCreate(
            ['email' => 'pemohon.spk32.qa@student.telkomuniversity.ac.id'],
            [
                'name' => 'Pemohon QA Antrean SPK32',
                'nama_lengkap' => 'Pemohon QA Antrean SPK32',
                'nomor_induk' => '102022400932',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_PEMOHON,
            ]
        );

        $tiket = TiketPengujian::updateOrCreate(
            ['nomor_tiket' => 'TLY-QA-SPK32-0001'],
            [
                'user_id' => $pemohon->id,
                'laboran_in_charge' => $laboranUtama->id,
                'nama_pemohon' => $pemohon->displayName(),
                'nim_nip' => $pemohon->nomor_induk,
                'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
                'prodi' => 'S1 Sistem Informasi',
                'nama_sampel' => 'Sampel Uji QA PBI-11/12',
                'deskripsi_sampel' => 'Perluasan pengujian lepas PIC & penolakan dari Dalam Antrean',
                'tujuan_pengujian' => 'QA otomatis alur PBI-11 dan PBI-12',
                'jenis_sampel' => 'fisik',
                'instrumen' => 'Spektrofotometer UV-Vis',
                'laboratorium' => 'Lab Material Maju',
                'status' => TiketPengujian::STATUS_DALAM_ANTREAN,
                'received_at' => now()->subMinutes(15),
                'alasan_penolakan' => null,
                'rejected_at' => null,
                'tanggal_uji' => now()->toDateString(),
                'submitted_at' => now()->subHour(),
            ]
        );

        $presetAlasan = 'Wadah sampel rusak atau bocor saat diterima di meja laboratorium.';

        try {
            $this->browse(function (Browser $browser) use ($laboranUtama, $pemohon, $tiket, $presetAlasan) {
                $browser->driver->manage()->deleteAllCookies();

                // 1. Buka filter Tugas Saya Saja, lihat tiket tertugas, lalu kosongkan PIC -> tampil empty state
                $browser->loginAs($laboranUtama)
                    ->visit('/laboran/antrean?tugas_saya=1')
                    ->waitForText('Antrean Pengujian', 15)
                    ->waitFor('@banner-tugas-saya', 10)
                    ->assertSee($tiket->nomor_tiket)
                    ->assertSeeIn("@pic-badge-{$tiket->nomor_tiket}", '(Saya)');

                $browser->select("@select-pic-{$tiket->nomor_tiket}", '')
                    ->waitFor('@antrean-status-alert', 15)
                    ->assertSee('Belum ada tiket aktif yang ditugaskan kepada Anda.');

                $this->assertNull($tiket->fresh()->laboran_in_charge);

                // 2. Kembali ke semua antrean & buka modal penolakan pada tiket berstatus Dalam Antrean
                $browser->visit('/laboran/antrean?status=antrean')
                    ->waitFor("@row-antrean-{$tiket->nomor_tiket}", 15)
                    ->assertPresent("@btn-tolak-{$tiket->nomor_tiket}");

                $browser->script("document.querySelector('[dusk=\"btn-tolak-{$tiket->nomor_tiket}\"]').scrollIntoView({behavior: 'instant', block: 'center'});");
                $browser->pause(150)
                    ->click("@btn-tolak-{$tiket->nomor_tiket}")
                    ->waitFor('@modal-tolak-sampel', 10)
                    ->assertVisible('@modal-tolak-sampel');

                // Pilih preset alasan pertama via JS/click & verifikasi terisi ke textarea
                $browser->script("document.querySelector('[data-reject-preset=\"{$presetAlasan}\"]').click();");
                $browser->pause(100)
                    ->assertValue('@input-alasan-penolakan', $presetAlasan)
                    ->click('@btn-konfirmasi-tolak')
                    ->waitFor('@antrean-status-alert', 15)
                    ->assertSeeIn('@antrean-status-alert', "Pengajuan tiket {$tiket->nomor_tiket} berhasil ditolak.")
                    ->assertMissing("@row-antrean-{$tiket->nomor_tiket}");

                $tiket->refresh();
                $this->assertSame(TiketPengujian::STATUS_DITOLAK, $tiket->status);
                $this->assertSame($presetAlasan, $tiket->alasan_penolakan);

                $this->assertDatabaseHas('audit_trails', [
                    'tiket_pengujian_id' => $tiket->id,
                    'aksi' => AuditTrail::AKSI_TOLAK_SAMPEL,
                    'status_lama' => TiketPengujian::STATUS_DALAM_ANTREAN,
                    'status_baru' => TiketPengujian::STATUS_DITOLAK,
                ]);

                // 3. Verifikasi alasan penolakan preset tampil jelas pada halaman /home Pemohon
                $browser->driver->manage()->deleteAllCookies();
                $browser->loginAs($pemohon)
                    ->visit('/home')
                    ->waitForText('Daftar Pengujian Sampel', 15)
                    ->assertPresent("@row-tiket-{$tiket->nomor_tiket}")
                    ->assertSeeIn("@row-tiket-{$tiket->nomor_tiket}", 'Ditolak')
                    ->assertVisible("@alasan-penolakan-{$tiket->nomor_tiket}")
                    ->assertSeeIn("@alasan-penolakan-{$tiket->nomor_tiket}", $presetAlasan);
            });
        } finally {
            $pemohon->notifications()->delete();
            AuditTrail::where('tiket_pengujian_id', $tiket->id)->delete();
            $tiket->delete();
        }
    }
}
