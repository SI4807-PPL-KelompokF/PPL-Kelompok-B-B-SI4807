<?php

namespace Tests\Browser;

use App\Models\AuditTrail;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi15AuditTrailDuskTest extends DuskTestCase
{
    /**
     * Pengujian Dusk PBI-15 (SPK-15): Admin menelusuri tabel riwayat Audit Trail
     * dan melakukan pencarian berdasarkan nomor resi, sementara Pemohon/Laboran diblokir.
     */
    public function testAdminCanBrowseAndSearchAuditTrailByNomorResi(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin.pbi15.dusk@telkomuniversity.ac.id'],
            [
                'name' => 'Admin Audit Dusk',
                'nama_lengkap' => 'Admin Audit Dusk',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_ADMIN,
            ]
        );

        $laboran = User::updateOrCreate(
            ['email' => 'laboran.pbi15.dusk@telkomuniversity.ac.id'],
            [
                'name' => 'Raka Laboran Dusk',
                'nama_lengkap' => 'Raka Laboran Dusk',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_LABORAN,
            ]
        );

        $pemohon = User::updateOrCreate(
            ['email' => 'pemohon.pbi15.dusk@telkomuniversity.ac.id'],
            [
                'name' => 'Pemohon Audit Dusk',
                'nama_lengkap' => 'Pemohon Audit Dusk',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_PEMOHON,
            ]
        );

        $tiketSatu = TiketPengujian::updateOrCreate(
            ['nomor_tiket' => 'TLY-DUSK-AUD-001'],
            [
                'user_id' => $pemohon->id,
                'nama_pemohon' => $pemohon->displayName(),
                'nim_nip' => '102022400155',
                'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
                'prodi' => 'S1 Sistem Informasi',
                'nama_sampel' => 'Sampel Audit Satu',
                'instrumen' => 'Spektrofotometer UV-Vis',
                'laboratorium' => 'Lab Material Maju',
                'jenis_sampel' => 'fisik',
                'status' => TiketPengujian::STATUS_DALAM_ANTREAN,
                'tanggal_uji' => date('Y-m-d'),
                'barcode_token' => 'DUSK15-AUD-001',
            ]
        );

        $tiketDua = TiketPengujian::updateOrCreate(
            ['nomor_tiket' => 'TLY-DUSK-AUD-002'],
            [
                'user_id' => $pemohon->id,
                'nama_pemohon' => $pemohon->displayName(),
                'nim_nip' => '102022400156',
                'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
                'prodi' => 'S1 Sistem Informasi',
                'nama_sampel' => 'Sampel Audit Dua',
                'instrumen' => 'XRD Diffractometer',
                'laboratorium' => 'Lab Karakterisasi Material',
                'jenis_sampel' => 'fisik',
                'status' => TiketPengujian::STATUS_SELESAI,
                'tanggal_uji' => date('Y-m-d'),
                'barcode_token' => 'DUSK15-AUD-002',
            ]
        );

        AuditTrail::create([
            'tiket_pengujian_id' => $tiketSatu->id,
            'user_id' => $laboran->id,
            'nama_aktor' => $laboran->displayName(),
            'aksi' => AuditTrail::AKSI_TERIMA_FISIK,
            'status_lama' => TiketPengujian::STATUS_MENUNGGU,
            'status_baru' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'berkas_lama' => TiketPengujian::STATUS_MENUNGGU,
            'berkas_baru' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'ukuran_bytes' => 0,
            'versi' => 1,
            'keterangan' => 'Penerimaan fisik sampel Dusk 001.',
        ]);

        AuditTrail::create([
            'tiket_pengujian_id' => $tiketDua->id,
            'user_id' => $laboran->id,
            'nama_aktor' => $laboran->displayName(),
            'aksi' => AuditTrail::AKSI_UNGGAH,
            'status_lama' => TiketPengujian::STATUS_SEDANG_DIUJI,
            'status_baru' => TiketPengujian::STATUS_SELESAI,
            'berkas_lama' => null,
            'berkas_baru' => 'LHU-TLY-DUSK-AUD-002.pdf',
            'ukuran_bytes' => 102400,
            'versi' => 1,
            'keterangan' => 'Unggah LHU sampel Dusk 002.',
        ]);

        try {
            $this->browse(function (Browser $browser) use ($pemohon, $laboran, $admin) {
                // 1. Pemohon dan Laboran diblokir 403
                $browser->loginAs($pemohon)
                    ->visit('/admin/audit-trail')
                    ->assertSee('403');

                $browser->loginAs($laboran)
                    ->visit('/admin/audit-trail')
                    ->assertSee('403');

                // 2. Admin membuka Audit Trail melalui navbar dan melihat seluruh kolom wajib
                $browser->loginAs($admin)
                    ->visit('/admin/dashboard')
                    ->waitFor('@nav-admin-audit-trail')
                    ->click('@nav-admin-audit-trail')
                    ->waitForText('Audit Trail Sistem')
                    ->waitFor('@audit-trail-table')
                    ->with('@audit-trail-table', function (Browser $table) {
                        $table->assertSee('ID Tiket')
                            ->assertSee('Waktu')
                            ->assertSee('User')
                            ->assertSee('Status Lama')
                            ->assertSee('Status Baru')
                            ->assertSee('TLY-DUSK-AUD-001')
                            ->assertSee('TLY-DUSK-AUD-002')
                            ->assertSee('Raka Laboran Dusk')
                            ->assertSee('Menunggu Verifikasi')
                            ->assertSee('Dalam Antrean')
                            ->assertSee('Sedang Diuji')
                            ->assertSee('Selesai');
                    });

                // 3. Cari nomor resi TLY-DUSK-AUD-001 via search box
                $browser->type('@search-audit-resi', 'TLY-DUSK-AUD-001')
                    ->click('@btn-search-audit')
                    ->waitFor('@audit-trail-table')
                    ->with('@audit-trail-table', function (Browser $table) {
                        $table->assertSee('TLY-DUSK-AUD-001')
                            ->assertDontSee('TLY-DUSK-AUD-002');
                    });

                // 4. Cari nomor resi tidak ada -> muncul empty state
                $browser->clear('@search-audit-resi')
                    ->type('@search-audit-resi', 'TLY-TIDAK-TERDAFTAR-999')
                    ->click('@btn-search-audit')
                    ->waitFor('@audit-empty-state')
                    ->assertSee('Belum ada riwayat log perubahan status yang cocok.');

                // 5. Tekan Reset -> seluruh riwayat muncul kembali
                $browser->click('@btn-reset-audit')
                    ->waitFor('@audit-trail-table')
                    ->with('@audit-trail-table', function (Browser $table) {
                        $table->assertSee('TLY-DUSK-AUD-001')
                            ->assertSee('TLY-DUSK-AUD-002');
                    });
            });
        } finally {
            AuditTrail::whereIn('tiket_pengujian_id', [$tiketSatu->id, $tiketDua->id])->delete();
            $tiketSatu->delete();
            $tiketDua->delete();
        }
    }
}
