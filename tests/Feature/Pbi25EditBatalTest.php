<?php

namespace Tests\Feature;

use App\Models\AuditTrail;
use App\Models\MesinLab;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi25EditBatalTest extends TestCase
{
    use RefreshDatabase;

    private $pemilik;
    private $pemohonLain;
    private $laboran;
    private $admin;
    private $mesin;
    private $mesinCadangan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemilik = User::factory()->create([
            'name' => 'Giri Pulung Nugroho',
            'nama_lengkap' => 'Giri Pulung Nugroho',
            'email' => 'giri.pemilik@telkomuniversity.ac.id',
            'role' => User::ROLE_PEMOHON,
        ]);

        $this->pemohonLain = User::factory()->create([
            'name' => 'Pemohon Lain',
            'nama_lengkap' => 'Pemohon Lain',
            'email' => 'orang.lain@telkomuniversity.ac.id',
            'role' => User::ROLE_PEMOHON,
        ]);

        $this->laboran = User::factory()->create([
            'name' => 'Laboran Uji',
            'nama_lengkap' => 'Laboran Uji',
            'email' => 'laboran.spk25@telkomuniversity.ac.id',
            'role' => User::ROLE_LABORAN,
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Admin Lab',
            'nama_lengkap' => 'Admin Lab',
            'email' => 'admin.spk25@telkomuniversity.ac.id',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->mesin = MesinLab::create([
            'nama_mesin' => 'Spektrofotometer UV-Vis SPK25',
            'kategori_layanan' => 'Material & Kimia Terapan',
            'laboratorium' => 'Lab Kimia Terpadu Telkom University',
            'status_mesin' => MesinLab::STATUS_AKTIF,
            'kuota_harian' => 1,
            'estimasi_sla_hari' => 2,
            'sop_penyiapan' => 'Gunakan vial kaca 5 mL.',
        ]);

        $this->mesinCadangan = MesinLab::create([
            'nama_mesin' => 'Cluster GPU Simulasi SPK25',
            'kategori_layanan' => 'Simulasi & Komputasi Riset',
            'laboratorium' => 'Lab Komputasi Lanjut',
            'status_mesin' => MesinLab::STATUS_AKTIF,
            'kuota_harian' => 4,
            'estimasi_sla_hari' => 1,
            'sop_penyiapan' => 'Siapkan tautan cloud terbuka.',
        ]);
    }

    private function createTicket(array $overrides = []): TiketPengujian
    {
        return TiketPengujian::create(array_merge([
            'nomor_tiket' => 'TLY-20261208-001',
            'user_id' => $this->pemilik->id,
            'nama_pemohon' => 'Giri Pulung Nugroho',
            'nim_nip' => '102022400284',
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'mesin_lab_id' => $this->mesin->id,
            'nama_sampel' => 'Larutan Uji Awal',
            'deskripsi_sampel' => 'Larutan bening 10 mL.',
            'tujuan_pengujian' => 'Pengujian absorbansi awal.',
            'jenis_sampel' => 'fisik',
            'tautan_file_cloud' => null,
            'instrumen' => $this->mesin->nama_mesin,
            'laboratorium' => $this->mesin->laboratorium,
            'status' => TiketPengujian::STATUS_MENUNGGU,
            'tanggal_uji' => now()->addDay()->toDateString(),
            'barcode_token' => 'TOKEN-SPK25-001',
            'submitted_at' => now(),
        ], $overrides));
    }

    private function validUpdatePayload(array $overrides = []): array
    {
        return array_merge([
            'nama_pemohon' => 'Giri Pulung Nugroho',
            'nim_nip' => '102022400284',
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'mesin_lab_id' => $this->mesinCadangan->id,
            'nama_sampel' => 'Dataset Simulasi Revisi',
            'deskripsi_sampel' => 'Berkas mesh 3D yang sudah diperbarui.',
            'tujuan_pengujian' => 'Simulasi CFD lanjutan setelah revisi mesh.',
            'jenis_sampel' => 'digital',
            'tautan_file_cloud' => 'https://drive.google.com/drive/folders/revisi-spk25',
            'tanggal_uji' => now()->addDays(2)->toDateString(),
        ], $overrides);
    }

    public function test_pemilik_dapat_edit_pengajuan_saat_menunggu_verifikasi_dan_tercatat_di_audit_trail(): void
    {
        $tiket = $this->createTicket();

        $editPage = $this->actingAs($this->pemilik)->get(route('pengajuan.edit', $tiket->nomor_tiket));
        $editPage->assertStatus(200);
        $editPage->assertSee('Edit Pengajuan Uji Lab');
        $editPage->assertSee($tiket->nomor_tiket);
        $editPage->assertDontSee('<style>', false);

        $payload = $this->validUpdatePayload();
        $response = $this->actingAs($this->pemilik)->put(route('pengajuan.update', $tiket->nomor_tiket), $payload);

        $response->assertRedirect(route('pengajuan.show', $tiket->nomor_tiket));
        $response->assertSessionHas('status');

        $tiket->refresh();
        $this->assertEquals('Dataset Simulasi Revisi', $tiket->nama_sampel);
        $this->assertEquals('digital', $tiket->jenis_sampel);
        $this->assertEquals('https://drive.google.com/drive/folders/revisi-spk25', $tiket->tautan_file_cloud);
        $this->assertEquals($this->mesinCadangan->id, $tiket->mesin_lab_id);
        $this->assertEquals($this->mesinCadangan->nama_mesin, $tiket->instrumen);
        $this->assertEquals(TiketPengujian::STATUS_MENUNGGU, $tiket->status);

        $audit = AuditTrail::where('tiket_pengujian_id', $tiket->id)
            ->where('aksi', AuditTrail::AKSI_EDIT_PENGAJUAN)
            ->first();

        $this->assertNotNull($audit);
        $this->assertEquals('Perubahan Pengajuan Sampel', $audit->actionLabel());
        $this->assertEquals(TiketPengujian::STATUS_MENUNGGU, $audit->status_lama);
        $this->assertEquals(TiketPengujian::STATUS_MENUNGGU, $audit->status_baru);
    }

    public function test_pemilik_tetap_dapat_edit_pengajuan_meski_kuota_slot_sendiri_sudah_penuh(): void
    {
        $tanggalUji = now()->addDay()->toDateString();
        $tiket = $this->createTicket([
            'tanggal_uji' => $tanggalUji,
        ]);

        // Kuota mesin = 1 dan sedang ditempati tiket ini sendiri
        $this->assertEquals(0, $this->mesin->sisaKuotaHarian($tanggalUji));

        $payload = $this->validUpdatePayload([
            'mesin_lab_id' => $this->mesin->id,
            'tanggal_uji' => $tanggalUji,
            'jenis_sampel' => 'fisik',
            'tautan_file_cloud' => null,
            'nama_sampel' => 'Larutan Uji Revisi Konsentrasi',
        ]);

        $response = $this->actingAs($this->pemilik)->put(route('pengajuan.update', $tiket->nomor_tiket), $payload);

        $response->assertRedirect(route('pengajuan.show', $tiket->nomor_tiket));
        $this->assertEquals('Larutan Uji Revisi Konsentrasi', $tiket->fresh()->nama_sampel);
    }

    public function test_pemilik_dapat_membatalkan_pengajuan_dan_membebaskan_kuota_serta_tercatat_di_audit_trail(): void
    {
        $tanggalUji = now()->addDay()->toDateString();
        $tiket = $this->createTicket([
            'tanggal_uji' => $tanggalUji,
        ]);

        $this->assertEquals(0, $this->mesin->sisaKuotaHarian($tanggalUji));

        $response = $this->actingAs($this->pemilik)->post(route('pengajuan.cancel', $tiket->nomor_tiket), [
            'alasan_pembatalan' => 'Sampel perlu preparasi ulang di lab.',
        ]);

        $response->assertRedirect(route('pengajuan.show', $tiket->nomor_tiket));
        $response->assertSessionHas('status');

        $tiket->refresh();
        $this->assertEquals(TiketPengujian::STATUS_DIBATALKAN, $tiket->status);
        $this->assertFalse($tiket->canBeEditedOrCancelledBy($this->pemilik));

        // Kuota harian pada tanggal tersebut otomatis terbebas
        $this->assertEquals(1, $this->mesin->sisaKuotaHarian($tanggalUji));

        $audit = AuditTrail::where('tiket_pengujian_id', $tiket->id)
            ->where('aksi', AuditTrail::AKSI_BATAL_PENGAJUAN)
            ->first();

        $this->assertNotNull($audit);
        $this->assertEquals('Pembatalan Pengajuan Sampel', $audit->actionLabel());
        $this->assertEquals(TiketPengujian::STATUS_MENUNGGU, $audit->status_lama);
        $this->assertEquals(TiketPengujian::STATUS_DIBATALKAN, $audit->status_baru);
        $this->assertStringContainsString('Sampel perlu preparasi ulang di lab.', $audit->keterangan);

        // Pemohon lain dapat mengajukan tiket baru menggunakan kuota yang sudah dibebaskan
        $rebookResponse = $this->actingAs($this->pemohonLain)->post(route('pengajuan.store'), [
            'nama_pemohon' => 'Pemohon Lain',
            'nim_nip' => '102022400299',
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'mesin_lab_id' => $this->mesin->id,
            'nama_sampel' => 'Sampel Pengganti Kuota',
            'deskripsi_sampel' => 'Vial kaca 10 mL.',
            'tujuan_pengujian' => 'Uji optik UV-Vis.',
            'jenis_sampel' => 'fisik',
            'tanggal_uji' => $tanggalUji,
        ]);

        $rebookResponse->assertRedirect();
        $this->assertEquals(0, $this->mesin->sisaKuotaHarian($tanggalUji));
    }

    public function test_non_pemilik_ditolak_403_untuk_edit_update_dan_cancel(): void
    {
        $tiket = $this->createTicket();
        $payload = $this->validUpdatePayload();

        foreach ([$this->pemohonLain, $this->laboran, $this->admin] as $aktor) {
            $this->actingAs($aktor)
                ->get(route('pengajuan.edit', $tiket->nomor_tiket))
                ->assertStatus(403);

            $this->actingAs($aktor)
                ->put(route('pengajuan.update', $tiket->nomor_tiket), $payload)
                ->assertStatus(403);

            $this->actingAs($aktor)
                ->post(route('pengajuan.cancel', $tiket->nomor_tiket))
                ->assertStatus(403);
        }

        $tiket->refresh();
        $this->assertEquals('Larutan Uji Awal', $tiket->nama_sampel);
        $this->assertEquals(TiketPengujian::STATUS_MENUNGGU, $tiket->status);
    }

    /**
     * @dataProvider nonEditableStatusProvider
     */
    public function test_status_selain_menunggu_verifikasi_ditolak_403_untuk_edit_update_dan_cancel(string $status): void
    {
        $tiket = $this->createTicket([
            'nomor_tiket' => 'TLY-20261208-' . substr(md5($status), 0, 4),
            'status' => $status,
        ]);

        $this->assertFalse($tiket->canBeEditedOrCancelledBy($this->pemilik));

        $this->actingAs($this->pemilik)
            ->get(route('pengajuan.edit', $tiket->nomor_tiket))
            ->assertStatus(403);

        $this->actingAs($this->pemilik)
            ->put(route('pengajuan.update', $tiket->nomor_tiket), $this->validUpdatePayload())
            ->assertStatus(403);

        $this->actingAs($this->pemilik)
            ->post(route('pengajuan.cancel', $tiket->nomor_tiket))
            ->assertStatus(403);

        $this->assertEquals($status, $tiket->fresh()->status);
    }

    public function nonEditableStatusProvider(): array
    {
        return [
            'Dalam Antrean' => [TiketPengujian::STATUS_DALAM_ANTREAN],
            'Sedang Diuji' => [TiketPengujian::STATUS_SEDANG_DIUJI],
            'Selesai' => [TiketPengujian::STATUS_SELESAI],
            'Ditolak' => [TiketPengujian::STATUS_DITOLAK],
            'Dibatalkan' => [TiketPengujian::STATUS_DIBATALKAN],
        ];
    }

    public function test_halaman_detail_menampilkan_partial_edit_dan_batal_sesuai_hak_dan_status(): void
    {
        $tiketMenunggu = $this->createTicket(['nomor_tiket' => 'TLY-20261208-010']);

        $showOwner = $this->actingAs($this->pemilik)->get(route('pengajuan.show', $tiketMenunggu->nomor_tiket));
        $showOwner->assertStatus(200);
        $showOwner->assertSee('btn-edit-pengajuan');
        $showOwner->assertSee('btn-batal-pengajuan');
        $showOwner->assertSee('modal-batal-pengajuan');
        $showOwner->assertDontSee('<style>', false);

        $showLaboran = $this->actingAs($this->laboran)->get(route('pengajuan.show', $tiketMenunggu->nomor_tiket));
        $showLaboran->assertStatus(200);
        $showLaboran->assertDontSee('btn-edit-pengajuan');
        $showLaboran->assertDontSee('btn-batal-pengajuan');

        $tiketAntrean = $this->createTicket([
            'nomor_tiket' => 'TLY-20261208-011',
            'status' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'barcode_token' => 'TOKEN-SPK25-011',
        ]);
        $showAntrean = $this->actingAs($this->pemilik)->get(route('pengajuan.show', $tiketAntrean->nomor_tiket));
        $showAntrean->assertStatus(200);
        $showAntrean->assertDontSee('btn-edit-pengajuan');
        $showAntrean->assertDontSee('btn-batal-pengajuan');

        $tiketBatal = $this->createTicket([
            'nomor_tiket' => 'TLY-20261208-012',
            'status' => TiketPengujian::STATUS_DIBATALKAN,
            'barcode_token' => 'TOKEN-SPK25-012',
        ]);
        $showBatal = $this->actingAs($this->pemilik)->get(route('pengajuan.show', $tiketBatal->nomor_tiket));
        $showBatal->assertStatus(200);
        $showBatal->assertSee('Status: Dibatalkan');
        $showBatal->assertDontSee('btn-edit-pengajuan');
    }
}
