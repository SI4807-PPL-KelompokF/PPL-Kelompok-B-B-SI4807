<?php

namespace Tests\Browser;

use App\Models\AuditTrail;
use App\Models\MesinLab;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi25EditBatalDuskTest extends DuskTestCase
{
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

    public function testPemohonCanEditAndCancelTicketWithDarkModeAndAccessControl(): void
    {
        $pemilik = User::updateOrCreate(
            ['email' => 'pemohon.spk25.dusk@telkomuniversity.ac.id'],
            [
                'name' => 'Giri SPK25 Dusk',
                'nama_lengkap' => 'Giri SPK25 Dusk',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_PEMOHON,
            ]
        );

        $pemohonLain = User::updateOrCreate(
            ['email' => 'other.spk25.dusk@telkomuniversity.ac.id'],
            [
                'name' => 'Pemohon Lain SPK25',
                'nama_lengkap' => 'Pemohon Lain SPK25',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_PEMOHON,
            ]
        );

        $mesin = MesinLab::updateOrCreate(
            ['nama_mesin' => 'Spektrofotometer SPK25 Dusk'],
            [
                'kategori_layanan' => 'Material & Kimia Terapan',
                'laboratorium' => 'Lab Kimia Terpadu Telkom University',
                'status_mesin' => MesinLab::STATUS_AKTIF,
                'kuota_harian' => 1,
                'estimasi_sla_hari' => 2,
                'sop_penyiapan' => 'Gunakan vial kaca bersih.',
            ]
        );

        $tanggalUji = now()->addDays(2)->toDateString();
        $nomorTiket = 'TU-SPK25-DUSK-001';

        $tiket = TiketPengujian::updateOrCreate(
            ['nomor_tiket' => $nomorTiket],
            [
                'user_id' => $pemilik->id,
                'nama_pemohon' => 'Giri SPK25 Dusk',
                'nim_nip' => '102022400284',
                'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
                'prodi' => 'S1 Sistem Informasi',
                'mesin_lab_id' => $mesin->id,
                'nama_sampel' => 'Sampel Awal SPK25 Dusk',
                'deskripsi_sampel' => 'Deskripsi awal sampel fisik 10 mL.',
                'tujuan_pengujian' => 'Pengujian absorbansi awal.',
                'jenis_sampel' => 'fisik',
                'tautan_file_cloud' => null,
                'instrumen' => $mesin->nama_mesin,
                'laboratorium' => $mesin->laboratorium,
                'status' => TiketPengujian::STATUS_MENUNGGU,
                'tanggal_uji' => $tanggalUji,
                'barcode_token' => 'BAR-SPK25-DUSK-001',
                'submitted_at' => now(),
            ]
        );

        $this->assertEquals(0, $mesin->sisaKuotaHarian($tanggalUji));

        try {
            $this->browse(function (Browser $browser) use ($pemilik, $pemohonLain, $tiket) {
                $browser->driver->manage()->deleteAllCookies();

                // 1. Pemilik membuka halaman detail & menguji Light/Dark Mode
                $browser->loginAs($pemilik)
                    ->visit('/pengajuan/' . $tiket->nomor_tiket)
                    ->waitForText($tiket->nomor_tiket, 15)
                    ->assertPresent('@btn-edit-pengajuan')
                    ->assertPresent('@btn-batal-pengajuan');

                $browser->click('@theme-toggle')
                    ->pause(150);
                $hasDarkClass = $browser->script("return document.documentElement.classList.contains('dark');")[0] ?? false;
                $this->assertTrue($hasDarkClass, 'Dark mode harus aktif pada detail tiket.');
                $browser->click('@theme-toggle')
                    ->pause(150);

                // 2. Pemilik membuka halaman edit, memverifikasi snapshot & slot aktif sendiri, lalu memperbarui data
                $this->jsClick($browser, '@btn-edit-pengajuan');
                $browser->waitForText('Edit Pengajuan Uji Lab', 15)
                    ->assertPresent('@panel-ringkasan-tiket-aktif')
                    ->assertSee('1 / 1 Slot Tersedia')
                    ->assertVisible('@badge-slot-aktif-sendiri')
                    ->assertPresent('@input-nama-sampel')
                    ->clear('@input-nama-sampel')
                    ->type('@input-nama-sampel', 'Sampel Diubah Via Dusk')
                    ->clear('@input-tujuan-pengujian')
                    ->type('@input-tujuan-pengujian', 'Tujuan pengujian diperbarui lewat Dusk.');

                $this->jsClick($browser, '@btn-simpan-perubahan');
                $browser->waitForText('Sampel Diubah Via Dusk', 15)
                    ->assertSee('Sampel Diubah Via Dusk')
                    ->assertPresent('@alert-sukses-pengajuan');

                // 3. Pemilik membuka modal konfirmasi, memilih chip alasan cepat, & membatalkan pengajuan
                $this->jsClick($browser, '@btn-batal-pengajuan');
                $browser->waitFor('@modal-batal-pengajuan', 10)
                    ->assertVisible('@modal-batal-pengajuan')
                    ->assertPresent('@chip-alasan-preparasi');

                $this->jsClick($browser, '@chip-alasan-preparasi');
                $browser->pause(100)
                    ->assertValue('@input-alasan-pembatalan', 'Spesimen perlu preparasi ulang sesuai SOP laboratorium.');

                $this->jsClick($browser, '@btn-konfirmasi-batal');
                $browser->waitFor('@badge-status-dibatalkan', 15)
                    ->assertSee('Status: Dibatalkan')
                    ->assertPresent('@btn-ajukan-ulang-batal')
                    ->assertMissing('@btn-edit-pengajuan')
                    ->assertMissing('@btn-batal-pengajuan');

                // 4. Non-pemilik ditolak dengan HTTP 403 saat mengakses URL edit
                $browser->driver->manage()->deleteAllCookies();
                $browser->loginAs($pemohonLain)
                    ->visit('/pengajuan/' . $tiket->nomor_tiket . '/edit')
                    ->waitForText('Akses Ditolak', 15)
                    ->assertSee('403')
                    ->assertSee('Akses Ditolak');
            });

            $tiket->refresh();
            $this->assertEquals(TiketPengujian::STATUS_DIBATALKAN, $tiket->status);
            $this->assertEquals(1, $mesin->sisaKuotaHarian($tanggalUji));
            $this->assertDatabaseHas('audit_trails', [
                'tiket_pengujian_id' => $tiket->id,
                'aksi' => AuditTrail::AKSI_EDIT_PENGAJUAN,
            ]);
            $this->assertDatabaseHas('audit_trails', [
                'tiket_pengujian_id' => $tiket->id,
                'aksi' => AuditTrail::AKSI_BATAL_PENGAJUAN,
                'status_baru' => TiketPengujian::STATUS_DIBATALKAN,
            ]);
        } finally {
            AuditTrail::where('tiket_pengujian_id', $tiket->id)->delete();
            TiketPengujian::where('nomor_tiket', $nomorTiket)->delete();
            MesinLab::where('nama_mesin', 'Spektrofotometer SPK25 Dusk')->delete();
        }
    }
}
