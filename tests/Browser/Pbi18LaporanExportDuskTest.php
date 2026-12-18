<?php

namespace Tests\Browser;

use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi18LaporanExportDuskTest extends DuskTestCase
{
    private function seedData(): array
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin.pbi18.dusk@telkomuniversity.ac.id'],
            [
                'name' => 'Admin Laporan Dusk',
                'nama_lengkap' => 'Admin Laporan Dusk',
                'password' => Hash::make('Telyuji#2026'),
                'role' => User::ROLE_ADMIN,
            ]
        );

        $tiketMatch = TiketPengujian::updateOrCreate(
            ['nomor_tiket' => 'TLY-DUSK18-MATCH'],
            [
                'nama_pemohon' => 'Nabila Dusk Match',
                'nim_nip' => '102022400181',
                'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
                'prodi' => 'S1 Sistem Informasi',
                'nama_sampel' => 'Sampel Polimer Dusk',
                'instrumen' => 'FTIR Spectroscopy',
                'laboratorium' => 'Lab Material Maju',
                'jenis_sampel' => 'fisik',
                'status' => TiketPengujian::STATUS_SELESAI,
                'tanggal_uji' => '2026-10-15',
                'submitted_at' => '2026-10-12 10:00:00',
                'barcode_token' => 'DUSK18-MATCH-001',
            ]
        );

        $tiketOther = TiketPengujian::updateOrCreate(
            ['nomor_tiket' => 'TLY-DUSK18-OTHER'],
            [
                'nama_pemohon' => 'Pemohon Lain Dusk',
                'nim_nip' => '102022400182',
                'fakultas' => 'Fakultas Informatika (FIF)',
                'prodi' => 'S1 Informatika',
                'nama_sampel' => 'Sampel Logam Dusk',
                'instrumen' => 'SEM Microscope',
                'laboratorium' => 'Lab Karakterisasi',
                'jenis_sampel' => 'fisik',
                'status' => TiketPengujian::STATUS_DITOLAK,
                'tanggal_uji' => '2026-08-05',
                'submitted_at' => '2026-08-01 09:00:00',
                'barcode_token' => 'DUSK18-OTHER-002',
            ]
        );

        return [$admin, $tiketMatch, $tiketOther];
    }

    public function testAdminCanFilterResetExportAndViewEmptyState(): void
    {
        [$admin] = $this->seedData();

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->resize(1440, 900)
                ->visit('/admin/dashboard')
                ->assertVisible('@nav-admin-laporan')
                ->assertSeeIn('@nav-admin-laporan', 'Laporan Pengujian')
                ->click('@nav-admin-laporan')
                ->waitFor('@admin-laporan-page')
                ->assertPathIs('/admin/laporan')
                ->assertSee('Laporan Riwayat Pengujian')
                ->assertSee('TLY-DUSK18-MATCH')
                ->assertSee('TLY-DUSK18-OTHER');

            // Isi start_date, end_date, dan status lalu terapkan filter
            $browser->script([
                "document.querySelector('[dusk=\"filter-start-date\"]').value = '2026-10-10';",
                "document.querySelector('[dusk=\"filter-end-date\"]').value = '2026-10-15';",
            ]);

            $browser->select('@filter-status', TiketPengujian::STATUS_SELESAI)
                ->click('@btn-apply-filter')
                ->waitFor('@active-filters-indicator')
                ->assertSee('TLY-DUSK18-MATCH')
                ->assertDontSee('TLY-DUSK18-OTHER');

            // Verifikasi tombol Export Excel & Export PDF berfungsi (mengembalikan binary valid)
            $exportCheck = $browser->script("
                return (async () => {
                    const excelHref = document.querySelector('[dusk=\"btn-export-excel\"]').getAttribute('href');
                    const pdfHref = document.querySelector('[dusk=\"btn-export-pdf\"]').getAttribute('href');
                    const excelRes = await fetch(excelHref);
                    const pdfRes = await fetch(pdfHref);
                    const excelBuf = new Uint8Array(await excelRes.arrayBuffer());
                    const pdfText = await pdfRes.text();
                    return {
                        excelStatus: excelRes.status,
                        excelType: excelRes.headers.get('content-type') || '',
                        excelSig: String.fromCharCode(excelBuf[0] || 0, excelBuf[1] || 0),
                        pdfStatus: pdfRes.status,
                        pdfType: pdfRes.headers.get('content-type') || '',
                        pdfStart: pdfText.slice(0, 8),
                    };
                })();
            ");

            $result = $exportCheck[0] ?? [];
            $this->assertSame(200, $result['excelStatus'] ?? null);
            $this->assertStringContainsString('spreadsheetml.sheet', $result['excelType'] ?? '');
            $this->assertSame('PK', $result['excelSig'] ?? '');
            $this->assertSame(200, $result['pdfStatus'] ?? null);
            $this->assertStringContainsString('application/pdf', $result['pdfType'] ?? '');
            $this->assertSame('%PDF-1.4', $result['pdfStart'] ?? '');

            // Reset filter
            $browser->click('@btn-reset-filter')
                ->waitFor('@laporan-preview-table')
                ->assertMissing('@active-filters-indicator')
                ->assertSee('TLY-DUSK18-MATCH')
                ->assertSee('TLY-DUSK18-OTHER');

            // Empty state ketika tidak ada data yang cocok
            $browser->script([
                "document.querySelector('[dusk=\"filter-start-date\"]').value = '2020-01-01';",
                "document.querySelector('[dusk=\"filter-end-date\"]').value = '2020-01-31';",
            ]);
            $browser->click('@btn-apply-filter')
                ->waitFor('@laporan-empty-state')
                ->assertSee('Tidak ada data riwayat pengujian yang sesuai dengan filter.');
        });
    }

    public function testAdminLaporanSupportsLightDarkModeAndMobileViewport(): void
    {
        [$admin] = $this->seedData();

        $this->browse(function (Browser $browser) use ($admin) {
            // Light & Dark Mode toggle
            $browser->loginAs($admin)
                ->resize(1440, 900)
                ->visit('/admin/laporan')
                ->waitFor('@admin-laporan-page');

            $browser->script("localStorage.setItem('tu-theme', 'light'); document.documentElement.classList.remove('dark');");
            $isDarkLight = $browser->script("return document.documentElement.classList.contains('dark');")[0] ?? true;
            $this->assertFalse($isDarkLight);

            $browser->click('@theme-toggle')
                ->pause(150);
            $isDarkAfterToggle = $browser->script("return document.documentElement.classList.contains('dark');")[0] ?? false;
            $this->assertTrue($isDarkAfterToggle);

            // Kembalikan ke light mode agar tidak memengaruhi test lain
            $browser->click('@theme-toggle')->pause(100);

            // Viewport mobile
            $browser->resize(390, 844)
                ->visit('/admin/laporan')
                ->waitFor('@admin-laporan-page')
                ->assertVisible('@filter-start-date')
                ->assertVisible('@filter-end-date')
                ->assertVisible('@filter-status')
                ->assertVisible('@btn-export-excel')
                ->assertVisible('@btn-export-pdf')
                ->assertVisible('@laporan-preview-table');

            $hasOverflow = $browser->script("return document.documentElement.scrollWidth > window.innerWidth + 2;")[0] ?? true;
            $this->assertFalse($hasOverflow, 'Halaman laporan tidak boleh memiliki horizontal overflow pada viewport mobile.');
        });
    }
}
