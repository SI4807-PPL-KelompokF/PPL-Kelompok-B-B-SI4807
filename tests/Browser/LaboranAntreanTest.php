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
}
