<?php

namespace Tests\Feature;

use App\Models\AuditTrail;
use App\Models\MesinLab;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Spk29UploadSuratPengantarTest extends TestCase
{
    use RefreshDatabase;

    private User $pemohon;
    private MesinLab $mesinAktif;
    private MesinLab $mesinMaint;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemohon = User::factory()->create([
            'name' => 'Galuh Peneliti',
            'nama_lengkap' => 'Galuh Peneliti',
            'nomor_induk' => '102022400290',
            'email' => 'galuh.spk29@student.telkomuniversity.ac.id',
            'role' => User::ROLE_PEMOHON,
        ]);

        $this->mesinAktif = MesinLab::create([
            'nama_mesin' => 'Spektrofotometer UV-Vis SPK29',
            'kategori_layanan' => 'Material & Kimia Terapan',
            'laboratorium' => 'Lab Material Maju',
            'status_mesin' => 'Aktif',
            'kuota_harian' => 3,
            'estimasi_sla_hari' => 2,
            'sop_penyiapan' => 'Siapkan sampel sesuai SOP.',
        ]);

        $this->mesinMaint = MesinLab::create([
            'nama_mesin' => 'XRD Maintenance SPK29',
            'kategori_layanan' => 'Material & Kimia Terapan',
            'laboratorium' => 'Lab Karakterisasi Material',
            'status_mesin' => 'Maintenance',
            'kuota_harian' => 2,
            'estimasi_sla_hari' => 2,
        ]);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'nama_pemohon' => $this->pemohon->displayName(),
            'nim_nip' => $this->pemohon->nomor_induk,
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'mesin_lab_id' => $this->mesinAktif->id,
            'nama_sampel' => 'Nanopartikel TiO2 SPK-29',
            'deskripsi_sampel' => 'Serbuk kering 100 mg dalam botol kaca bersih.',
            'tujuan_pengujian' => 'Karakterisasi absorbansi spektrum riset tugas akhir.',
            'jenis_sampel' => 'fisik',
            'tanggal_uji' => now()->addDay()->toDateString(),
        ], $overrides);
    }

    public function test_migrasi_dan_rollback_kolom_surat_pengantar_berjalan_bersih(): void
    {
        $this->assertTrue(Schema::hasColumn('tiket_pengujian', 'surat_pengantar_path'));
        $this->assertTrue(Schema::hasColumn('tiket_pengujian', 'surat_pengantar_nama'));

        $fillable = (new TiketPengujian())->getFillable();
        $this->assertContains('surat_pengantar_path', $fillable);
        $this->assertContains('surat_pengantar_nama', $fillable);

        require_once database_path('migrations/2026_12_14_000001_add_surat_pengantar_to_tiket_pengujian_table.php');
        $migration = new \AddSuratPengantarToTiketPengujianTable();

        $migration->down();
        $this->assertFalse(Schema::hasColumn('tiket_pengujian', 'surat_pengantar_path'));
        $this->assertFalse(Schema::hasColumn('tiket_pengujian', 'surat_pengantar_nama'));

        $migration->up();
        $this->assertTrue(Schema::hasColumn('tiket_pengujian', 'surat_pengantar_path'));
        $this->assertTrue(Schema::hasColumn('tiket_pengujian', 'surat_pengantar_nama'));
    }

    public function test_pengajuan_berhasil_tanpa_lampiran_surat_pengantar(): void
    {
        Storage::fake('local');

        $response = $this->actingAs($this->pemohon)
            ->post(route('pengajuan.store'), $this->validPayload());

        $tiket = TiketPengujian::where('user_id', $this->pemohon->id)->latest('id')->firstOrFail();

        $response->assertRedirect(route('pengajuan.show', $tiket->nomor_tiket));
        $this->assertNull($tiket->surat_pengantar_path);
        $this->assertNull($tiket->surat_pengantar_nama);
        $this->assertFalse($tiket->hasSuratPengantar());
        $this->assertEmpty(Storage::disk('local')->allFiles('surat_pengantar'));
    }

    public function test_unggahan_pdf_valid_hingga_2mb_tersimpan_privat_dengan_metadata_tersanitasi(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        // Tepat 2048 KB (2 MB) dengan header PDF valid
        $pdfBytes = '%PDF-1.4 ' . str_repeat('A', (2048 * 1024) - 9);
        $pdf = UploadedFile::fake()->createWithContent('Surat Pengantar Riset TA.pdf', $pdfBytes);

        $response = $this->actingAs($this->pemohon)
            ->post(route('pengajuan.store'), $this->validPayload([
                'surat_pengantar' => $pdf,
            ]));

        $tiket = TiketPengujian::where('user_id', $this->pemohon->id)->latest('id')->firstOrFail();
        $response->assertRedirect(route('pengajuan.show', $tiket->nomor_tiket));

        $this->assertTrue($tiket->hasSuratPengantar());
        $this->assertNotNull($tiket->surat_pengantar_path);
        $this->assertStringStartsWith("surat_pengantar/{$tiket->nomor_tiket}/", $tiket->surat_pengantar_path);
        $this->assertStringEndsWith('.pdf', $tiket->surat_pengantar_path);
        $this->assertSame('Surat Pengantar Riset TA.pdf', $tiket->surat_pengantar_nama);

        Storage::disk('local')->assertExists($tiket->surat_pengantar_path);
        $this->assertEmpty(Storage::disk('public')->allFiles());

        // Uji sanitasi nama berkas berbahaya (path traversal)
        $unsafePdf = UploadedFile::fake()->createWithContent('../../rahasia;surat.pdf', '%PDF-1.4 Safe Payload');
        $this->actingAs($this->pemohon)
            ->post(route('pengajuan.store'), $this->validPayload([
                'nama_sampel' => 'Sampel Sanitasi',
                'surat_pengantar' => $unsafePdf,
            ]))
            ->assertRedirect();

        $tiket2 = TiketPengujian::where('nama_sampel', 'Sampel Sanitasi')->firstOrFail();
        $this->assertStringNotContainsString('..', (string) $tiket2->surat_pengantar_nama);
        $this->assertStringNotContainsString('/', (string) $tiket2->surat_pengantar_nama);
        $this->assertStringNotContainsString(';', (string) $tiket2->surat_pengantar_nama);
        $this->assertStringEndsWith('.pdf', (string) $tiket2->surat_pengantar_nama);
        Storage::disk('local')->assertExists($tiket2->surat_pengantar_path);
    }

    public function test_non_pdf_dan_file_melebihi_2mb_ditolak_tanpa_tiket_atau_file_yatim(): void
    {
        Storage::fake('local');

        $invalidExtension = UploadedFile::fake()->create('lampiran.jpg', 120, 'image/jpeg');
        $this->actingAs($this->pemohon)
            ->from(route('pengajuan.create'))
            ->post(route('pengajuan.store'), $this->validPayload([
                'surat_pengantar' => $invalidExtension,
            ]))
            ->assertRedirect(route('pengajuan.create'))
            ->assertSessionHasErrors('surat_pengantar');

        $oversizedPdf = UploadedFile::fake()->create('terlalu-besar.pdf', 2049, 'application/pdf');
        $this->actingAs($this->pemohon)
            ->from(route('pengajuan.create'))
            ->post(route('pengajuan.store'), $this->validPayload([
                'surat_pengantar' => $oversizedPdf,
            ]))
            ->assertRedirect(route('pengajuan.create'))
            ->assertSessionHasErrors('surat_pengantar');

        $this->assertSame(0, TiketPengujian::count());
        $this->assertSame(0, AuditTrail::count());
        $this->assertEmpty(Storage::disk('local')->allFiles('surat_pengantar'));
    }

    public function test_validasi_gagal_lain_dan_guard_kuota_spk5_tidak_meninggalkan_tiket_atau_file_yatim(): void
    {
        Storage::fake('local');

        $tanggalPenuh = now()->addDays(2)->toDateString();
        $mesinSatuSlot = MesinLab::create([
            'nama_mesin' => 'Mesin Satu Slot SPK29',
            'kategori_layanan' => 'Material & Kimia Terapan',
            'laboratorium' => 'Lab Uji Kuota',
            'status_mesin' => 'Aktif',
            'kuota_harian' => 1,
            'estimasi_sla_hari' => 2,
        ]);

        TiketPengujian::create([
            'nomor_tiket' => 'TLY-SPK29-QUOTA-01',
            'nama_pemohon' => 'Peneliti Pertama',
            'nim_nip' => '102022400100',
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'mesin_lab_id' => $mesinSatuSlot->id,
            'nama_sampel' => 'Sampel Slot Penuh',
            'instrumen' => $mesinSatuSlot->nama_mesin,
            'laboratorium' => $mesinSatuSlot->laboratorium,
            'status' => TiketPengujian::STATUS_MENUNGGU,
            'tanggal_uji' => $tanggalPenuh,
        ]);

        // 1. Kuota harian penuh -> ditolak meski surat pengantar PDF valid
        $pdfValid = UploadedFile::fake()->createWithContent('surat-kuota.pdf', '%PDF-1.4 Valid');
        $this->actingAs($this->pemohon)
            ->post(route('pengajuan.store'), $this->validPayload([
                'mesin_lab_id' => $mesinSatuSlot->id,
                'tanggal_uji' => $tanggalPenuh,
                'surat_pengantar' => $pdfValid,
            ]))
            ->assertSessionHasErrors('tanggal_uji');

        // 2. Mesin Maintenance -> ditolak meski surat pengantar PDF valid
        $this->actingAs($this->pemohon)
            ->post(route('pengajuan.store'), $this->validPayload([
                'mesin_lab_id' => $this->mesinMaint->id,
                'surat_pengantar' => UploadedFile::fake()->createWithContent('surat-maint.pdf', '%PDF-1.4 Valid'),
            ]))
            ->assertSessionHasErrors('mesin_lab_id');

        // 3. Field wajib lain gagal (sampel digital tanpa tautan cloud) -> tidak ada file/tiket yatim
        $this->actingAs($this->pemohon)
            ->post(route('pengajuan.store'), $this->validPayload([
                'jenis_sampel' => 'digital',
                'tautan_file_cloud' => '',
                'surat_pengantar' => UploadedFile::fake()->createWithContent('surat-gagal.pdf', '%PDF-1.4 Valid'),
            ]))
            ->assertSessionHasErrors('tautan_file_cloud');

        $this->assertSame(1, TiketPengujian::count());
        $this->assertEmpty(Storage::disk('local')->allFiles('surat_pengantar'));
    }

    public function test_kegagalan_penyimpanan_disk_tidak_meninggalkan_tiket_atau_file_yatim(): void
    {
        $fakeLocalDisk = \Mockery::mock(\Illuminate\Contracts\Filesystem\Filesystem::class);
        $fakeLocalDisk->shouldReceive('putFileAs')
            ->once()
            ->andReturn(false);

        Storage::shouldReceive('disk')
            ->with('local')
            ->andReturn($fakeLocalDisk);

        $pdfValid = UploadedFile::fake()->createWithContent('surat-error-disk.pdf', '%PDF-1.4 Valid');

        $this->actingAs($this->pemohon)
            ->from(route('pengajuan.create'))
            ->post(route('pengajuan.store'), $this->validPayload([
                'surat_pengantar' => $pdfValid,
            ]))
            ->assertRedirect(route('pengajuan.create'))
            ->assertSessionHasErrors('surat_pengantar');

        $this->assertSame(0, TiketPengujian::count());
        $this->assertSame(0, AuditTrail::count());
    }
}
