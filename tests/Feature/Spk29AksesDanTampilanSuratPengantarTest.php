<?php

namespace Tests\Feature;

use App\Models\MesinLab;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Spk29AksesDanTampilanSuratPengantarTest extends TestCase
{
    use RefreshDatabase;

    private User $pemohon;
    private User $pemohonLain;
    private User $laboran;
    private User $admin;
    private MesinLab $mesin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemohon = User::factory()->create([
            'name' => 'Galuh Pemohon Utama',
            'nama_lengkap' => 'Galuh Pemohon Utama',
            'nomor_induk' => '102022400291',
            'email' => 'galuh.utama.spk29@student.telkomuniversity.ac.id',
            'role' => User::ROLE_PEMOHON,
        ]);

        $this->pemohonLain = User::factory()->create([
            'name' => 'Peneliti Lain',
            'nama_lengkap' => 'Peneliti Lain',
            'nomor_induk' => '102022400292',
            'email' => 'peneliti.lain.spk29@student.telkomuniversity.ac.id',
            'role' => User::ROLE_PEMOHON,
        ]);

        $this->laboran = User::factory()->create([
            'name' => 'Laboran Penguji',
            'nama_lengkap' => 'Laboran Penguji',
            'nomor_induk' => '202022400293',
            'email' => 'laboran.spk29@telkomuniversity.ac.id',
            'role' => User::ROLE_LABORAN,
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Admin Sistem',
            'nama_lengkap' => 'Admin Sistem',
            'nomor_induk' => '302022400294',
            'email' => 'admin.spk29@telkomuniversity.ac.id',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->mesin = MesinLab::create([
            'nama_mesin' => 'FTIR Spectrometer SPK29',
            'kategori_layanan' => 'Material & Kimia Terapan',
            'laboratorium' => 'Lab Material Maju',
            'status_mesin' => 'Aktif',
            'kuota_harian' => 5,
            'estimasi_sla_hari' => 2,
            'sop_penyiapan' => 'Bawa sampel kering dalam wadah tertutup.',
        ]);
    }

    private function createTiket(
        User $owner,
        string $nomorTiket,
        ?string $suratPath = null,
        ?string $suratNama = null
    ): TiketPengujian {
        return TiketPengujian::create([
            'nomor_tiket' => $nomorTiket,
            'user_id' => $owner->id,
            'mesin_lab_id' => $this->mesin->id,
            'nama_pemohon' => $owner->displayName(),
            'nim_nip' => $owner->nomor_induk,
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'laboratorium' => $this->mesin->laboratorium,
            'instrumen' => $this->mesin->nama_mesin,
            'nama_sampel' => 'Sampel Polimer Uji ' . $nomorTiket,
            'deskripsi_sampel' => 'Pellet KBr 100 mg untuk uji spektrum IR.',
            'tujuan_pengujian' => 'Analisis gugus fungsi penelitian SPK-29.',
            'jenis_sampel' => 'fisik',
            'tanggal_uji' => now()->addDay()->toDateString(),
            'surat_pengantar_path' => $suratPath,
            'surat_pengantar_nama' => $suratNama,
            'status' => TiketPengujian::STATUS_MENUNGGU,
            'barcode_payload' => $nomorTiket,
        ]);
    }

    public function test_form_pengajuan_menampilkan_input_surat_pengantar_dan_dark_mode_tanpa_style_inline(): void
    {
        $response = $this->actingAs($this->pemohon)->get(route('pengajuan.create'));

        $response->assertOk();
        $response->assertSee('enctype="multipart/form-data"', false);
        $response->assertSee('name="surat_pengantar"', false);
        $response->assertSee('accept="application/pdf,.pdf"', false);
        $response->assertSee('dusk="input-surat-pengantar"', false);
        $response->assertSee('Surat Pengantar Riset');
        $response->assertSee('Opsional');
        $response->assertSee('Maks. 2 MB');
        $response->assertSee('dark:bg-gray-800', false);
        $response->assertSee('dark:border-gray-700', false);
        $response->assertDontSee('<style', false);
    }

    public function test_halaman_detail_tiket_menampilkan_status_lampiran_dan_menjaga_blok_existing(): void
    {
        Storage::fake('local');
        $storedPath = 'surat_pengantar/TLJ-SPK29-101/lampiran.pdf';
        Storage::disk('local')->put($storedPath, '%PDF-1.4 Surat Pengantar Detail');

        $tiketDenganSurat = $this->createTiket(
            $this->pemohon,
            'TLJ-SPK29-101',
            $storedPath,
            'Surat Pengantar Dekan.pdf'
        );
        $tiketTanpaSurat = $this->createTiket(
            $this->pemohon,
            'TLJ-SPK29-102'
        );

        $ownerView = $this->actingAs($this->pemohon)->get(route('pengajuan.show', $tiketDenganSurat->nomor_tiket));
        $ownerView->assertOk();
        $ownerView->assertSee('dusk="blok-surat-pengantar"', false);
        $ownerView->assertSee('Surat Pengantar Dekan.pdf');
        $ownerView->assertSee('dusk="btn-pratinjau-surat-pengantar"', false);
        $ownerView->assertSee('dusk="btn-unduh-surat-pengantar"', false);
        $ownerView->assertSee(route('pengajuan.surat-pengantar.preview', $tiketDenganSurat->nomor_tiket), false);
        $ownerView->assertSee(route('pengajuan.surat-pengantar.download', $tiketDenganSurat->nomor_tiket), false);
        $ownerView->assertSee('dusk="blok-pengambilan-spesimen"', false);
        $ownerView->assertSee('dark:bg-gray-800', false);
        $ownerView->assertDontSee('<style', false);

        $laboranView = $this->actingAs($this->laboran)->get(route('pengajuan.show', $tiketDenganSurat->nomor_tiket));
        $laboranView->assertOk();
        $laboranView->assertSee('Surat Pengantar Dekan.pdf');
        $laboranView->assertSee('dusk="btn-pratinjau-surat-pengantar"', false);
        $laboranView->assertSee('dusk="btn-unduh-surat-pengantar"', false);

        $emptyView = $this->actingAs($this->pemohon)->get(route('pengajuan.show', $tiketTanpaSurat->nomor_tiket));
        $emptyView->assertOk();
        $emptyView->assertSee('dusk="status-surat-pengantar-kosong"', false);
        $emptyView->assertSee('Tidak dilampirkan (Opsional)');
        $emptyView->assertDontSee('dusk="btn-unduh-surat-pengantar"', false);
    }

    public function test_antrean_laboran_dan_quick_scan_menampilkan_tautan_terotorisasi_surat_pengantar(): void
    {
        Storage::fake('local');
        $storedPath = 'surat_pengantar/TLJ-SPK29-201/antrean.pdf';
        Storage::disk('local')->put($storedPath, '%PDF-1.4 Surat Pengantar Antrean');

        $tiketDenganSurat = $this->createTiket(
            $this->pemohon,
            'TLJ-SPK29-201',
            $storedPath,
            'Surat Pengantar Lab.pdf'
        );
        $this->createTiket(
            $this->pemohonLain,
            'TLJ-SPK29-202'
        );

        $response = $this->actingAs($this->laboran)->get(
            route('laboran.antrean.index', ['scan' => $tiketDenganSurat->nomor_tiket])
        );

        $response->assertOk();
        $response->assertSee('dusk="scan-surat-pengantar-' . $tiketDenganSurat->nomor_tiket . '"', false);
        $response->assertSee('dusk="antrean-surat-pengantar-' . $tiketDenganSurat->nomor_tiket . '"', false);
        $response->assertSee(route('pengajuan.surat-pengantar.preview', $tiketDenganSurat->nomor_tiket), false);
        $response->assertSee(route('pengajuan.surat-pengantar.download', $tiketDenganSurat->nomor_tiket), false);
        $response->assertSee('Tanpa surat pengantar');
    }

    public function test_pemilik_dan_laboran_dapat_mengunduh_dan_pratinjau_surat_pengantar_privat(): void
    {
        Storage::fake('local');
        $pdfBytes = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF";
        $storedPath = 'surat_pengantar/TLJ-SPK29-301/dokumen-privat.pdf';
        Storage::disk('local')->put($storedPath, $pdfBytes);

        $tiket = $this->createTiket(
            $this->pemohon,
            'TLJ-SPK29-301',
            $storedPath,
            'Surat Pengantar Riset 2026.pdf'
        );

        $ownerDownload = $this->actingAs($this->pemohon)->get(
            route('pengajuan.surat-pengantar.download', $tiket->nomor_tiket)
        );
        $ownerDownload->assertOk();
        $ownerDownload->assertHeader('Content-Type', 'application/pdf');
        $ownerDownload->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('attachment;', (string) $ownerDownload->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Surat Pengantar Riset 2026.pdf', (string) $ownerDownload->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', (string) $ownerDownload->headers->get('Cache-Control'));
        $this->assertSame($pdfBytes, $ownerDownload->getContent());

        $laboranPreview = $this->actingAs($this->laboran)->get(
            route('pengajuan.surat-pengantar.preview', $tiket->nomor_tiket)
        );
        $laboranPreview->assertOk();
        $laboranPreview->assertHeader('Content-Type', 'application/pdf');
        $laboranPreview->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline;', (string) $laboranPreview->headers->get('Content-Disposition'));
        $this->assertSame($pdfBytes, $laboranPreview->getContent());

        $this->get('/storage/' . $storedPath)->assertNotFound();
    }

    public function test_tamu_pemohon_lain_dan_admin_dilarang_mengakses_surat_pengantar(): void
    {
        Storage::fake('local');
        $storedPath = 'surat_pengantar/TLJ-SPK29-401/rahasia.pdf';
        Storage::disk('local')->put($storedPath, '%PDF-1.4 Privat');

        $tiket = $this->createTiket(
            $this->pemohon,
            'TLJ-SPK29-401',
            $storedPath,
            'Surat Rahasia.pdf'
        );

        $downloadUrl = route('pengajuan.surat-pengantar.download', $tiket->nomor_tiket);
        $previewUrl = route('pengajuan.surat-pengantar.preview', $tiket->nomor_tiket);

        $this->get($downloadUrl)->assertRedirect(route('login'));
        $this->get($previewUrl)->assertRedirect(route('login'));

        $this->actingAs($this->pemohonLain)->get($downloadUrl)->assertForbidden();
        $this->actingAs($this->pemohonLain)->get($previewUrl)->assertForbidden();

        $this->actingAs($this->admin)->get($downloadUrl)->assertForbidden();
        $this->actingAs($this->admin)->get($previewUrl)->assertForbidden();

        $this->actingAs($this->pemohonLain)
            ->get(route('pengajuan.surat-pengantar.download', 'TLJ-TIDAK-ADA-999'))
            ->assertNotFound();
    }

    public function test_tiket_tanpa_lampiran_path_tidak_valid_atau_nama_berbahaya_ditangani_aman(): void
    {
        Storage::fake('local');

        $tiketTanpaFile = $this->createTiket($this->pemohon, 'TLJ-SPK29-501');
        $this->actingAs($this->pemohon)
            ->get(route('pengajuan.surat-pengantar.download', $tiketTanpaFile->nomor_tiket))
            ->assertNotFound();
        $this->actingAs($this->pemohon)
            ->get(route('pengajuan.surat-pengantar.preview', $tiketTanpaFile->nomor_tiket))
            ->assertNotFound();

        $tiketFileHilang = $this->createTiket(
            $this->pemohon,
            'TLJ-SPK29-502',
            'surat_pengantar/TLJ-SPK29-502/hilang.pdf',
            'Hilang.pdf'
        );
        $this->actingAs($this->pemohon)
            ->get(route('pengajuan.surat-pengantar.download', $tiketFileHilang->nomor_tiket))
            ->assertNotFound();

        Storage::disk('local')->put('outside.pdf', '%PDF-1.4 Outside');
        $tiketPathTraversal = $this->createTiket(
            $this->pemohon,
            'TLJ-SPK29-503',
            '../outside.pdf',
            'Outside.pdf'
        );
        $this->actingAs($this->laboran)
            ->get(route('pengajuan.surat-pengantar.download', $tiketPathTraversal->nomor_tiket))
            ->assertNotFound();

        $validPath = 'surat_pengantar/TLJ-SPK29-504/aman.pdf';
        Storage::disk('local')->put($validPath, '%PDF-1.4 Aman');
        $tiketNamaKotor = $this->createTiket(
            $this->pemohon,
            'TLJ-SPK29-504',
            $validPath,
            "../../header\r\n<script>alert(1)</script>.pdf"
        );
        $sanitizedResponse = $this->actingAs($this->pemohon)
            ->get(route('pengajuan.surat-pengantar.download', $tiketNamaKotor->nomor_tiket));
        $sanitizedResponse->assertOk();
        $disposition = (string) $sanitizedResponse->headers->get('Content-Disposition');
        $this->assertStringNotContainsString("\r", $disposition);
        $this->assertStringNotContainsString("\n", $disposition);
        $this->assertStringNotContainsString('..', $disposition);
        $this->assertStringNotContainsString('<', $disposition);
        $this->assertStringEndsWith('.pdf"', $disposition);
    }
}
