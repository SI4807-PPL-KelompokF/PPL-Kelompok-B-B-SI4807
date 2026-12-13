<?php

namespace Tests\Feature;

use App\Models\AuditTrail;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Spk28QuickScanBarcodeTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, string $email, string $name): User
    {
        return User::factory()->create([
            'name' => $name,
            'nama_lengkap' => $name,
            'email' => $email,
            'role' => $role,
        ]);
    }

    private function createTiket(string $nomorTiket, ?User $pemohon = null, array $overrides = []): TiketPengujian
    {
        return TiketPengujian::create(array_merge([
            'nomor_tiket' => $nomorTiket,
            'user_id' => $pemohon ? $pemohon->id : null,
            'nama_pemohon' => $pemohon ? $pemohon->displayName() : 'Pemohon Scan SPK-28',
            'nim_nip' => '102022400285',
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'nama_sampel' => 'Sampel Scan ' . $nomorTiket,
            'jenis_sampel' => 'fisik',
            'instrumen' => 'Spektrofotometer UV-Vis',
            'laboratorium' => 'Lab Material Maju',
            'status' => TiketPengujian::STATUS_MENUNGGU,
            'barcode_token' => strtoupper(substr(md5($nomorTiket), 0, 16)),
            'tanggal_uji' => now()->toDateString(),
            'submitted_at' => now()->subDay(),
        ], $overrides));
    }

    public function test_hanya_laboran_yang_dapat_mengakses_quick_scan_antrean(): void
    {
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.scanauth@student.telkomuniversity.ac.id', 'Pemohon Scan Auth');
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.scanauth@telkomuniversity.ac.id', 'Admin Scan Auth');
        $tiket = $this->createTiket('TLY-SCAN-AUTH-01', $pemohon);

        $this->get(route('laboran.antrean.index', ['scan' => $tiket->nomor_tiket]))
            ->assertRedirect(route('login'));

        $this->actingAs($pemohon)
            ->get(route('laboran.antrean.index', ['scan' => $tiket->nomor_tiket]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('laboran.antrean.index', ['scan' => $tiket->nomor_tiket]))
            ->assertForbidden();
    }

    public function test_halaman_antrean_merender_input_quick_scan_autofocus_dan_dark_mode_tanpa_style_inline(): void
    {
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.scanui@telkomuniversity.ac.id', 'Laboran Scan UI');

        $this->actingAs($laboran)
            ->get(route('laboran.antrean.index'))
            ->assertOk()
            ->assertDontSee('<style>', false)
            ->assertDontSee('style="background-color:', false)
            ->assertSee('dusk="section-quick-scan"', false)
            ->assertSee('dusk="form-quick-scan"', false)
            ->assertSee('dusk="input-quick-scan"', false)
            ->assertSee('placeholder="Scan / Ketik Nomor Tiket"', false)
            ->assertSee('autofocus', false)
            ->assertSee('dusk="btn-quick-scan-submit"', false)
            ->assertSee('dark:bg-gray-900', false)
            ->assertSee('dark:border-gray-800', false);
    }

    public function test_quick_scan_menemukan_tiket_valid_berdasarkan_nomor_tiket_dan_barcode_token_tanpa_mengubah_status(): void
    {
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.scanok@telkomuniversity.ac.id', 'Laboran Scan Valid');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.scanok@student.telkomuniversity.ac.id', 'Pemohon Scan Valid');

        $tiketMenunggu = $this->createTiket('TLY-SCAN-2026-001', $pemohon, [
            'status' => TiketPengujian::STATUS_MENUNGGU,
            'barcode_token' => 'TOKENMENUNGGU001',
        ]);
        $tiketSelesai = $this->createTiket('TLY-SCAN-2026-002', $pemohon, [
            'status' => TiketPengujian::STATUS_SELESAI,
            'barcode_token' => 'TOKENSELESAI0002',
            'received_at' => now()->subHours(6),
            'testing_at' => now()->subHours(3),
            'completed_at' => now()->subHour(),
        ]);

        // 1. Scan case-insensitive berdasarkan nomor_tiket untuk tiket Menunggu Verifikasi
        $this->actingAs($laboran)
            ->get(route('laboran.antrean.index', ['scan' => 'tly-scan-2026-001']))
            ->assertOk()
            ->assertSee('dusk="panel-hasil-scan"', false)
            ->assertSee('dusk="scan-result-card"', false)
            ->assertSee($tiketMenunggu->nomor_tiket)
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Buka Detail Tiket')
            ->assertSee(route('pengajuan.show', $tiketMenunggu->nomor_tiket), false);

        // Scan hanya mencari: status tidak otomatis berubah dan tidak ada AuditTrail baru
        $this->assertSame(TiketPengujian::STATUS_MENUNGGU, $tiketMenunggu->fresh()->status);
        $this->assertSame(0, AuditTrail::where('tiket_pengujian_id', $tiketMenunggu->id)->count());

        // 2. Scan berdasarkan barcode_token untuk tiket fisik berstatus Selesai
        $this->actingAs($laboran)
            ->get(route('laboran.antrean.index', ['scan' => 'tokenselesai0002']))
            ->assertOk()
            ->assertSee('dusk="scan-result-card"', false)
            ->assertSee($tiketSelesai->nomor_tiket)
            ->assertSee('Siap Konfirmasi Pengambilan')
            ->assertSee('Buka Tiket &amp; Konfirmasi Pengambilan', false)
            ->assertSee(route('pengajuan.show', $tiketSelesai->nomor_tiket), false);

        $this->assertNull($tiketSelesai->fresh()->specimen_returned_at);
        $this->assertSame(0, AuditTrail::where('tiket_pengujian_id', $tiketSelesai->id)->count());

        // 3. Pencarian parsial yang cocok ke beberapa tiket menampilkan daftar kandidat
        $this->actingAs($laboran)
            ->get(route('laboran.antrean.index', ['scan' => 'TLY-SCAN-2026']))
            ->assertOk()
            ->assertSee('dusk="scan-matches-list"', false)
            ->assertSee('dusk="btn-scan-match-' . $tiketMenunggu->nomor_tiket . '"', false)
            ->assertSee('dusk="btn-scan-match-' . $tiketSelesai->nomor_tiket . '"', false);
    }

    public function test_quick_scan_nomor_tiket_tidak_ditemukan_menampilkan_pesan_kosong(): void
    {
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.scan404@telkomuniversity.ac.id', 'Laboran Scan 404');

        $this->actingAs($laboran)
            ->get(route('laboran.antrean.index', ['scan' => 'TLY-TIDAK-ADA-404']))
            ->assertOk()
            ->assertSee('dusk="panel-hasil-scan"', false)
            ->assertSee('dusk="scan-not-found"', false)
            ->assertSee('Tiket dengan nomor atau token "TLY-TIDAK-ADA-404" tidak ditemukan.', false)
            ->assertSee('dusk="btn-quick-scan-reset"', false);
    }

    public function test_alur_quick_scan_ke_konfirmasi_pengambilan_spesimen_dan_tolak_kondisi_tidak_valid(): void
    {
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.flow28@telkomuniversity.ac.id', 'Galuh Laboran Scan');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.flow28@student.telkomuniversity.ac.id', 'Nadia Pemohon');

        $tiketFisikSelesai = $this->createTiket('TLY-SCAN-FLOW-01', $pemohon, [
            'status' => TiketPengujian::STATUS_SELESAI,
            'completed_at' => now()->subMinutes(45),
        ]);
        $tiketDigitalSelesai = $this->createTiket('TLY-SCAN-FLOW-02', $pemohon, [
            'jenis_sampel' => 'digital',
            'tautan_file_cloud' => 'https://drive.google.com/drive/folders/scan-digital',
            'status' => TiketPengujian::STATUS_SELESAI,
            'completed_at' => now()->subMinutes(45),
        ]);
        $tiketBelumSelesai = $this->createTiket('TLY-SCAN-FLOW-03', $pemohon, [
            'status' => TiketPengujian::STATUS_SEDANG_DIUJI,
            'testing_at' => now()->subMinutes(30),
        ]);

        // 1. Scan tiket fisik selesai -> tampil Siap Konfirmasi Pengambilan
        $this->actingAs($laboran)
            ->get(route('laboran.antrean.index', ['scan' => $tiketFisikSelesai->nomor_tiket]))
            ->assertOk()
            ->assertSee('Siap Konfirmasi Pengambilan');

        // 2. Laboran konfirmasi pengambilan sisa spesimen melalui endpoint resmi
        $this->actingAs($laboran)
            ->post(route('laboran.antrean.konfirmasi-pengambilan', $tiketFisikSelesai->nomor_tiket))
            ->assertRedirect(route('pengajuan.show', $tiketFisikSelesai->nomor_tiket));

        $this->assertNotNull($tiketFisikSelesai->fresh()->specimen_returned_at);
        $this->assertDatabaseHas('audit_trails', [
            'tiket_pengujian_id' => $tiketFisikSelesai->id,
            'aksi' => AuditTrail::AKSI_PENGAMBILAN_SPESIMEN,
            'status_lama' => TiketPengujian::STATUS_SELESAI,
            'status_baru' => TiketPengujian::STATUS_SELESAI,
        ]);

        // 3. Scan ulang tiket yang sama -> status pada hasil scan berubah menjadi Sisa Spesimen Sudah Diambil
        $this->actingAs($laboran)
            ->get(route('laboran.antrean.index', ['scan' => $tiketFisikSelesai->nomor_tiket]))
            ->assertOk()
            ->assertSee('Sisa Spesimen Sudah Diambil')
            ->assertDontSee('Siap Konfirmasi Pengambilan');

        // 4. Konfirmasi berulang, sampel digital, dan tiket belum Selesai semuanya ditolak 422 tanpa AuditTrail tambahan
        $this->actingAs($laboran)
            ->post(route('laboran.antrean.konfirmasi-pengambilan', $tiketFisikSelesai->nomor_tiket))
            ->assertStatus(422);

        $this->actingAs($laboran)
            ->post(route('laboran.antrean.konfirmasi-pengambilan', $tiketDigitalSelesai->nomor_tiket))
            ->assertStatus(422);

        $this->actingAs($laboran)
            ->post(route('laboran.antrean.konfirmasi-pengambilan', $tiketBelumSelesai->nomor_tiket))
            ->assertStatus(422);

        $this->assertSame(
            1,
            AuditTrail::where('tiket_pengujian_id', $tiketFisikSelesai->id)
                ->where('aksi', AuditTrail::AKSI_PENGAMBILAN_SPESIMEN)
                ->count()
        );
        $this->assertNull($tiketDigitalSelesai->fresh()->specimen_returned_at);
        $this->assertNull($tiketBelumSelesai->fresh()->specimen_returned_at);
    }
}
