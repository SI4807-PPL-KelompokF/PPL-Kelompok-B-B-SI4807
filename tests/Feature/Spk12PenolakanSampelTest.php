<?php

namespace Tests\Feature;

use App\Models\AuditTrail;
use App\Models\DokumenHasil;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Spk12PenolakanSampelTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        $this->travelBack();

        parent::tearDown();
    }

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
            'nama_pemohon' => $pemohon ? $pemohon->displayName() : 'Pemohon Uji SPK-12',
            'nim_nip' => '102022400120',
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'nama_sampel' => 'Sampel Uji ' . $nomorTiket,
            'jenis_sampel' => 'fisik',
            'instrumen' => 'Spektrofotometer UV-Vis',
            'laboratorium' => 'Lab Material Maju',
            'status' => TiketPengujian::STATUS_MENUNGGU,
            'tanggal_uji' => now()->toDateString(),
            'submitted_at' => now(),
        ], $overrides));
    }

    public function test_hanya_laboran_yang_boleh_menolak_pengajuan_sampel(): void
    {
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.spk12auth@student.telkomuniversity.ac.id', 'Pemohon Auth');
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.spk12auth@telkomuniversity.ac.id', 'Admin Auth');
        $tiket = $this->createTiket('TLY-SPK12-AUTH-01', $pemohon);

        $this->post(route('laboran.antrean.tolak', $tiket->nomor_tiket), [
            'alasan_penolakan' => 'Sampel tidak memenuhi syarat.',
        ])->assertRedirect(route('login'));

        $this->actingAs($pemohon)
            ->post(route('laboran.antrean.tolak', $tiket->nomor_tiket), [
                'alasan_penolakan' => 'Sampel tidak memenuhi syarat.',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('laboran.antrean.tolak', $tiket->nomor_tiket), [
                'alasan_penolakan' => 'Sampel tidak memenuhi syarat.',
            ])
            ->assertForbidden();

        $this->assertSame(TiketPengujian::STATUS_MENUNGGU, $tiket->fresh()->status);
        $this->assertNull($tiket->fresh()->rejected_at);
    }

    public function test_laboran_dapat_menolak_sampel_dengan_alasan_dan_audit_trail_tercatat(): void
    {
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.spk12@telkomuniversity.ac.id', 'Galuh Laboran');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.spk12@student.telkomuniversity.ac.id', 'Rani Pemohon');
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.spk12@telkomuniversity.ac.id', 'Admin Audit');

        $tiketMenunggu = $this->createTiket('TLY-SPK12-001', $pemohon, [
            'status' => TiketPengujian::STATUS_MENUNGGU,
        ]);
        $tiketAntrean = $this->createTiket('TLY-SPK12-002', $pemohon, [
            'jenis_sampel' => 'digital',
            'tautan_file_cloud' => 'https://drive.google.com/drive/folders/spk12-private',
            'status' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'received_at' => now()->subHour(),
        ]);

        $alasanFisik = 'Wadah vial retak dan cairan sampel bocor saat diterima.';
        $this->actingAs($laboran)
            ->post(route('laboran.antrean.tolak', $tiketMenunggu->nomor_tiket), [
                'alasan_penolakan' => $alasanFisik,
            ])
            ->assertRedirect(route('laboran.antrean.index'))
            ->assertSessionHas('status');

        $tiketMenunggu->refresh();
        $this->assertSame(TiketPengujian::STATUS_DITOLAK, $tiketMenunggu->status);
        $this->assertSame($alasanFisik, $tiketMenunggu->alasan_penolakan);
        $this->assertNotNull($tiketMenunggu->rejected_at);

        $auditMenunggu = AuditTrail::where('tiket_pengujian_id', $tiketMenunggu->id)
            ->where('aksi', AuditTrail::AKSI_TOLAK_SAMPEL)
            ->first();

        $this->assertNotNull($auditMenunggu);
        $this->assertSame($laboran->id, $auditMenunggu->user_id);
        $this->assertSame(TiketPengujian::STATUS_MENUNGGU, $auditMenunggu->status_lama);
        $this->assertSame(TiketPengujian::STATUS_DITOLAK, $auditMenunggu->status_baru);
        $this->assertSame('Penolakan Pengajuan Sampel', $auditMenunggu->actionLabel());
        $this->assertSame(TiketPengujian::STATUS_DITOLAK, $auditMenunggu->resolvedStatusBaru());
        $this->assertStringContainsString($alasanFisik, (string) $auditMenunggu->keterangan);

        // Tiket berstatus Dalam Antrean juga dapat ditolak sambil mempertahankan query filter
        $alasanDigital = 'Tautan berkas digital masih terkunci privat.';
        $this->actingAs($laboran)
            ->post(route('laboran.antrean.tolak', $tiketAntrean->nomor_tiket), [
                'alasan_penolakan' => $alasanDigital,
                'status' => 'antrean',
                'tugas_saya' => 1,
            ])
            ->assertRedirect(route('laboran.antrean.index', ['status' => 'antrean', 'tugas_saya' => 1]))
            ->assertSessionHas('status');

        $tiketAntrean->refresh();
        $this->assertSame(TiketPengujian::STATUS_DITOLAK, $tiketAntrean->status);
        $this->assertSame($alasanDigital, $tiketAntrean->alasan_penolakan);
        $this->assertNotNull($tiketAntrean->rejected_at);

        $this->assertDatabaseHas('audit_trails', [
            'tiket_pengujian_id' => $tiketAntrean->id,
            'aksi' => AuditTrail::AKSI_TOLAK_SAMPEL,
            'status_lama' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'status_baru' => TiketPengujian::STATUS_DITOLAK,
        ]);

        // Tiket yang ditolak hilang dari baris tabel antrean aktif & tampil banner penolakan di detail pemohon
        $this->actingAs($laboran)
            ->get(route('laboran.antrean.index'))
            ->assertOk()
            ->assertDontSee('dusk="row-antrean-' . $tiketMenunggu->nomor_tiket . '"', false)
            ->assertDontSee('dusk="row-antrean-' . $tiketAntrean->nomor_tiket . '"', false);

        $this->actingAs($pemohon)
            ->get(route('pengajuan.show', $tiketMenunggu->nomor_tiket))
            ->assertOk()
            ->assertSee('Pengajuan Spesimen Ditolak oleh Laboran')
            ->assertSee($alasanFisik);

        // Filter Audit Trail Admin berdasarkan status Ditolak mengenali log penolakan
        $this->actingAs($admin)
            ->get(route('admin.audit-trail.index', ['status' => TiketPengujian::STATUS_DITOLAK]))
            ->assertOk()
            ->assertSee($tiketMenunggu->nomor_tiket)
            ->assertSee('Penolakan Pengajuan Sampel');
    }

    public function test_alasan_penolakan_kosong_atau_tidak_valid_ditolak_validasi(): void
    {
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.val12@telkomuniversity.ac.id', 'Laboran Validasi');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.val12@student.telkomuniversity.ac.id', 'Pemohon Validasi');
        $tiket = $this->createTiket('TLY-SPK12-VAL-01', $pemohon);

        // Alasan kosong
        $this->actingAs($laboran)
            ->from(route('laboran.antrean.index'))
            ->post(route('laboran.antrean.tolak', $tiket->nomor_tiket), [
                'alasan_penolakan' => '',
            ])
            ->assertRedirect(route('laboran.antrean.index'))
            ->assertSessionHasErrors('alasan_penolakan');

        // Alasan hanya spasi
        $this->actingAs($laboran)
            ->from(route('laboran.antrean.index'))
            ->post(route('laboran.antrean.tolak', $tiket->nomor_tiket), [
                'alasan_penolakan' => '     ',
            ])
            ->assertRedirect(route('laboran.antrean.index'))
            ->assertSessionHasErrors('alasan_penolakan');

        // Alasan melebihi 1000 karakter
        $this->actingAs($laboran)
            ->from(route('laboran.antrean.index'))
            ->post(route('laboran.antrean.tolak', $tiket->nomor_tiket), [
                'alasan_penolakan' => str_repeat('a', 1001),
            ])
            ->assertRedirect(route('laboran.antrean.index'))
            ->assertSessionHasErrors('alasan_penolakan');

        $tiket->refresh();
        $this->assertSame(TiketPengujian::STATUS_MENUNGGU, $tiket->status);
        $this->assertNull($tiket->alasan_penolakan);
        $this->assertNull($tiket->rejected_at);
        $this->assertSame(0, AuditTrail::where('tiket_pengujian_id', $tiket->id)->count());
        $this->assertSame(0, $pemohon->fresh()->notifications()->count());
    }

    public function test_notifikasi_penolakan_sampel_tidak_dikirim_ganda_dan_status_terkunci_ditolak_422(): void
    {
        // Hindari tabrakan cache statis detik-yang-sama pada NotifikasiService::$dispatchedSampleRejections antar tes RefreshDatabase
        $this->travel(5)->seconds();

        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.notif12@telkomuniversity.ac.id', 'Laboran Notif');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.notif12@student.telkomuniversity.ac.id', 'Pemohon Notif');

        $tiket = $this->createTiket('TLY-SPK12-NOTIF-01', $pemohon, [
            'status' => TiketPengujian::STATUS_MENUNGGU,
        ]);

        $alasan = 'Konsentrasi sampel melebihi batas aman instrumen.';

        // 1. Tolak tiket melalui endpoint resmi -> model event TiketPengujian::booted() mengirim tepat 1 notifikasi
        $this->actingAs($laboran)
            ->post(route('laboran.antrean.tolak', $tiket->nomor_tiket), [
                'alasan_penolakan' => $alasan,
            ])
            ->assertRedirect(route('laboran.antrean.index'));

        $notifications = $pemohon->fresh()->notifications()->get();
        $rejectedNotifications = $notifications->filter(
            fn ($notif) => ($notif->data['category'] ?? null) === 'sampel_ditolak'
        );

        $this->assertCount(1, $notifications);
        $this->assertCount(1, $rejectedNotifications);

        $notifData = $rejectedNotifications->first()->data;
        $this->assertSame($tiket->nomor_tiket, $notifData['meta']['nomor_tiket'] ?? null);
        $this->assertStringContainsString($alasan, (string) ($notifData['message'] ?? ''));

        // 2. Percobaan menolak ulang tiket yang sudah Ditolak ditolak 422 tanpa notifikasi/audit ganda
        $this->actingAs($laboran)
            ->post(route('laboran.antrean.tolak', $tiket->nomor_tiket), [
                'alasan_penolakan' => 'Percobaan penolakan ulang.',
            ])
            ->assertStatus(422);

        $this->assertSame(1, $pemohon->fresh()->notifications()->count());
        $this->assertSame(1, AuditTrail::where('tiket_pengujian_id', $tiket->id)->where('aksi', AuditTrail::AKSI_TOLAK_SAMPEL)->count());

        // 3. Tiket berstatus Sedang Diuji atau Selesai juga tidak dapat ditolak dari panel antrean
        $tiketDiuji = $this->createTiket('TLY-SPK12-LOCK-02', $pemohon, [
            'status' => TiketPengujian::STATUS_SEDANG_DIUJI,
        ]);
        $tiketSelesai = $this->createTiket('TLY-SPK12-LOCK-03', $pemohon, [
            'status' => TiketPengujian::STATUS_SELESAI,
        ]);

        $this->actingAs($laboran)
            ->post(route('laboran.antrean.tolak', $tiketDiuji->nomor_tiket), [
                'alasan_penolakan' => 'Tidak boleh ditolak saat sedang diuji.',
            ])
            ->assertStatus(422);

        $this->actingAs($laboran)
            ->post(route('laboran.antrean.tolak', $tiketSelesai->nomor_tiket), [
                'alasan_penolakan' => 'Tidak boleh ditolak setelah selesai.',
            ])
            ->assertStatus(422);

        $this->assertSame(1, $pemohon->fresh()->notifications()->count());
    }

    public function test_halaman_antrean_menampilkan_tombol_dan_modal_penolakan_mendukung_dark_mode_tanpa_style_inline(): void
    {
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.ui12@telkomuniversity.ac.id', 'Laboran UI');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.ui12@student.telkomuniversity.ac.id', 'Pemohon UI');

        $tiketFisik = $this->createTiket('TLY-SPK12-UI-01', $pemohon, [
            'status' => TiketPengujian::STATUS_MENUNGGU,
        ]);
        $tiketAntrean = $this->createTiket('TLY-SPK12-UI-02', $pemohon, [
            'status' => TiketPengujian::STATUS_DALAM_ANTREAN,
        ]);

        $response = $this->actingAs($laboran)->get(route('laboran.antrean.index'));

        $response->assertOk()
            ->assertDontSee('<style>', false)
            ->assertDontSee('style="background-color:', false)
            ->assertSee('dusk="btn-tolak-' . $tiketFisik->nomor_tiket . '"', false)
            ->assertSee('dusk="btn-tolak-' . $tiketAntrean->nomor_tiket . '"', false)
            ->assertSee(route('laboran.antrean.tolak', $tiketFisik->nomor_tiket), false)
            ->assertSee('dusk="modal-tolak-sampel"', false)
            ->assertSee('dusk="form-tolak-sampel"', false)
            ->assertSee('dusk="input-alasan-penolakan"', false)
            ->assertSee('dusk="btn-konfirmasi-tolak"', false)
            ->assertSee('dark:bg-gray-900', false)
            ->assertSee('dark:text-white', false);
    }

    public function test_audit_trail_fallback_resolution_mengenali_aksi_tolak_sampel(): void
    {
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.audit12@student.telkomuniversity.ac.id', 'Pemohon Audit');
        $tiket = $this->createTiket('TLY-SPK12-AUD-01', $pemohon, [
            'status' => TiketPengujian::STATUS_DITOLAK,
        ]);

        $legacyLog = AuditTrail::create([
            'tiket_pengujian_id' => $tiket->id,
            'nama_aktor' => 'Laboran Legacy',
            'aksi' => AuditTrail::AKSI_TOLAK_SAMPEL,
            'berkas_lama' => '',
            'berkas_baru' => '',
            'ukuran_bytes' => 0,
            'versi' => 1,
            'keterangan' => 'Log tanpa kolom status_baru eksplisit',
        ]);

        $this->assertSame('Penolakan Pengajuan Sampel', $legacyLog->actionLabel());
        $this->assertSame(TiketPengujian::STATUS_DITOLAK, $legacyLog->resolvedStatusBaru());
        $this->assertSame([AuditTrail::AKSI_TOLAK_SAMPEL], AuditTrail::actionsForStatusBaru(TiketPengujian::STATUS_DITOLAK));
    }

    public function test_halaman_home_pemohon_menampilkan_alasan_penolakan_dan_mempertahankan_tombol_lhu_tanpa_style_inline(): void
    {
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.home12@student.telkomuniversity.ac.id', 'Pemohon Home');
        $alasan = 'Sampel cair mengalami kebocoran segel pada botol pengiriman.';

        $tiketDitolak = $this->createTiket('TLY-SPK12-HOME-REJ', $pemohon, [
            'status' => TiketPengujian::STATUS_DITOLAK,
            'alasan_penolakan' => $alasan,
            'rejected_at' => now()->subMinutes(15),
        ]);

        $tiketDitolakTanpaCatatan = $this->createTiket('TLY-SPK12-HOME-FALLBACK', $pemohon, [
            'status' => TiketPengujian::STATUS_DITOLAK,
            'alasan_penolakan' => null,
            'rejected_at' => now()->subMinutes(30),
        ]);

        $tiketSelesai = $this->createTiket('TLY-SPK12-HOME-DONE', $pemohon, [
            'status' => TiketPengujian::STATUS_SELESAI,
            'completed_at' => now()->subHour(),
        ]);

        DokumenHasil::create([
            'tiket_pengujian_id' => $tiketSelesai->id,
            'uploaded_by' => $pemohon->id,
            'nama_berkas_asli' => 'LHU-HOME-DONE.pdf',
            'path_berkas' => 'private/dokumen_hasil/TLY-SPK12-HOME-DONE/v1.pdf.enc',
            'ekstensi' => 'PDF',
            'mime_type' => 'application/pdf',
            'ukuran_bytes' => 2048,
            'versi' => 1,
            'enkripsi_algoritma' => DokumenHasil::ENKRIPSI_DEFAULT,
            'sha256_checksum' => hash('sha256', 'LHU-HOME-DONE.pdf'),
        ]);

        $response = $this->actingAs($pemohon)->get(route('home'));

        $response->assertOk()
            ->assertDontSee('<style>', false)
            ->assertDontSee('style="background-color:', false)
            ->assertSee('dusk="pemohon-ticket-table"', false)
            ->assertSee('dusk="metric-ditolak-count"', false)
            ->assertSee('2 ditolak')
            ->assertSee('dusk="alasan-penolakan-' . $tiketDitolak->nomor_tiket . '"', false)
            ->assertSee($alasan)
            ->assertSee('Alasan Penolakan')
            ->assertSee('Pengajuan tidak memenuhi ketentuan SOP laboratorium.')
            ->assertSee('dark:bg-red-950/30', false)
            ->assertSee('dark:text-gray-200', false)
            ->assertSee('dark:text-red-300', false)
            ->assertSee('dusk="download-lhu-disabled-' . $tiketDitolak->nomor_tiket . '"', false)
            ->assertSee('dusk="download-lhu-' . $tiketSelesai->nomor_tiket . '"', false)
            ->assertDontSee('dusk="alasan-penolakan-' . $tiketSelesai->nomor_tiket . '"', false);
    }

    public function test_endpoint_penolakan_mendukung_respons_json_dan_validasi_422(): void
    {
        $this->travel(10)->seconds();

        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.json12@telkomuniversity.ac.id', 'Laboran JSON');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.json12@student.telkomuniversity.ac.id', 'Pemohon JSON');

        $tiket = $this->createTiket('TLY-SPK12-JSON-01', $pemohon, [
            'status' => TiketPengujian::STATUS_MENUNGGU,
        ]);

        $this->actingAs($laboran)
            ->postJson(route('laboran.antrean.tolak', $tiket->nomor_tiket), [
                'alasan_penolakan' => '   ',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['alasan_penolakan']);

        $alasan = 'Berkas metode uji tidak melampirkan parameter suhu.';

        $this->actingAs($laboran)
            ->postJson(route('laboran.antrean.tolak', $tiket->nomor_tiket), [
                'alasan_penolakan' => $alasan,
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'nomor_tiket' => $tiket->nomor_tiket,
                'ticket_status' => TiketPengujian::STATUS_DITOLAK,
                'alasan_penolakan' => $alasan,
            ]);

        $tiket->refresh();
        $this->assertSame(TiketPengujian::STATUS_DITOLAK, $tiket->status);
        $this->assertNotNull($tiket->rejected_at);
        $this->assertSame(1, $pemohon->fresh()->notifications()->count());
        $this->assertDatabaseHas('audit_trails', [
            'tiket_pengujian_id' => $tiket->id,
            'aksi' => AuditTrail::AKSI_TOLAK_SAMPEL,
            'status_baru' => TiketPengujian::STATUS_DITOLAK,
        ]);
    }
}
