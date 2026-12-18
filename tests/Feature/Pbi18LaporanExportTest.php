<?php

namespace Tests\Feature;

use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

class Pbi18LaporanExportTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, string $email, string $name): User
    {
        return User::factory()->create([
            'name' => $name,
            'nama_lengkap' => $name,
            'email' => $email,
            'password' => Hash::make('Telyuji#2026'),
            'role' => $role,
        ]);
    }

    private function createTiket(
        string $nomorTiket,
        string $status,
        ?string $submittedAt,
        array $overrides = []
    ): TiketPengujian {
        return TiketPengujian::create(array_merge([
            'nomor_tiket' => $nomorTiket,
            'user_id' => null,
            'nama_pemohon' => 'Pemohon ' . $nomorTiket,
            'nim_nip' => '102022400100',
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'nama_sampel' => 'Sampel ' . $nomorTiket,
            'instrumen' => 'Spektrofotometer UV-Vis',
            'laboratorium' => 'Lab Material Maju',
            'jenis_sampel' => 'fisik',
            'status' => $status,
            'tanggal_uji' => '2026-10-20',
            'submitted_at' => $submittedAt,
        ], $overrides));
    }

    /**
     * @return array<int, string>
     */
    private function extractXlsxSheetText(string $binary): string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        $this->assertNotFalse($tempFile);
        file_put_contents($tempFile, $binary);

        $zip = new ZipArchive();
        $opened = $zip->open($tempFile);
        $this->assertTrue($opened === true, 'File XLSX harus dapat dibuka dengan ZipArchive.');

        $contentTypes = $zip->getFromName('[Content_Types].xml');
        $workbook = $zip->getFromName('xl/workbook.xml');
        $styles = $zip->getFromName('xl/styles.xml');
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');

        $zip->close();
        @unlink($tempFile);

        $this->assertNotFalse($contentTypes);
        $this->assertNotFalse($workbook);
        $this->assertNotFalse($styles);
        $this->assertNotFalse($sheetXml);

        $parsed = @simplexml_load_string((string) $sheetXml);
        $this->assertNotFalse($parsed, 'sheet1.xml harus berupa XML valid.');

        return (string) $sheetXml;
    }

    public function test_otorisasi_halaman_dan_ekspor_hanya_untuk_admin(): void
    {
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.pbi18@telkomuniversity.ac.id', 'Pemohon 18');
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.pbi18@telkomuniversity.ac.id', 'Laboran 18');
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.pbi18@telkomuniversity.ac.id', 'Admin 18');

        $routes = [
            route('admin.laporan.index'),
            route('admin.laporan.export-excel'),
            route('admin.laporan.export-pdf'),
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        foreach ($routes as $url) {
            $this->actingAs($pemohon)->get($url)->assertForbidden();
            $this->actingAs($laboran)->get($url)->assertForbidden();
        }

        $this->actingAs($admin)
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertSee('Laporan Riwayat Pengujian')
            ->assertSee('dusk="nav-admin-laporan"', false)
            ->assertSee('dusk="laporan-preview-table"', false)
            ->assertDontSee('<style>', false);
    }

    public function test_filter_rentang_tanggal_inklusif_dan_tidak_menyertakan_data_luar_periode(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.tgl@telkomuniversity.ac.id', 'Admin Tanggal');

        $this->createTiket('TLY-RPT-BEFORE', TiketPengujian::STATUS_SELESAI, '2026-10-09 23:59:59');
        $this->createTiket('TLY-RPT-START', TiketPengujian::STATUS_SELESAI, '2026-10-10 00:00:00');
        $this->createTiket('TLY-RPT-END-INCLUSIVE', TiketPengujian::STATUS_MENUNGGU, '2026-10-15 23:59:59');
        $this->createTiket('TLY-RPT-AFTER', TiketPengujian::STATUS_SELESAI, '2026-10-16 00:00:00');

// Fallback: submitted_at NULL, gunakan created_at
$fallbackTiket = $this->createTiket(
    'TLY-RPT-CREATED-AT-FALLBACK',
    TiketPengujian::STATUS_SELESAI,
    null
);

// Update langsung karena created_at tidak termasuk $fillable
DB::table('tiket_pengujian')
    ->where('id', $fallbackTiket->id)
    ->update([
        'created_at' => '2026-10-12 12:00:00',
    ]);

// Fallback di luar periode harus tetap tidak ditampilkan
$outsideFallbackTiket = $this->createTiket(
    'TLY-RPT-CREATED-AT-OUTSIDE',
    TiketPengujian::STATUS_SELESAI,
    null
);

DB::table('tiket_pengujian')
    ->where('id', $outsideFallbackTiket->id)
    ->update([
        'created_at' => '2026-10-08 12:00:00',
    ]);

        $this->assertDatabaseHas('tiket_pengujian', [
    'nomor_tiket' => 'TLY-RPT-CREATED-AT-FALLBACK',
    'submitted_at' => null,
    'created_at' => '2026-10-12 12:00:00',
]);

$this->assertDatabaseHas('tiket_pengujian', [
    'nomor_tiket' => 'TLY-RPT-CREATED-AT-OUTSIDE',
    'submitted_at' => null,
    'created_at' => '2026-10-08 12:00:00',
]);

        $response = $this->actingAs($admin)->get(route('admin.laporan.index', [
            'start_date' => '2026-10-10',
            'end_date' => '2026-10-15',
        ]));

        $response->assertOk()
            ->assertSee('TLY-RPT-START')
            ->assertSee('TLY-RPT-END-INCLUSIVE')
            ->assertDontSee('TLY-RPT-BEFORE')
            ->assertDontSee('TLY-RPT-AFTER')
            ->assertSee('dusk="active-filters-indicator"', false)
            ->assertSee('TLY-RPT-CREATED-AT-FALLBACK')
            ->assertDontSee('TLY-RPT-CREATED-AT-OUTSIDE');
    }

    public function test_filter_status_dan_kombinasi_tanggal_status_bekerja(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.combo@telkomuniversity.ac.id', 'Admin Combo');

        $this->createTiket('TLY-CMB-MATCH', TiketPengujian::STATUS_SELESAI, '2026-10-12 10:00:00');
        $this->createTiket('TLY-CMB-DIFF-STATUS', TiketPengujian::STATUS_DITOLAK, '2026-10-12 11:00:00');
        $this->createTiket('TLY-CMB-OUT-DATE', TiketPengujian::STATUS_SELESAI, '2026-10-01 10:00:00');

        // Filter status saja
        $this->actingAs($admin)
            ->get(route('admin.laporan.index', ['status' => TiketPengujian::STATUS_DITOLAK]))
            ->assertOk()
            ->assertSee('TLY-CMB-DIFF-STATUS')
            ->assertDontSee('TLY-CMB-MATCH')
            ->assertDontSee('TLY-CMB-OUT-DATE');

        // Kombinasi tanggal + status
        $this->actingAs($admin)
            ->get(route('admin.laporan.index', [
                'start_date' => '2026-10-10',
                'end_date' => '2026-10-15',
                'status' => TiketPengujian::STATUS_SELESAI,
            ]))
            ->assertOk()
            ->assertSee('TLY-CMB-MATCH')
            ->assertDontSee('TLY-CMB-DIFF-STATUS')
            ->assertDontSee('TLY-CMB-OUT-DATE');
    }

    public function test_validasi_tanggal_tidak_valid_dan_end_date_sebelum_start_date_ditolak(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.val@telkomuniversity.ac.id', 'Admin Val');

        // Format tanggal tidak valid
        $this->actingAs($admin)
            ->from(route('admin.laporan.index'))
            ->get(route('admin.laporan.index', ['start_date' => '15-10-2026']))
            ->assertRedirect(route('admin.laporan.index'))
            ->assertSessionHasErrors('start_date');

        // End date sebelum start date
        $this->actingAs($admin)
            ->from(route('admin.laporan.index'))
            ->get(route('admin.laporan.index', [
                'start_date' => '2026-10-20',
                'end_date' => '2026-10-10',
            ]))
            ->assertRedirect(route('admin.laporan.index'))
            ->assertSessionHasErrors('end_date');

        // Status tidak valid
        $this->actingAs($admin)
            ->from(route('admin.laporan.index'))
            ->get(route('admin.laporan.index', ['status' => 'Status Palsu']))
            ->assertRedirect(route('admin.laporan.index'))
            ->assertSessionHasErrors('status');
    }

    public function test_export_excel_dan_pdf_valid_mengikuti_filter_yang_sama_dengan_preview(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.exp@telkomuniversity.ac.id', 'Admin Export');

        $this->createTiket('TLY-EXP-OK', TiketPengujian::STATUS_SELESAI, '2026-10-12 09:30:00', [
            'nama_pemohon' => 'Nabila Rizky',
            'nim_nip' => '102022400188',
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'nama_sampel' => 'Polimer Uji A',
            'instrumen' => 'FTIR Spectroscopy',
        ]);
        $this->createTiket('TLY-EXP-SKIP-STATUS', TiketPengujian::STATUS_MENUNGGU, '2026-10-12 10:30:00');
        $this->createTiket('TLY-EXP-SKIP-DATE', TiketPengujian::STATUS_SELESAI, '2026-09-01 10:30:00');

        $query = [
            'start_date' => '2026-10-10',
            'end_date' => '2026-10-15',
            'status' => TiketPengujian::STATUS_SELESAI,
        ];

        // 1. Preview halaman mempertahankan parameter filter pada link ekspor
        $preview = $this->actingAs($admin)->get(route('admin.laporan.index', $query));
        $preview->assertOk()
            ->assertSee('TLY-EXP-OK')
            ->assertDontSee('TLY-EXP-SKIP-STATUS')
            ->assertDontSee('TLY-EXP-SKIP-DATE')
            ->assertSee('export-excel?start_date=2026-10-10', false)
            ->assertSee('export-pdf?start_date=2026-10-10', false);

        // 2. Export Excel (.xlsx) valid dan hanya memuat data terfilter
        $excelResponse = $this->actingAs($admin)->get(route('admin.laporan.export-excel', $query));
        $excelResponse->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->assertStringContainsString(
            'laporan-riwayat-pengujian.xlsx',
            (string) $excelResponse->headers->get('Content-Disposition')
        );

        $xlsxBinary = $excelResponse->getContent();
        $this->assertSame("PK\x03\x04", substr($xlsxBinary, 0, 4), 'Header XLSX harus berupa ZIP PK signature.');
        $sheetXml = $this->extractXlsxSheetText($xlsxBinary);
        $this->assertStringContainsString('TLY-EXP-OK', $sheetXml);
        $this->assertStringContainsString('Nabila Rizky', $sheetXml);
        $this->assertStringContainsString('Polimer Uji A', $sheetXml);
        $this->assertStringContainsString('FTIR Spectroscopy', $sheetXml);
        $this->assertStringNotContainsString('TLY-EXP-SKIP-STATUS', $sheetXml);
        $this->assertStringNotContainsString('TLY-EXP-SKIP-DATE', $sheetXml);

        // 3. Export PDF (.pdf) valid dan hanya memuat data terfilter
        $pdfResponse = $this->actingAs($admin)->get(route('admin.laporan.export-pdf', $query));
        $pdfResponse->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringContainsString(
            'laporan-riwayat-pengujian.pdf',
            (string) $pdfResponse->headers->get('Content-Disposition')
        );

        $pdfBinary = $pdfResponse->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdfBinary);
        $this->assertStringContainsString('%%EOF', $pdfBinary);
        $this->assertStringContainsString('/Type /Page', $pdfBinary);
        $this->assertStringContainsString('LAPORAN RIWAYAT PENGUJIAN LABORATORIUM', $pdfBinary);
        $this->assertStringContainsString('TLY-EXP-OK', $pdfBinary);
        $this->assertStringContainsString('Nabila Rizky', $pdfBinary);
        $this->assertStringNotContainsString('TLY-EXP-SKIP-STATUS', $pdfBinary);
        $this->assertStringNotContainsString('TLY-EXP-SKIP-DATE', $pdfBinary);
    }

    public function test_data_kosong_ditangani_dengan_benar_pada_preview_excel_dan_pdf(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.empty@telkomuniversity.ac.id', 'Admin Empty');

        $this->actingAs($admin)
            ->get(route('admin.laporan.index', ['status' => TiketPengujian::STATUS_DIBATALKAN]))
            ->assertOk()
            ->assertSee('dusk="laporan-empty-state"', false)
            ->assertSee('Tidak ada data riwayat pengujian yang sesuai dengan filter.');

        $excelResponse = $this->actingAs($admin)
            ->get(route('admin.laporan.export-excel', ['status' => TiketPengujian::STATUS_DIBATALKAN]))
            ->assertOk();
        $sheetXml = $this->extractXlsxSheetText($excelResponse->getContent());
        $this->assertStringContainsString('Tidak ada data riwayat pengujian yang sesuai dengan filter.', $sheetXml);

        $pdfResponse = $this->actingAs($admin)
            ->get(route('admin.laporan.export-pdf', ['status' => TiketPengujian::STATUS_DIBATALKAN]))
            ->assertOk();
        $pdfBinary = $pdfResponse->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdfBinary);
        $this->assertStringContainsString('TOTAL DATA', $pdfBinary);
        $this->assertStringContainsString('0 tiket', $pdfBinary);
    }
}
