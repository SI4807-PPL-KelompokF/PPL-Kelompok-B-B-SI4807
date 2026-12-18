<?php

namespace Tests\Feature;

use App\Models\AuditTrail;
use App\Models\Fakultas;
use App\Models\MesinLab;
use App\Models\TiketPengujian;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class Pbi10LaboranAntreanTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        $privateDir = storage_path('app/private/dokumen_hasil');
        if (is_dir($privateDir)) {
            File::deleteDirectory($privateDir);
        }

        parent::tearDown();
    }

    public function test_laboran_antrean_handles_physical_and_digital_tickets_end_to_end_to_lhu_completion()
    {
        $laboran = User::factory()->create([
            'name' => 'Raka Pratama, S.T.',
            'nama_lengkap' => 'Raka Pratama, S.T.',
            'email' => 'laboran.antrean@telkomuniversity.ac.id',
            'role' => User::ROLE_LABORAN,
        ]);
        $pemohon = User::factory()->create([
            'name' => 'Pemohon Integrasi',
            'nama_lengkap' => 'Pemohon Integrasi',
            'nomor_induk' => '102022400555',
            'email' => 'pemohon.antrean@student.telkomuniversity.ac.id',
            'role' => User::ROLE_PEMOHON,
        ]);
        $admin = User::factory()->create([
            'email' => 'admin.antrean@telkomuniversity.ac.id',
            'role' => User::ROLE_ADMIN,
        ]);

        // Role selain Laboran ditolak 403
        $this->actingAs($pemohon)->get(route('laboran.antrean.index'))->assertStatus(403);
        $this->actingAs($admin)->get(route('laboran.antrean.index'))->assertStatus(403);

        MesinLab::seedDefaultData();
        $mesin = MesinLab::where('status_mesin', MesinLab::STATUS_AKTIF)->firstOrFail();

        // 1. Tiket sampel FISIK
        $tiketFisik = TiketPengujian::create([
            'nomor_tiket' => 'TLY-INT-FISIK-01',
            'user_id' => $pemohon->id,
            'nama_pemohon' => $pemohon->displayName(),
            'nim_nip' => $pemohon->nomor_induk,
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'mesin_lab_id' => $mesin->id,
            'nama_sampel' => 'Larutan Uji Fisik',
            'jenis_sampel' => 'fisik',
            'instrumen' => $mesin->nama_mesin,
            'laboratorium' => $mesin->laboratorium,
            'status' => TiketPengujian::STATUS_MENUNGGU,
            'tanggal_uji' => now()->toDateString(),
            'submitted_at' => now(),
        ]);

        // 2. Tiket sampel DIGITAL
        $tiketDigital = TiketPengujian::create([
            'nomor_tiket' => 'TLY-INT-DIGI-02',
            'user_id' => $pemohon->id,
            'nama_pemohon' => $pemohon->displayName(),
            'nim_nip' => $pemohon->nomor_induk,
            'fakultas' => 'Fakultas Informatika (FIF)',
            'prodi' => 'S1 Informatika',
            'mesin_lab_id' => $mesin->id,
            'nama_sampel' => 'Dataset Simulasi CFD',
            'jenis_sampel' => 'digital',
            'tautan_file_cloud' => 'https://drive.google.com/drive/folders/test-telyuji',
            'instrumen' => $mesin->nama_mesin,
            'laboratorium' => $mesin->laboratorium,
            'status' => TiketPengujian::STATUS_MENUNGGU,
            'tanggal_uji' => now()->toDateString(),
            'submitted_at' => now(),
        ]);

        // Antrean tampil bersih tanpa tag <style> maupun atribut style= inline
        $this->actingAs($laboran)
            ->get(route('laboran.antrean.index'))
            ->assertStatus(200)
            ->assertSee('Antrean Pengujian')
            ->assertSee('TLY-INT-FISIK-01')
            ->assertSee('TLY-INT-DIGI-02')
            ->assertSee('Terima Sampel')
            ->assertSee('Verifikasi Berkas Digital')
            ->assertDontSee('<style>', false)
            ->assertDontSee('style="background-color:', false);

        // terimaFisik menolak sampel digital (422)
        $this->actingAs($laboran)
            ->post(route('laboran.antrean.terima-fisik', $tiketDigital->nomor_tiket))
            ->assertStatus(422);

        // verifikasiDigital meloloskan sampel digital -> Dalam Antrean
        $this->actingAs($laboran)
            ->post(route('laboran.antrean.verifikasi-digital', $tiketDigital->nomor_tiket))
            ->assertRedirect(route('laboran.antrean.index'))
            ->assertSessionHas('status');

        $this->assertEquals(TiketPengujian::STATUS_DALAM_ANTREAN, $tiketDigital->fresh()->status);
        $this->assertNotNull($tiketDigital->fresh()->received_at);

        // terimaFisik meloloskan sampel fisik -> Dalam Antrean -> prosesMesin -> Sedang Diuji
        $this->actingAs($laboran)
            ->post(route('laboran.antrean.terima-fisik', $tiketFisik->nomor_tiket))
            ->assertRedirect(route('laboran.antrean.index'));

        $this->assertEquals(TiketPengujian::STATUS_DALAM_ANTREAN, $tiketFisik->fresh()->status);

        $this->actingAs($laboran)
            ->post(route('laboran.antrean.proses-mesin', $tiketFisik->nomor_tiket))
            ->assertRedirect(route('laboran.antrean.index'));

        $tiketFisik->refresh();
        $this->assertEquals(TiketPengujian::STATUS_SEDANG_DIUJI, $tiketFisik->status);
        $this->assertNotNull($tiketFisik->testing_at);

        // Lanjut PBI-13: unggah LHU -> status Selesai & completed_at terisi untuk PBI-09
        $pdf = UploadedFile::fake()->createWithContent('LHU-INT-01.pdf', '%PDF-1.4 Valid Test PDF');
        $this->actingAs($laboran)
            ->post(route('laboran.pengujian.upload', $tiketFisik->nomor_tiket), [
                'berkas_hasil' => $pdf,
            ])
            ->assertRedirect(route('laboran.pengujian.index', ['tiket' => $tiketFisik->nomor_tiket]));

        $tiketFisik->refresh();
        $this->assertEquals(TiketPengujian::STATUS_SELESAI, $tiketFisik->status);
        $this->assertNotNull($tiketFisik->completed_at);

        // Panel LHU PBI-13 hanya menampilkan jejak audit LHU (tidak tercampur TERIMA_FISIK/PROSES_MESIN)
        $lhuPage = $this->actingAs($laboran)->get(route('laboran.pengujian.index'));
        $lhuPage->assertStatus(200)
            ->assertSee('LHU-INT-01.pdf')
            ->assertDontSee('TERIMA_FISIK');

        // Halaman detail tiket PBI-09 menampilkan label audit ramah pengguna
        $this->actingAs($pemohon)
            ->get(route('pengajuan.show', $tiketFisik->nomor_tiket))
            ->assertStatus(200)
            ->assertSee('Unggah Hasil Uji (LHU)')
            ->assertSee('Proses Pengujian Mesin')
            ->assertDontSee('PROSES_MESIN');
    }

    public function test_database_seeder_runs_cleanly_and_is_idempotent()
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'admin@telkomuniversity.ac.id', 'role' => User::ROLE_ADMIN]);
        $this->assertDatabaseHas('users', ['email' => 'laboran@telkomuniversity.ac.id', 'role' => User::ROLE_LABORAN]);
        $this->assertDatabaseHas('users', ['email' => 'pemohon@telkomuniversity.ac.id', 'role' => User::ROLE_PEMOHON]);
        $this->assertEquals(1, User::where('email', 'admin@telkomuniversity.ac.id')->count());
        $this->assertGreaterThan(0, Fakultas::count());
        $this->assertGreaterThanOrEqual(5, MesinLab::count());
        $this->assertGreaterThan(0, AuditTrail::count());
    }

    public function test_halaman_antrean_menampilkan_dropdown_pic_dan_tombol_filter_tugas_saya()
    {
        $laboranA = User::factory()->create([
            'name' => 'Galuh Operator',
            'nama_lengkap' => 'Galuh Operator',
            'email' => 'galuh.pic@telkomuniversity.ac.id',
            'role' => User::ROLE_LABORAN,
        ]);
        $laboranB = User::factory()->create([
            'name' => 'Raka Operator',
            'nama_lengkap' => 'Raka Operator',
            'email' => 'raka.pic@telkomuniversity.ac.id',
            'role' => User::ROLE_LABORAN,
        ]);
        $pemohon = User::factory()->create([
            'name' => 'Pemohon UI PIC',
            'nama_lengkap' => 'Pemohon UI PIC',
            'nomor_induk' => '102022400777',
            'email' => 'pemohon.uipic@student.telkomuniversity.ac.id',
            'role' => User::ROLE_PEMOHON,
        ]);

        $tiketSaya = TiketPengujian::create([
            'nomor_tiket' => 'TLY-UI-PIC-01',
            'user_id' => $pemohon->id,
            'laboran_in_charge' => $laboranA->id,
            'nama_pemohon' => $pemohon->displayName(),
            'nim_nip' => $pemohon->nomor_induk,
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'nama_sampel' => 'Sampel Terjadwal Saya',
            'jenis_sampel' => 'fisik',
            'instrumen' => 'Spektrofotometer UV-Vis',
            'laboratorium' => 'Lab Material Maju',
            'status' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'tanggal_uji' => now()->toDateString(),
            'submitted_at' => now(),
        ]);

        $tiketKosong = TiketPengujian::create([
            'nomor_tiket' => 'TLY-UI-PIC-02',
            'user_id' => $pemohon->id,
            'laboran_in_charge' => null,
            'nama_pemohon' => $pemohon->displayName(),
            'nim_nip' => $pemohon->nomor_induk,
            'fakultas' => 'Fakultas Informatika (FIF)',
            'prodi' => 'S1 Informatika',
            'nama_sampel' => 'Sampel Belum Ada PIC',
            'jenis_sampel' => 'digital',
            'tautan_file_cloud' => 'https://drive.google.com/drive/folders/ui-pic-02',
            'instrumen' => 'GC-MS Analyzer',
            'laboratorium' => 'Lab Kimia Analisis',
            'status' => TiketPengujian::STATUS_MENUNGGU,
            'tanggal_uji' => now()->toDateString(),
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($laboranA)->get(route('laboran.antrean.index'));

        $response->assertOk()
            ->assertDontSee('<style>', false)
            ->assertSee('dusk="metric-tugas-saya"', false)
            ->assertSee('dusk="filter-tugas-saya"', false)
            ->assertSee('Tugas Saya Saja')
            ->assertSee('PIC Laboran')
            ->assertSee('dusk="select-pic-' . $tiketSaya->nomor_tiket . '"', false)
            ->assertSee('dusk="select-pic-' . $tiketKosong->nomor_tiket . '"', false)
            ->assertSee(route('laboran.antrean.assign-pic', $tiketSaya->nomor_tiket), false)
            ->assertSee('Galuh Operator (Saya)')
            ->assertSee('Raka Operator')
            ->assertSee('Belum ditugaskan')
            ->assertSee('dusk="btn-ambil-tugas-' . $tiketKosong->nomor_tiket . '"', false)
            ->assertDontSee('dusk="btn-ambil-tugas-' . $tiketSaya->nomor_tiket . '"', false);
    }

    public function test_laboran_dapat_menugaskan_pic_dan_memfilter_tugas_saya_dari_antarmuka_antrean()
    {
        $laboranA = User::factory()->create([
            'name' => 'Galuh PIC Filter',
            'nama_lengkap' => 'Galuh PIC Filter',
            'email' => 'galuh.filterui@telkomuniversity.ac.id',
            'role' => User::ROLE_LABORAN,
        ]);
        $laboranB = User::factory()->create([
            'name' => 'Sari PIC Filter',
            'nama_lengkap' => 'Sari PIC Filter',
            'email' => 'sari.filterui@telkomuniversity.ac.id',
            'role' => User::ROLE_LABORAN,
        ]);
        $laboranC = User::factory()->create([
            'name' => 'Budi Tanpa Tugas',
            'nama_lengkap' => 'Budi Tanpa Tugas',
            'email' => 'budi.filterui@telkomuniversity.ac.id',
            'role' => User::ROLE_LABORAN,
        ]);
        $pemohon = User::factory()->create([
            'name' => 'Pemohon Filter UI',
            'nama_lengkap' => 'Pemohon Filter UI',
            'nomor_induk' => '102022400888',
            'email' => 'pemohon.filterui@student.telkomuniversity.ac.id',
            'role' => User::ROLE_PEMOHON,
        ]);

        $tiketA = TiketPengujian::create([
            'nomor_tiket' => 'TLY-FLT-PIC-01',
            'user_id' => $pemohon->id,
            'nama_pemohon' => $pemohon->displayName(),
            'nim_nip' => $pemohon->nomor_induk,
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'nama_sampel' => 'Sampel Target A',
            'jenis_sampel' => 'fisik',
            'instrumen' => 'XRD Diffractometer',
            'laboratorium' => 'Lab Material Maju',
            'status' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'tanggal_uji' => now()->toDateString(),
            'submitted_at' => now(),
        ]);

        $tiketB = TiketPengujian::create([
            'nomor_tiket' => 'TLY-FLT-PIC-02',
            'user_id' => $pemohon->id,
            'laboran_in_charge' => $laboranB->id,
            'nama_pemohon' => $pemohon->displayName(),
            'nim_nip' => $pemohon->nomor_induk,
            'fakultas' => 'Fakultas Teknik Elektro (FTE)',
            'prodi' => 'S1 Teknik Elektro',
            'nama_sampel' => 'Sampel Target B',
            'jenis_sampel' => 'fisik',
            'instrumen' => 'Oscilloscope Array',
            'laboratorium' => 'Lab Elektronika',
            'status' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'tanggal_uji' => now()->toDateString(),
            'submitted_at' => now(),
        ]);

        // Tugaskan tiketA kepada laboranA sambil mempertahankan parameter filter aktif
        $this->actingAs($laboranA)
            ->post(route('laboran.antrean.assign-pic', $tiketA->nomor_tiket), [
                'laboran_in_charge' => $laboranA->id,
                'status' => 'antrean',
                'tugas_saya' => 1,
            ])
            ->assertRedirect(route('laboran.antrean.index', ['status' => 'antrean', 'tugas_saya' => 1]))
            ->assertSessionHas('status');

        $this->assertEquals($laboranA->id, $tiketA->fresh()->laboran_in_charge);

        // Buka filter Tugas Saya Saja -> hanya tiketA tampil, tiketB tersembunyi, hidden input & tab link tetap terjaga
        $filtered = $this->actingAs($laboranA)
            ->get(route('laboran.antrean.index', ['tugas_saya' => 1]));

        $filtered->assertOk()
            ->assertSee($tiketA->nomor_tiket)
            ->assertDontSee($tiketB->nomor_tiket)
            ->assertSee('dusk="banner-tugas-saya"', false)
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('<input type="hidden" name="tugas_saya" value="1">', false)
            ->assertSee('tugas_saya=1', false);

        // Laboran tanpa tiket PIC melihat empty state khusus filter Tugas Saya Saja
        $this->actingAs($laboranC)
            ->get(route('laboran.antrean.index', ['tugas_saya' => 1]))
            ->assertOk()
            ->assertSee('Belum ada tiket aktif yang ditugaskan kepada Anda.')
            ->assertSee('Tampilkan Semua Antrean');
    }

    public function test_pbi11_assign_unassign_pic_otorisasi_dan_filter_kombinasi_antrean(): void
    {
        $laboranA = User::factory()->create([
            'name' => 'Galuh PIC A',
            'nama_lengkap' => 'Galuh PIC A',
            'email' => 'galuh.pbi11.qa@telkomuniversity.ac.id',
            'role' => User::ROLE_LABORAN,
        ]);
        $laboranB = User::factory()->create([
            'name' => 'Sari PIC B',
            'nama_lengkap' => 'Sari PIC B',
            'email' => 'sari.pbi11.qa@telkomuniversity.ac.id',
            'role' => User::ROLE_LABORAN,
        ]);
        $pemohon = User::factory()->create([
            'name' => 'Pemohon PBI11 QA',
            'nama_lengkap' => 'Pemohon PBI11 QA',
            'nomor_induk' => '102022400891',
            'email' => 'pemohon.pbi11.qa@student.telkomuniversity.ac.id',
            'role' => User::ROLE_PEMOHON,
        ]);

        $tiketTarget = TiketPengujian::create([
            'nomor_tiket' => 'TLY-QA-PBI11-01',
            'user_id' => $pemohon->id,
            'nama_pemohon' => $pemohon->displayName(),
            'nim_nip' => $pemohon->nomor_induk,
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'nama_sampel' => 'Komposit Alumina Khusus',
            'jenis_sampel' => 'fisik',
            'instrumen' => 'SEM-EDX Analyzer',
            'laboratorium' => 'Lab Material Maju',
            'status' => TiketPengujian::STATUS_MENUNGGU,
            'tanggal_uji' => now()->toDateString(),
            'submitted_at' => now(),
        ]);

        $tiketLain = TiketPengujian::create([
            'nomor_tiket' => 'TLY-QA-PBI11-02',
            'user_id' => $pemohon->id,
            'laboran_in_charge' => $laboranA->id,
            'nama_pemohon' => $pemohon->displayName(),
            'nim_nip' => $pemohon->nomor_induk,
            'fakultas' => 'Fakultas Informatika (FIF)',
            'prodi' => 'S1 Informatika',
            'nama_sampel' => 'Dataset Uji Lainnya',
            'jenis_sampel' => 'digital',
            'tautan_file_cloud' => 'https://drive.google.com/drive/folders/pbi11-qa-02',
            'instrumen' => 'Cluster Komputasi',
            'laboratorium' => 'Lab Komputasi',
            'status' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'tanggal_uji' => now()->toDateString(),
            'submitted_at' => now(),
        ]);

        // Pemohon dilarang mengubah PIC Laboran
        $this->actingAs($pemohon)
            ->post(route('laboran.antrean.assign-pic', $tiketTarget->nomor_tiket), [
                'laboran_in_charge' => $laboranA->id,
            ])
            ->assertForbidden();

        // Assign ke laboranB lalu ambil alih oleh laboranA
        $this->actingAs($laboranA)
            ->post(route('laboran.antrean.assign-pic', $tiketTarget->nomor_tiket), [
                'laboran_in_charge' => $laboranB->id,
            ])
            ->assertRedirect(route('laboran.antrean.index'));

        $this->assertSame($laboranB->id, $tiketTarget->fresh()->laboran_in_charge);

        $this->actingAs($laboranA)
            ->post(route('laboran.antrean.assign-pic', $tiketTarget->nomor_tiket), [
                'laboran_in_charge' => $laboranA->id,
                'status' => 'menunggu',
                'q' => 'Alumina',
                'tugas_saya' => 1,
            ])
            ->assertRedirect(route('laboran.antrean.index', [
                'status' => 'menunggu',
                'q' => 'Alumina',
                'tugas_saya' => 1,
            ]));

        $this->assertDatabaseHas('audit_trails', [
            'tiket_pengujian_id' => $tiketTarget->id,
            'aksi' => 'TUGASKAN_PIC',
        ]);

        // Filter kombinasi status + q + tugas_saya hanya menampilkan tiketTarget & mendukung Dark Mode
        $this->actingAs($laboranA)
            ->get(route('laboran.antrean.index', [
                'status' => 'menunggu',
                'q' => 'Alumina',
                'tugas_saya' => 1,
            ]))
            ->assertOk()
            ->assertSee($tiketTarget->nomor_tiket)
            ->assertDontSee('dusk="row-antrean-' . $tiketLain->nomor_tiket . '"', false)
            ->assertSee('dark:bg-gray-900', false)
            ->assertSee('dark:text-white', false)
            ->assertDontSee('<style', false);

        // Kosongkan PIC kembali -> hilang dari daftar Tugas Saya Saja
        $this->actingAs($laboranA)
            ->post(route('laboran.antrean.assign-pic', $tiketTarget->nomor_tiket), [
                'laboran_in_charge' => '',
                'tugas_saya' => 1,
            ])
            ->assertRedirect(route('laboran.antrean.index', ['tugas_saya' => 1]));

        $this->assertNull($tiketTarget->fresh()->laboran_in_charge);

        $this->actingAs($laboranA)
            ->get(route('laboran.antrean.index', ['tugas_saya' => 1]))
            ->assertOk()
            ->assertDontSee('dusk="row-antrean-' . $tiketTarget->nomor_tiket . '"', false)
            ->assertSee($tiketLain->nomor_tiket);
    }

    public function test_pbi12_penolakan_sampel_dalam_antrean_tampil_di_home_tanpa_notifikasi_ganda(): void
    {
        $laboran = User::factory()->create([
            'name' => 'Galuh Reject QA',
            'nama_lengkap' => 'Galuh Reject QA',
            'email' => 'galuh.pbi12.qa@telkomuniversity.ac.id',
            'role' => User::ROLE_LABORAN,
        ]);
        $pemohon = User::factory()->create([
            'name' => 'Pemohon PBI12 QA',
            'nama_lengkap' => 'Pemohon PBI12 QA',
            'nomor_induk' => '102022400892',
            'email' => 'pemohon.pbi12.qa@student.telkomuniversity.ac.id',
            'role' => User::ROLE_PEMOHON,
        ]);

        $tiketAntrean = TiketPengujian::create([
            'nomor_tiket' => 'TLY-QA-PBI12-01',
            'user_id' => $pemohon->id,
            'nama_pemohon' => $pemohon->displayName(),
            'nim_nip' => $pemohon->nomor_induk,
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'nama_sampel' => 'Larutan Uji Kontaminasi',
            'jenis_sampel' => 'fisik',
            'instrumen' => 'Spectrometer ICP-OES',
            'laboratorium' => 'Lab Kimia Analisis',
            'status' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'received_at' => now()->subHour(),
            'tanggal_uji' => now()->toDateString(),
            'submitted_at' => now()->subHours(2),
        ]);

        // Alasan kosong/spasi saja ditolak validasi dan status tidak berubah
        $this->actingAs($laboran)
            ->from(route('laboran.antrean.index'))
            ->post(route('laboran.antrean.tolak', $tiketAntrean->nomor_tiket), [
                'alasan_penolakan' => '   ',
            ])
            ->assertRedirect(route('laboran.antrean.index'))
            ->assertSessionHasErrors('alasan_penolakan');

        $this->assertSame(TiketPengujian::STATUS_DALAM_ANTREAN, $tiketAntrean->fresh()->status);

        // Tolak dari status Dalam Antrean dengan mempertahankan filter tugas_saya/status
        $alasan = 'Konsentrasi sampel di luar rentang kalibrasi instrumen ICP-OES.';
        $this->actingAs($laboran)
            ->post(route('laboran.antrean.tolak', $tiketAntrean->nomor_tiket), [
                'alasan_penolakan' => $alasan,
                'status' => 'antrean',
            ])
            ->assertRedirect(route('laboran.antrean.index', ['status' => 'antrean']))
            ->assertSessionHas('status');

        $tiketAntrean->refresh();
        $this->assertSame(TiketPengujian::STATUS_DITOLAK, $tiketAntrean->status);
        $this->assertSame($alasan, $tiketAntrean->alasan_penolakan);
        $this->assertNotNull($tiketAntrean->rejected_at);

        $this->assertDatabaseHas('audit_trails', [
            'tiket_pengujian_id' => $tiketAntrean->id,
            'aksi' => AuditTrail::AKSI_TOLAK_SAMPEL,
            'status_lama' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'status_baru' => TiketPengujian::STATUS_DITOLAK,
        ]);

        // Notifikasi penolakan hanya dikirim satu kali oleh TiketPengujian::booted()
        $this->assertSame(1, $pemohon->notifications()->count());

        // Tiket yang ditolak keluar dari baris tabel antrean aktif Laboran
        $this->actingAs($laboran)
            ->get(route('laboran.antrean.index'))
            ->assertOk()
            ->assertDontSee('dusk="row-antrean-' . $tiketAntrean->nomor_tiket . '"', false);

        // Pemohon melihat status Ditolak & alasan penolakan jelas di /home serta detail tiket
        $this->actingAs($pemohon)
            ->get(route('home'))
            ->assertOk()
            ->assertSee($tiketAntrean->nomor_tiket)
            ->assertSee('dusk="alasan-penolakan-' . $tiketAntrean->nomor_tiket . '"', false)
            ->assertSee($alasan);

        $this->actingAs($pemohon)
            ->get(route('pengajuan.show', $tiketAntrean->nomor_tiket))
            ->assertOk()
            ->assertSee($alasan);
    }
}
