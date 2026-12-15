<?php

namespace Tests\Feature;

use App\Models\AuditTrail;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Spk28KonfirmasiSpesimenTest extends TestCase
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
            'nama_pemohon' => $pemohon ? $pemohon->displayName() : 'Pemohon Uji SPK-28',
            'nim_nip' => '102022400280',
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'nama_sampel' => 'Sampel Uji ' . $nomorTiket,
            'jenis_sampel' => 'fisik',
            'instrumen' => 'Spektrofotometer UV-Vis',
            'laboratorium' => 'Lab Material Maju',
            'status' => TiketPengujian::STATUS_SELESAI,
            'tanggal_uji' => now()->toDateString(),
            'submitted_at' => now()->subDays(2),
            'received_at' => now()->subDay(),
            'testing_at' => now()->subHours(6),
            'completed_at' => now()->subHour(),
        ], $overrides));
    }

    public function test_kolom_specimen_returned_at_tersedia_cast_datetime_dan_mendukung_rollback(): void
    {
        $this->assertTrue(Schema::hasColumn('tiket_pengujian', 'specimen_returned_at'));

        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.cast28@student.telkomuniversity.ac.id', 'Pemohon Cast');
        $waktu = now()->subMinutes(10);

        $tiket = $this->createTiket('TLY-SPK28-CAST-01', $pemohon, [
            'specimen_returned_at' => $waktu,
        ]);

        $fresh = $tiket->fresh();
        $this->assertInstanceOf(Carbon::class, $fresh->specimen_returned_at);
        $this->assertTrue($fresh->isSpecimenReturned());
        $this->assertFalse($fresh->canConfirmSpecimenReturn());

        $tiketSiap = $this->createTiket('TLY-SPK28-CAST-02', $pemohon);
        $this->assertFalse($tiketSiap->isSpecimenReturned());
        $this->assertTrue($tiketSiap->canConfirmSpecimenReturn());

        require_once database_path('migrations/2026_12_10_000001_add_specimen_returned_at_to_tiket_pengujian_table.php');
        $migration = new \AddSpecimenReturnedAtToTiketPengujianTable();
        $migration->down();
        $this->assertFalse(Schema::hasColumn('tiket_pengujian', 'specimen_returned_at'));

        $migration->up();
        $this->assertTrue(Schema::hasColumn('tiket_pengujian', 'specimen_returned_at'));
    }

    public function test_hanya_laboran_yang_dapat_mengonfirmasi_pengambilan_sisa_spesimen(): void
    {
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.auth28@student.telkomuniversity.ac.id', 'Pemohon Auth');
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.auth28@telkomuniversity.ac.id', 'Admin Auth');
        $tiket = $this->createTiket('TLY-SPK28-AUTH-01', $pemohon);

        $this->post(route('laboran.antrean.konfirmasi-pengambilan', $tiket->nomor_tiket))
            ->assertRedirect(route('login'));

        $this->actingAs($pemohon)
            ->post(route('laboran.antrean.konfirmasi-pengambilan', $tiket->nomor_tiket))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('laboran.antrean.konfirmasi-pengambilan', $tiket->nomor_tiket))
            ->assertForbidden();

        $this->assertNull($tiket->fresh()->specimen_returned_at);
        $this->assertSame(0, AuditTrail::where('tiket_pengujian_id', $tiket->id)->count());
    }

    public function test_laboran_berhasil_mengonfirmasi_pengambilan_spesimen_fisik_selesai_dan_audit_trail_tercatat(): void
    {
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.ok28@telkomuniversity.ac.id', 'Galuh Laboran');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.ok28@student.telkomuniversity.ac.id', 'Sinta Pemohon');
        $tiket = $this->createTiket('TLY-SPK28-OK-01', $pemohon);

        $this->actingAs($laboran)
            ->post(route('laboran.antrean.konfirmasi-pengambilan', strtolower($tiket->nomor_tiket)))
            ->assertRedirect(route('pengajuan.show', $tiket->nomor_tiket))
            ->assertSessionHas('status', "Pengambilan sisa spesimen untuk tiket {$tiket->nomor_tiket} berhasil dikonfirmasi.");

        $tiket->refresh();
        $this->assertNotNull($tiket->specimen_returned_at);
        $this->assertTrue($tiket->isSpecimenReturned());

        $audit = AuditTrail::where('tiket_pengujian_id', $tiket->id)
            ->where('aksi', AuditTrail::AKSI_PENGAMBILAN_SPESIMEN)
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame($laboran->id, $audit->user_id);
        $this->assertSame('Galuh Laboran', $audit->nama_aktor);
        $this->assertSame(TiketPengujian::STATUS_SELESAI, $audit->status_lama);
        $this->assertSame(TiketPengujian::STATUS_SELESAI, $audit->status_baru);
        $this->assertSame('Konfirmasi Pengambilan Sisa Spesimen', $audit->actionLabel());
        $this->assertSame(TiketPengujian::STATUS_SELESAI, $audit->resolvedStatusBaru());
    }

    public function test_konfirmasi_ditolak_jika_status_tiket_belum_selesai_atau_ditolak(): void
    {
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.status28@telkomuniversity.ac.id', 'Laboran Status');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.status28@student.telkomuniversity.ac.id', 'Pemohon Status');

        $invalidStatuses = [
            'TLY-SPK28-ST-01' => TiketPengujian::STATUS_MENUNGGU,
            'TLY-SPK28-ST-02' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'TLY-SPK28-ST-03' => TiketPengujian::STATUS_SEDANG_DIUJI,
            'TLY-SPK28-ST-04' => TiketPengujian::STATUS_DITOLAK,
        ];

        foreach ($invalidStatuses as $nomorTiket => $status) {
            $tiket = $this->createTiket($nomorTiket, $pemohon, [
                'status' => $status,
                'completed_at' => null,
            ]);

            $this->actingAs($laboran)
                ->post(route('laboran.antrean.konfirmasi-pengambilan', $tiket->nomor_tiket))
                ->assertStatus(422);

            $this->assertNull($tiket->fresh()->specimen_returned_at);
            $this->assertSame(0, AuditTrail::where('tiket_pengujian_id', $tiket->id)->count());
        }
    }

    public function test_konfirmasi_ditolak_untuk_sampel_digital_dan_tiket_tidak_ditemukan(): void
    {
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.digi28@telkomuniversity.ac.id', 'Laboran Digital');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.digi28@student.telkomuniversity.ac.id', 'Pemohon Digital');

        $tiketDigital = $this->createTiket('TLY-SPK28-DIGI-01', $pemohon, [
            'jenis_sampel' => 'digital',
            'tautan_file_cloud' => 'https://drive.google.com/drive/folders/spk28-digital',
            'status' => TiketPengujian::STATUS_SELESAI,
        ]);

        $this->assertFalse($tiketDigital->canConfirmSpecimenReturn());

        $this->actingAs($laboran)
            ->post(route('laboran.antrean.konfirmasi-pengambilan', $tiketDigital->nomor_tiket))
            ->assertStatus(422);

        $this->assertNull($tiketDigital->fresh()->specimen_returned_at);
        $this->assertSame(0, AuditTrail::where('tiket_pengujian_id', $tiketDigital->id)->count());

        $this->actingAs($laboran)
            ->post(route('laboran.antrean.konfirmasi-pengambilan', 'TLY-TIDAK-ADA-999'))
            ->assertNotFound();
    }

    public function test_konfirmasi_berulang_dicegah_dan_tidak_mencatat_audit_ganda(): void
    {
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.dup28@telkomuniversity.ac.id', 'Laboran Duplikat');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.dup28@student.telkomuniversity.ac.id', 'Pemohon Duplikat');
        $tiket = $this->createTiket('TLY-SPK28-DUP-01', $pemohon);

        // Konfirmasi pertama (via PATCH JSON) berhasil
        $this->actingAs($laboran)
            ->patchJson(route('laboran.antrean.konfirmasi-pengambilan', $tiket->nomor_tiket))
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'nomor_tiket' => $tiket->nomor_tiket,
            ]);

        $firstReturnedAt = $tiket->fresh()->specimen_returned_at;
        $this->assertNotNull($firstReturnedAt);

        $this->travel(15)->minutes();

        // Konfirmasi kedua ditolak 422 dan timestamp awal serta jumlah AuditTrail tidak berubah
        $this->actingAs($laboran)
            ->postJson(route('laboran.antrean.konfirmasi-pengambilan', $tiket->nomor_tiket))
            ->assertStatus(422);

        $this->assertSame(
            $firstReturnedAt->timestamp,
            $tiket->fresh()->specimen_returned_at->timestamp
        );
        $this->assertSame(
            1,
            AuditTrail::where('tiket_pengujian_id', $tiket->id)
                ->where('aksi', AuditTrail::AKSI_PENGAMBILAN_SPESIMEN)
                ->count()
        );
    }
}
