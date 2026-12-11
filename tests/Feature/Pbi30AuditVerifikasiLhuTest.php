<?php

namespace Tests\Feature;

use App\Models\AuditTrail;
use App\Models\DokumenHasil;
use App\Models\TiketPengujian;
use App\Models\User;
use App\Services\DokumenHasilUjiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class Pbi30AuditVerifikasiLhuTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role, string $email, string $name = 'Pengguna Uji'): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'role' => $role,
        ]);
    }

    private function buatTiket(string $nomor, string $status = TiketPengujian::STATUS_SELESAI): TiketPengujian
    {
        return TiketPengujian::create([
            'nomor_tiket' => $nomor,
            'nama_pemohon' => 'Pemohon Uji Audit',
            'nim_nip' => '102022400111',
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'nama_sampel' => 'Sampel Uji Audit',
            'instrumen' => 'Spektrofotometer UV-Vis Uji',
            'laboratorium' => 'Lab Uji Audit',
            'status' => $status,
            'tanggal_uji' => now()->toDateString(),
        ]);
    }

    private function buatLog(TiketPengujian $tiket, string $aksi, ?User $aktor = null, $waktu = null): AuditTrail
    {
        $log = AuditTrail::create([
            'tiket_pengujian_id' => $tiket->id,
            'user_id' => $aktor ? $aktor->id : null,
            'nama_aktor' => $aktor ? $aktor->name : 'Sistem',
            'aksi' => $aksi,
            'status_lama' => TiketPengujian::STATUS_MENUNGGU,
            'status_baru' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'berkas_lama' => TiketPengujian::STATUS_MENUNGGU,
            'berkas_baru' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'ukuran_bytes' => 0,
            'versi' => 1,
            'keterangan' => 'Log uji filter audit trail.',
        ]);

        if ($waktu) {
            $log->created_at = $waktu;
            $log->save();
        }

        return $log;
    }

    private function idLog($logs): array
    {
        $ids = $logs->pluck('id')->all();
        sort($ids);

        return $ids;
    }

    /**
     * SPK-30: /admin/audit-log mengarah ke halaman audit trail untuk Administrator.
     */
    public function test_audit_log_mengalihkan_admin_ke_halaman_audit_trail(): void
    {
        $admin = $this->createUserWithRole(
            User::ROLE_ADMIN,
            'admin.auditlog@telkomuniversity.ac.id'
        );

        $this->actingAs($admin)
            ->get('/admin/audit-log')
            ->assertRedirect('/admin/audit-trail');
    }

    /**
     * SPK-30: non-admin tidak boleh mengakses /admin/audit-log.
     */
    public function test_audit_log_ditolak_untuk_non_admin(): void
    {
        $laboran = $this->createUserWithRole(
            User::ROLE_LABORAN,
            'laboran.auditlog@telkomuniversity.ac.id'
        );

        $pemohon = $this->createUserWithRole(
            User::ROLE_PEMOHON,
            'pemohon.auditlog@student.telkomuniversity.ac.id'
        );

        $this->actingAs($laboran)
            ->get('/admin/audit-log')
            ->assertStatus(403);

        $this->actingAs($pemohon)
            ->get('/admin/audit-log')
            ->assertStatus(403);
    }

    /**
     * SPK-30: pengunjung yang belum login diarahkan ke halaman login.
     */
    public function test_audit_log_mewajibkan_login(): void
    {
        $this->get('/admin/audit-log')
            ->assertRedirect(route('login'));
    }

    /**
     * SPK-30 (AC 1): filter jenis aksi hanya menampilkan log dengan aksi terpilih.
     */
    public function test_filter_aksi_hanya_menampilkan_log_dengan_aksi_terpilih(): void
    {
        $admin = $this->createUserWithRole(
            User::ROLE_ADMIN,
            'admin.filteraksi@telkomuniversity.ac.id'
        );

        $tiket = $this->buatTiket('TLY-AUDIT-001');

        $this->buatLog($tiket, AuditTrail::AKSI_TERIMA_FISIK);
        $logUnggah = $this->buatLog($tiket, AuditTrail::AKSI_UNGGAH);

        $this->actingAs($admin)
            ->get(route('admin.audit-trail.index', [
                'aksi' => AuditTrail::AKSI_UNGGAH,
            ]))
            ->assertStatus(200)
            ->assertViewHas('logs', function ($logs) use ($logUnggah) {
                return $this->idLog($logs) === [$logUnggah->id];
            });
    }

    /**
     * SPK-30 (AC 1): filter aktor hanya menampilkan log milik aktor terpilih.
     */
    public function test_filter_aktor_hanya_menampilkan_log_milik_aktor_terpilih(): void
    {
        $admin = $this->createUserWithRole(
            User::ROLE_ADMIN,
            'admin.filteraktor@telkomuniversity.ac.id',
            'Admin Filter'
        );

        $laboranA = $this->createUserWithRole(
            User::ROLE_LABORAN,
            'laboran.a@telkomuniversity.ac.id',
            'Laboran A'
        );

        $laboranB = $this->createUserWithRole(
            User::ROLE_LABORAN,
            'laboran.b@telkomuniversity.ac.id',
            'Laboran B'
        );

        $tiket = $this->buatTiket('TLY-AUDIT-002');

        $logA = $this->buatLog(
            $tiket,
            AuditTrail::AKSI_TERIMA_FISIK,
            $laboranA
        );

        $this->buatLog(
            $tiket,
            AuditTrail::AKSI_PROSES_MESIN,
            $laboranB
        );

        $this->actingAs($admin)
            ->get(route('admin.audit-trail.index', [
                'user_id' => $laboranA->id,
            ]))
            ->assertStatus(200)
            ->assertViewHas('logs', function ($logs) use ($logA) {
                return $this->idLog($logs) === [$logA->id];
            });
    }

    /**
     * SPK-30 (AC 1): filter rentang tanggal membatasi log berdasarkan waktu pencatatan.
     */
    public function test_filter_tanggal_membatasi_log_berdasarkan_rentang_waktu(): void
    {
        $admin = $this->createUserWithRole(
            User::ROLE_ADMIN,
            'admin.filtertanggal@telkomuniversity.ac.id'
        );

        $tiket = $this->buatTiket('TLY-AUDIT-003');

        $logLama = $this->buatLog(
            $tiket,
            AuditTrail::AKSI_TERIMA_FISIK,
            null,
            now()->subDays(10)
        );

        $logBaru = $this->buatLog(
            $tiket,
            AuditTrail::AKSI_PROSES_MESIN,
            null,
            now()
        );

        $this->actingAs($admin)
            ->get(route('admin.audit-trail.index', [
                'start_date' => now()->subDays(2)->toDateString(),
            ]))
            ->assertViewHas('logs', function ($logs) use ($logBaru) {
                return $this->idLog($logs) === [$logBaru->id];
            });

        $this->actingAs($admin)
            ->get(route('admin.audit-trail.index', [
                'end_date' => now()->subDays(5)->toDateString(),
            ]))
            ->assertViewHas('logs', function ($logs) use ($logLama) {
                return $this->idLog($logs) === [$logLama->id];
            });
    }

    /**
     * SPK-30 (AC 1): kombinasi filter bekerja bersamaan.
     */
    public function test_kombinasi_filter_aksi_aktor_dan_tanggal_bekerja_bersamaan(): void
    {
        $admin = $this->createUserWithRole(
            User::ROLE_ADMIN,
            'admin.kombinasi@telkomuniversity.ac.id'
        );

        $laboran = $this->createUserWithRole(
            User::ROLE_LABORAN,
            'laboran.kombinasi@telkomuniversity.ac.id',
            'Laboran Kombinasi'
        );

        $tiket = $this->buatTiket('TLY-AUDIT-004');

        $logTarget = $this->buatLog(
            $tiket,
            AuditTrail::AKSI_UNGGAH,
            $laboran,
            now()
        );

        $this->buatLog(
            $tiket,
            AuditTrail::AKSI_UNGGAH,
            null,
            now()
        );

        $this->buatLog(
            $tiket,
            AuditTrail::AKSI_UNGGAH,
            $laboran,
            now()->subDays(10)
        );

        $this->buatLog(
            $tiket,
            AuditTrail::AKSI_PROSES_MESIN,
            $laboran,
            now()
        );

        $this->actingAs($admin)
            ->get(route('admin.audit-trail.index', [
                'aksi' => AuditTrail::AKSI_UNGGAH,
                'user_id' => $laboran->id,
                'start_date' => now()->subDays(2)->toDateString(),
            ]))
            ->assertViewHas('logs', function ($logs) use ($logTarget) {
                return $this->idLog($logs) === [$logTarget->id];
            });
    }

    /**
     * SPK-30: nilai filter yang tidak valid diabaikan dan tidak menyebabkan error.
     */
    public function test_nilai_filter_tidak_valid_diabaikan(): void
    {
        $admin = $this->createUserWithRole(
            User::ROLE_ADMIN,
            'admin.invalid@telkomuniversity.ac.id'
        );

        $tiket = $this->buatTiket('TLY-AUDIT-005');

        $log1 = $this->buatLog($tiket, AuditTrail::AKSI_TERIMA_FISIK);
        $log2 = $this->buatLog($tiket, AuditTrail::AKSI_UNGGAH);

        $semua = [$log1->id, $log2->id];
        sort($semua);

        $this->actingAs($admin)
            ->get(route('admin.audit-trail.index', [
                'start_date' => 'bukan-tanggal',
                'end_date' => '2026-13-45',
                'aksi' => 'AKSI_YANG_TIDAK_ADA',
                'user_id' => 'abc',
            ]))
            ->assertStatus(200)
            ->assertViewHas('logs', function ($logs) use ($semua) {
                return $this->idLog($logs) === $semua;
            });
    }

    /**
     * Membuat dokumen uji beserta file terenkripsi di private storage.
     */
    private function buatDokumen(
        TiketPengujian $tiket,
        int $versi = 1,
        ?string $checksum = null
    ): DokumenHasil {
        $isiAsli = 'isi-lhu-' . $tiket->nomor_tiket;

        $checksumAktual = hash('sha256', $isiAsli);

        $pathBerkas = 'private/dokumen_hasil/'
            . $tiket->nomor_tiket
            . '/rahasia-uji.pdf.enc';

        $isiTerenkripsi = Crypt::encrypt($isiAsli);

        DokumenHasilUjiService::putPrivateFile(
            $pathBerkas,
            $isiTerenkripsi
        );

        return DokumenHasil::create([
            'tiket_pengujian_id' => $tiket->id,
            'nama_berkas_asli' => 'LHU-RAHASIA-UJI.pdf',
            'path_berkas' => $pathBerkas,
            'ekstensi' => 'PDF',
            'mime_type' => 'application/pdf',
            'ukuran_bytes' => strlen($isiAsli),
            'versi' => $versi,
            'catatan_laboran' => 'Catatan internal laboran uji.',
            'enkripsi_algoritma' => DokumenHasil::ENKRIPSI_DEFAULT,
            'sha256_checksum' => $checksum ?? $checksumAktual,
        ]);
    }

    /**
     * SPK-30 (AC 2): LHU sah menampilkan metadata dan potongan hash tanpa membocorkan isi berkas.
     */
    public function test_verifikasi_lhu_publik_menampilkan_status_sah_tanpa_membocorkan_berkas(): void
    {
        $tiket = $this->buatTiket(
            'TLY-VERIF-001',
            TiketPengujian::STATUS_SELESAI
        );

        $checksum = hash('sha256', 'isi-lhu-TLY-VERIF-001');

        $this->buatDokumen($tiket, 2, $checksum);

        $this->assertGuest();

        $this->get('/verifikasi-lhu/TLY-VERIF-001')
            ->assertStatus(200)
            ->assertSee('LHU SAH')
            ->assertSee('Spektrofotometer UV-Vis Uji')
            ->assertSee('v2')
            ->assertSee(strtoupper(substr($checksum, 0, 12)))
            ->assertDontSee($checksum)
            ->assertDontSee('LHU-RAHASIA-UJI.pdf')
            ->assertDontSee('rahasia-uji')
            ->assertDontSee('Pemohon Uji Audit')
            ->assertDontSee('Catatan internal laboran uji.');
    }

    /**
     * SPK-30: nomor tiket yang tidak ada dinyatakan tidak dapat diverifikasi.
     */
    public function test_verifikasi_lhu_nomor_tiket_tidak_ditemukan_tidak_sah(): void
    {
        $this->get('/verifikasi-lhu/TLY-TIDAK-ADA')
            ->assertStatus(404)
            ->assertDontSee('LHU SAH');
    }

    /**
     * SPK-30: tiket tanpa dokumen hasil uji tidak dinyatakan sah.
     */
    public function test_verifikasi_lhu_tiket_tanpa_dokumen_tidak_sah(): void
    {
        $this->buatTiket(
            'TLY-VERIF-002',
            TiketPengujian::STATUS_SELESAI
        );

        $this->get('/verifikasi-lhu/TLY-VERIF-002')
            ->assertStatus(404)
            ->assertDontSee('LHU SAH');
    }

    /**
     * SPK-30: tiket yang belum selesai tidak dinyatakan sah meski dokumen tercatat.
     */
    public function test_verifikasi_lhu_tiket_belum_selesai_tidak_sah(): void
    {
        $tiket = $this->buatTiket(
            'TLY-VERIF-003',
            TiketPengujian::STATUS_SEDANG_DIUJI
        );

        $this->buatDokumen($tiket);

        $this->get('/verifikasi-lhu/TLY-VERIF-003')
            ->assertStatus(404)
            ->assertDontSee('LHU SAH');
    }

    /**
     * SPK-30: endpoint publik dibatasi throttle 60 permintaan per menit.
     */
    public function test_verifikasi_lhu_dibatasi_throttle(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->get('/verifikasi-lhu/TLY-THROTTLE')
                ->assertStatus(404);
        }

        $this->get('/verifikasi-lhu/TLY-THROTTLE')
            ->assertStatus(429);
    }
}
