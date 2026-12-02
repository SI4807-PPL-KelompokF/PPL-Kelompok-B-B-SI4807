<?php

namespace Tests\Feature;

use App\Models\AuditTrail;
use App\Models\MesinLab;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Pbi15AuditTrailTest extends TestCase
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

    private function createTiket(string $nomorTiket, ?User $owner = null, string $status = TiketPengujian::STATUS_SEDANG_DIUJI): TiketPengujian
    {
        return TiketPengujian::create([
            'nomor_tiket' => $nomorTiket,
            'user_id' => $owner ? $owner->id : null,
            'nama_pemohon' => $owner ? $owner->displayName() : 'Pemohon Uji',
            'nim_nip' => '102022400150',
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'nama_sampel' => 'Sampel Uji ' . $nomorTiket,
            'instrumen' => 'Spektrofotometer UV-Vis',
            'laboratorium' => 'Lab Material Maju',
            'jenis_sampel' => 'fisik',
            'status' => $status,
            'tanggal_uji' => now()->toDateString(),
        ]);
    }

    public function test_hak_akses_halaman_audit_trail_dibatasi_khusus_admin(): void
    {
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.pbi15@telkomuniversity.ac.id', 'Pemohon Audit');
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.pbi15@telkomuniversity.ac.id', 'Laboran Audit');
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.pbi15@telkomuniversity.ac.id', 'Admin Audit');

        // Guest diarahkan ke halaman login
        $this->get(route('admin.audit-trail.index'))
            ->assertRedirect(route('login'));

        // Pemohon ditolak 403
        $this->actingAs($pemohon)
            ->get(route('admin.audit-trail.index'))
            ->assertForbidden();

        // Laboran ditolak 403
        $this->actingAs($laboran)
            ->get(route('admin.audit-trail.index'))
            ->assertForbidden();

        // Admin diizinkan 200 tanpa tag <style>
        $this->actingAs($admin)
            ->get(route('admin.audit-trail.index'))
            ->assertOk()
            ->assertSee('Audit Trail Sistem')
            ->assertSee('dusk="audit-trail-table"', false)
            ->assertSee('dusk="search-audit-resi"', false)
            ->assertSee('dusk="nav-admin-audit-trail"', false)
            ->assertDontSee('<style>', false);
    }

    public function test_tabel_audit_menampilkan_kolom_wajib_dan_pencarian_nomor_resi(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.cari@telkomuniversity.ac.id', 'Admin Pencarian');
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.cari@telkomuniversity.ac.id', 'Sari Laboran');

        $tiketA = $this->createTiket('TLY-20261202-101');
        $tiketB = $this->createTiket('TLY-20261202-202');

        AuditTrail::create([
            'tiket_pengujian_id' => $tiketA->id,
            'user_id' => $laboran->id,
            'nama_aktor' => $laboran->displayName(),
            'aksi' => AuditTrail::AKSI_TERIMA_FISIK,
            'status_lama' => TiketPengujian::STATUS_MENUNGGU,
            'status_baru' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'berkas_lama' => TiketPengujian::STATUS_MENUNGGU,
            'berkas_baru' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'ukuran_bytes' => 0,
            'versi' => 1,
            'keterangan' => 'Penerimaan sampel fisik tiket 101.',
        ]);

        AuditTrail::create([
            'tiket_pengujian_id' => $tiketB->id,
            'user_id' => $laboran->id,
            'nama_aktor' => $laboran->displayName(),
            'aksi' => AuditTrail::AKSI_PROSES_MESIN,
            'status_lama' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'status_baru' => TiketPengujian::STATUS_SEDANG_DIUJI,
            'berkas_lama' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'berkas_baru' => TiketPengujian::STATUS_SEDANG_DIUJI,
            'ukuran_bytes' => 0,
            'versi' => 1,
            'keterangan' => 'Proses pengujian mesin tiket 202.',
        ]);

        // Tampilan penuh memuat 5 kolom wajib dan kedua tiket
        $this->actingAs($admin)
            ->get(route('admin.audit-trail.index'))
            ->assertOk()
            ->assertSeeInOrder(['ID Tiket', 'Waktu', 'User', 'Status Lama', 'Status Baru'])
            ->assertSee('TLY-20261202-101')
            ->assertSee('TLY-20261202-202')
            ->assertSee('Sari Laboran')
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Dalam Antrean')
            ->assertSee('Sedang Diuji');

        // Search box berdasarkan nomor resi (exact)
        $this->actingAs($admin)
            ->get(route('admin.audit-trail.index', ['q' => 'TLY-20261202-101']))
            ->assertOk()
            ->assertSee('TLY-20261202-101')
            ->assertDontSee('TLY-20261202-202');

        // Pencarian parsial case-insensitive nomor resi
        $this->actingAs($admin)
            ->get(route('admin.audit-trail.index', ['q' => '20261202-202']))
            ->assertOk()
            ->assertSee('TLY-20261202-202')
            ->assertDontSee('TLY-20261202-101');

        // Nomor resi yang tidak ditemukan menampilkan empty state
        $this->actingAs($admin)
            ->get(route('admin.audit-trail.index', ['q' => 'TLY-TIDAK-ADA-999']))
            ->assertOk()
            ->assertSee('dusk="audit-empty-state"', false)
            ->assertDontSee('TLY-20261202-101')
            ->assertDontSee('TLY-20261202-202');
    }

    public function test_seluruh_transisi_operasional_tercatat_akurat_di_audit_trail_admin(): void
    {
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.flow15@telkomuniversity.ac.id', 'Nadia Pemohon');
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.flow15@telkomuniversity.ac.id', 'Budi Laboran');
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.flow15@telkomuniversity.ac.id', 'Admin Sistem');

        $mesin = MesinLab::create([
            'nama_mesin' => 'Spektrometer FTIR PBI15',
            'kategori_layanan' => 'Kimia & Material',
            'laboratorium' => 'Lab Kimia Terpadu',
            'status_mesin' => 'Aktif',
            'kuota_harian' => 10,
            'estimasi_sla_hari' => 2,
            'sop_penyiapan' => 'Siapkan serbuk kering 50 mg.',
        ]);

        // 1. Pengajuan baru oleh Pemohon (null -> Menunggu Verifikasi)
        $this->actingAs($pemohon)->post(route('pengajuan.store'), [
            'nama_pemohon' => $pemohon->displayName(),
            'nim_nip' => '102022400151',
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'mesin_lab_id' => $mesin->id,
            'nama_sampel' => 'Komposit Alumina',
            'deskripsi_sampel' => 'Serbuk halus putih 50 mg dalam vial.',
            'tujuan_pengujian' => 'Analisis gugus fungsi spektrum inframerah.',
            'jenis_sampel' => 'fisik',
            'tanggal_uji' => now()->addDay()->toDateString(),
        ])->assertRedirect();

        $tiket = TiketPengujian::where('user_id', $pemohon->id)->latest('id')->firstOrFail();

        // 2. Terima fisik oleh Laboran (Menunggu Verifikasi -> Dalam Antrean)
        $this->actingAs($laboran)
            ->post(route('laboran.antrean.terima-fisik', $tiket->nomor_tiket))
            ->assertRedirect();

        // 3. Proses mesin oleh Laboran (Dalam Antrean -> Sedang Diuji)
        $this->actingAs($laboran)
            ->post(route('laboran.antrean.proses-mesin', $tiket->nomor_tiket))
            ->assertRedirect();

        // 4. Unggah LHU oleh Laboran (Sedang Diuji -> Selesai)
        $pdf = UploadedFile::fake()->createWithContent(
            'LHU-' . $tiket->nomor_tiket . '.pdf',
            '%PDF-1.4 Hasil Pengujian FTIR Valid'
        );

        $this->actingAs($laboran)
            ->post(route('laboran.pengujian.upload', $tiket->nomor_tiket), [
                'berkas_hasil' => $pdf,
                'catatan_laboran' => 'Pengujian selesai tanpa kendala.',
            ])
            ->assertRedirect();

        $logs = AuditTrail::where('tiket_pengujian_id', $tiket->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(4, $logs);

        $this->assertNull($logs[0]->status_lama);
        $this->assertSame(TiketPengujian::STATUS_MENUNGGU, $logs[0]->status_baru);

        $this->assertSame(TiketPengujian::STATUS_MENUNGGU, $logs[1]->status_lama);
        $this->assertSame(TiketPengujian::STATUS_DALAM_ANTREAN, $logs[1]->status_baru);

        $this->assertSame(TiketPengujian::STATUS_DALAM_ANTREAN, $logs[2]->status_lama);
        $this->assertSame(TiketPengujian::STATUS_SEDANG_DIUJI, $logs[2]->status_baru);

        $this->assertSame(TiketPengujian::STATUS_SEDANG_DIUJI, $logs[3]->status_lama);
        $this->assertSame(TiketPengujian::STATUS_SELESAI, $logs[3]->status_baru);

        // Verifikasi muncul saat dicari Admin melalui search box nomor resi
        $response = $this->actingAs($admin)->get(route('admin.audit-trail.index', [
            'q' => $tiket->nomor_tiket,
        ]));

        $response->assertOk()
            ->assertSee($tiket->nomor_tiket)
            ->assertSee('Nadia Pemohon')
            ->assertSee('Budi Laboran')
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Dalam Antrean')
            ->assertSee('Sedang Diuji')
            ->assertSee('Selesai');
    }

    public function test_fallback_log_legacy_tanpa_kolom_status_dan_filter_status_baru(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.legacy15@telkomuniversity.ac.id', 'Admin Legacy');
        $tiketLegacy = $this->createTiket('TLY-LEGACY-007', null, TiketPengujian::STATUS_SELESAI);

        AuditTrail::create([
            'tiket_pengujian_id' => $tiketLegacy->id,
            'nama_aktor' => 'Petugas Lama',
            'aksi' => AuditTrail::AKSI_UNGGAH,
            'status_lama' => null,
            'status_baru' => null,
            'berkas_lama' => null,
            'berkas_baru' => 'LHU-LEGACY.pdf',
            'ukuran_bytes' => 2048,
            'versi' => 1,
            'keterangan' => 'Unggah LHU sebelum migrasi status_lama/status_baru.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.audit-trail.index', [
                'q' => 'TLY-LEGACY-007',
                'status' => TiketPengujian::STATUS_SELESAI,
            ]))
            ->assertOk()
            ->assertSee('TLY-LEGACY-007')
            ->assertSee('Petugas Lama')
            ->assertSee('Sedang Diuji')
            ->assertSee('Selesai');
    }
}
