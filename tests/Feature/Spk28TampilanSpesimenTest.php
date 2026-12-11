<?php

namespace Tests\Feature;

use App\Models\AuditTrail;
use App\Models\DokumenHasil;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Spk28TampilanSpesimenTest extends TestCase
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

    private function createTiket(string $nomorTiket, User $pemohon, array $overrides = []): TiketPengujian
    {
        return TiketPengujian::create(array_merge([
            'nomor_tiket' => $nomorTiket,
            'user_id' => $pemohon->id,
            'nama_pemohon' => $pemohon->displayName(),
            'nim_nip' => '102022400281',
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'nama_sampel' => 'Sampel UI ' . $nomorTiket,
            'jenis_sampel' => 'fisik',
            'instrumen' => 'XRD Diffractometer',
            'laboratorium' => 'Lab Material Maju',
            'status' => TiketPengujian::STATUS_SELESAI,
            'tanggal_uji' => now()->toDateString(),
            'submitted_at' => now()->subDays(2),
            'received_at' => now()->subDay(),
            'testing_at' => now()->subHours(5),
            'completed_at' => now()->subHour(),
        ], $overrides));
    }

    public function test_detail_tiket_menampilkan_status_menunggu_pengambilan_dan_tombol_khusus_laboran(): void
    {
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.ui28@telkomuniversity.ac.id', 'Laboran UI 28');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.ui28@student.telkomuniversity.ac.id', 'Pemohon UI 28');
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.ui28@telkomuniversity.ac.id', 'Admin UI 28');

        $tiket = $this->createTiket('TLY-SPK28-UI-01', $pemohon);

        DokumenHasil::create([
            'tiket_pengujian_id' => $tiket->id,
            'uploaded_by' => $laboran->id,
            'nama_berkas_asli' => 'LHU-SPK28-01.pdf',
            'path_berkas' => 'private/dokumen_hasil/TLY-SPK28-UI-01/v1.pdf.enc',
            'ekstensi' => 'PDF',
            'mime_type' => 'application/pdf',
            'ukuran_bytes' => 2048,
            'versi' => 1,
            'enkripsi_algoritma' => DokumenHasil::ENKRIPSI_DEFAULT,
            'sha256_checksum' => hash('sha256', 'LHU-SPK28-01.pdf'),
        ]);

        // Laboran melihat badge Menunggu Pengambilan + tombol konfirmasi + SPK-17 diskusi & LHU tetap utuh
        $this->actingAs($laboran)
            ->get(route('pengajuan.show', $tiket->nomor_tiket))
            ->assertOk()
            ->assertDontSee('<style>', false)
            ->assertSee('dusk="blok-pengambilan-spesimen"', false)
            ->assertSee('dusk="badge-specimen-pending"', false)
            ->assertSee('Menunggu Pengambilan')
            ->assertSee('dusk="btn-konfirmasi-pengambilan"', false)
            ->assertSee(route('laboran.antrean.konfirmasi-pengambilan', $tiket->nomor_tiket), false)
            ->assertSee('dusk="section-diskusi-tiket"', false)
            ->assertSee('dusk="card-btn-unduh-lhu"', false);

        // Pemohon & Admin melihat status menunggu pengambilan tanpa tombol konfirmasi laboran
        $this->actingAs($pemohon)
            ->get(route('pengajuan.show', $tiket->nomor_tiket))
            ->assertOk()
            ->assertSee('dusk="badge-specimen-pending"', false)
            ->assertDontSee('dusk="btn-konfirmasi-pengambilan"', false)
            ->assertSee('dusk="section-diskusi-tiket"', false);

        $this->actingAs($admin)
            ->get(route('pengajuan.show', $tiket->nomor_tiket))
            ->assertOk()
            ->assertSee('dusk="badge-specimen-pending"', false)
            ->assertDontSee('dusk="btn-konfirmasi-pengambilan"', false);
    }

    public function test_detail_tiket_menampilkan_status_sudah_diambil_waktu_konfirmasi_dark_mode_dan_riwayat_audit(): void
    {
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.ret28@telkomuniversity.ac.id', 'Galuh Petugas');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.ret28@student.telkomuniversity.ac.id', 'Bima Pemohon');

        $tiket = $this->createTiket('TLY-SPK28-UI-02', $pemohon);

        $this->actingAs($laboran)
            ->post(route('laboran.antrean.konfirmasi-pengambilan', $tiket->nomor_tiket))
            ->assertRedirect(route('pengajuan.show', $tiket->nomor_tiket));

        $tiket->refresh();
        $expectedTime = $tiket->specimen_returned_at->translatedFormat('d F Y, H:i') . ' WIB';

        // Pemohon melihat badge Sudah Diambil, waktu konfirmasi, class Dark Mode, dan riwayat aktivitas
        $this->actingAs($pemohon)
            ->get(route('pengajuan.show', $tiket->nomor_tiket))
            ->assertOk()
            ->assertDontSee('<style>', false)
            ->assertSee('dusk="badge-specimen-returned"', false)
            ->assertSee('Sudah Diambil')
            ->assertSee('dusk="text-specimen-returned-at"', false)
            ->assertSee($expectedTime)
            ->assertSee('dark:bg-emerald-950/50', false)
            ->assertSee('dark:border-emerald-800', false)
            ->assertSee('dark:text-emerald-200', false)
            ->assertSee('Konfirmasi Pengambilan Sisa Spesimen')
            ->assertDontSee('dusk="btn-konfirmasi-pengambilan"', false);

        // Setelah dikonfirmasi, Laboran juga tidak lagi melihat tombol konfirmasi ulang
        $this->actingAs($laboran)
            ->get(route('pengajuan.show', $tiket->nomor_tiket))
            ->assertOk()
            ->assertSee('dusk="badge-specimen-returned"', false)
            ->assertDontSee('dusk="btn-konfirmasi-pengambilan"', false);
    }

    public function test_detail_tiket_menampilkan_status_sesuai_untuk_sampel_digital_belum_selesai_dan_ditolak(): void
    {
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.var28@telkomuniversity.ac.id', 'Laboran Varian');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.var28@student.telkomuniversity.ac.id', 'Pemohon Varian');

        $tiketDigital = $this->createTiket('TLY-SPK28-VAR-01', $pemohon, [
            'jenis_sampel' => 'digital',
            'tautan_file_cloud' => 'https://drive.google.com/drive/folders/spk28-var',
        ]);
        $tiketUji = $this->createTiket('TLY-SPK28-VAR-02', $pemohon, [
            'status' => TiketPengujian::STATUS_SEDANG_DIUJI,
            'completed_at' => null,
        ]);
        $tiketDitolak = $this->createTiket('TLY-SPK28-VAR-03', $pemohon, [
            'status' => TiketPengujian::STATUS_DITOLAK,
            'completed_at' => null,
            'rejected_at' => now(),
            'alasan_penolakan' => 'Sampel tidak memenuhi syarat SOP.',
        ]);

        $this->actingAs($laboran)
            ->get(route('pengajuan.show', $tiketDigital->nomor_tiket))
            ->assertOk()
            ->assertSee('dusk="badge-specimen-digital"', false)
            ->assertSee('Tidak Berlaku (Berkas Digital)')
            ->assertDontSee('dusk="btn-konfirmasi-pengambilan"', false);

        $this->actingAs($laboran)
            ->get(route('pengajuan.show', $tiketUji->nomor_tiket))
            ->assertOk()
            ->assertSee('dusk="badge-specimen-not-ready"', false)
            ->assertSee('Belum Selesai Diuji')
            ->assertDontSee('dusk="btn-konfirmasi-pengambilan"', false);

        $this->actingAs($laboran)
            ->get(route('pengajuan.show', $tiketDitolak->nomor_tiket))
            ->assertOk()
            ->assertSee('dusk="badge-specimen-rejected"', false)
            ->assertSee('Tidak Berlaku (Pengajuan Ditolak)')
            ->assertDontSee('dusk="btn-konfirmasi-pengambilan"', false);
    }
}
