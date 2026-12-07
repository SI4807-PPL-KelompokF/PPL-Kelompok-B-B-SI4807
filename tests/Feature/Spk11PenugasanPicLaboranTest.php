<?php

namespace Tests\Feature;

use App\Models\AuditTrail;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Spk11PenugasanPicLaboranTest extends TestCase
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
            'nama_pemohon' => $pemohon ? $pemohon->displayName() : 'Pemohon Uji',
            'nim_nip' => '102022400111',
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'nama_sampel' => 'Sampel ' . $nomorTiket,
            'jenis_sampel' => 'fisik',
            'instrumen' => 'Spektrofotometer UV-Vis',
            'laboratorium' => 'Lab Material Maju',
            'status' => TiketPengujian::STATUS_MENUNGGU,
            'tanggal_uji' => now()->toDateString(),
            'submitted_at' => now(),
        ], $overrides));
    }

    public function test_kolom_dan_relasi_laboran_in_charge_mendukung_null_on_delete(): void
    {
        $this->assertTrue(Schema::hasColumn('tiket_pengujian', 'laboran_in_charge'));

        $laboran = $this->createUser(User::ROLE_LABORAN, 'pic.relasi@telkomuniversity.ac.id', 'Raka Laboran');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.relasi@student.telkomuniversity.ac.id', 'Bima Pemohon');

        $tiket = $this->createTiket('TLY-SPK11-REL-01', $pemohon, [
            'laboran_in_charge' => $laboran->id,
        ]);

        $this->assertInstanceOf(User::class, $tiket->laboranInCharge);
        $this->assertEquals($laboran->id, $tiket->laboranInCharge->id);

        $laboran->delete();

        $this->assertNull($tiket->fresh()->laboran_in_charge);
        $this->assertNull($tiket->fresh()->laboranInCharge);
    }

    public function test_hanya_laboran_yang_boleh_mengakses_assign_pic(): void
    {
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.auth@student.telkomuniversity.ac.id', 'Pemohon Auth');
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.auth@telkomuniversity.ac.id', 'Admin Auth');
        $tiket = $this->createTiket('TLY-SPK11-AUTH-01', $pemohon);

        $this->post(route('laboran.antrean.assign-pic', $tiket->nomor_tiket))
            ->assertRedirect(route('login'));

        $this->actingAs($pemohon)
            ->post(route('laboran.antrean.assign-pic', $tiket->nomor_tiket))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('laboran.antrean.assign-pic', $tiket->nomor_tiket))
            ->assertForbidden();
    }

    public function test_laboran_dapat_menugaskan_pic_dan_mengosongkan_penugasan(): void
    {
        $laboranA = $this->createUser(User::ROLE_LABORAN, 'laboran.a@telkomuniversity.ac.id', 'Laboran Alpha');
        $laboranB = $this->createUser(User::ROLE_LABORAN, 'laboran.b@telkomuniversity.ac.id', 'Laboran Beta');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.pic@student.telkomuniversity.ac.id', 'Pemohon PIC');

        $tiket = $this->createTiket('TLY-SPK11-PIC-01', $pemohon);

        // Self-assign tanpa payload laboran_in_charge -> otomatis Auth::id()
        $this->actingAs($laboranA)
            ->post(route('laboran.antrean.assign-pic', $tiket->nomor_tiket))
            ->assertRedirect(route('laboran.antrean.index'))
            ->assertSessionHas('status');

        $this->assertEquals($laboranA->id, $tiket->fresh()->laboran_in_charge);

        // Assign ke laboran lain via laboran_in_charge
        $this->actingAs($laboranA)
            ->post(route('laboran.antrean.assign-pic', $tiket->nomor_tiket), [
                'laboran_in_charge' => $laboranB->id,
            ])
            ->assertRedirect(route('laboran.antrean.index'))
            ->assertSessionHas('status');

        $this->assertEquals($laboranB->id, $tiket->fresh()->laboran_in_charge);

        // Menolak target user yang bukan role laboran
        $this->actingAs($laboranA)
            ->post(route('laboran.antrean.assign-pic', $tiket->nomor_tiket), [
                'laboran_in_charge' => $pemohon->id,
            ])
            ->assertSessionHasErrors('laboran_in_charge');

        $this->assertEquals($laboranB->id, $tiket->fresh()->laboran_in_charge);

        // Mengosongkan penugasan PIC dengan nilai null/kosong eksplisit
        $this->actingAs($laboranA)
            ->post(route('laboran.antrean.assign-pic', $tiket->nomor_tiket), [
                'laboran_in_charge' => '',
            ])
            ->assertRedirect(route('laboran.antrean.index'));

        $this->assertNull($tiket->fresh()->laboran_in_charge);

        // Catatan audit penugasan PIC tersimpan
        $this->assertDatabaseHas('audit_trails', [
            'tiket_pengujian_id' => $tiket->id,
            'aksi' => 'TUGASKAN_PIC',
        ]);
    }

    public function test_assign_pic_ditolak_jika_tiket_selesai_atau_ditolak(): void
    {
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.locked@telkomuniversity.ac.id', 'Laboran Locked');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.locked@student.telkomuniversity.ac.id', 'Pemohon Locked');

        $tiketSelesai = $this->createTiket('TLY-SPK11-DONE-01', $pemohon, [
            'status' => TiketPengujian::STATUS_SELESAI,
        ]);
        $tiketDitolak = $this->createTiket('TLY-SPK11-REJ-02', $pemohon, [
            'status' => TiketPengujian::STATUS_DITOLAK,
        ]);

        $this->actingAs($laboran)
            ->post(route('laboran.antrean.assign-pic', $tiketSelesai->nomor_tiket))
            ->assertStatus(422);
        $this->assertNull($tiketSelesai->fresh()->laboran_in_charge);

        $this->actingAs($laboran)
            ->post(route('laboran.antrean.assign-pic', $tiketDitolak->nomor_tiket), [
                'laboran_in_charge' => $laboran->id,
            ])
            ->assertStatus(422);
        $this->assertNull($tiketDitolak->fresh()->laboran_in_charge);
    }

    public function test_filter_tugas_saya_hanya_menampilkan_tiket_milik_laboran_login(): void
    {
        $laboranA = $this->createUser(User::ROLE_LABORAN, 'laboran.saya@telkomuniversity.ac.id', 'Laboran Saya');
        $laboranB = $this->createUser(User::ROLE_LABORAN, 'laboran.lain@telkomuniversity.ac.id', 'Laboran Lain');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.filter@student.telkomuniversity.ac.id', 'Pemohon Filter');

        $tiketSaya = $this->createTiket('TLY-SPK11-MINE-01', $pemohon, [
            'laboran_in_charge' => $laboranA->id,
            'status' => TiketPengujian::STATUS_DALAM_ANTREAN,
        ]);
        $tiketLain = $this->createTiket('TLY-SPK11-OTHER-02', $pemohon, [
            'laboran_in_charge' => $laboranB->id,
            'status' => TiketPengujian::STATUS_DALAM_ANTREAN,
        ]);
        $tiketTanpaPic = $this->createTiket('TLY-SPK11-NONE-03', $pemohon, [
            'laboran_in_charge' => null,
            'status' => TiketPengujian::STATUS_MENUNGGU,
        ]);

        // Tanpa filter tugas_saya -> seluruh tiket aktif tampil
        $this->actingAs($laboranA)
            ->get(route('laboran.antrean.index'))
            ->assertOk()
            ->assertSee($tiketSaya->nomor_tiket)
            ->assertSee($tiketLain->nomor_tiket)
            ->assertSee($tiketTanpaPic->nomor_tiket);

        // Dengan filter tugas_saya=1 -> hanya tiket dengan laboran_in_charge = laboranA->id
        $this->actingAs($laboranA)
            ->get(route('laboran.antrean.index', ['tugas_saya' => 1]))
            ->assertOk()
            ->assertSee($tiketSaya->nomor_tiket)
            ->assertDontSee($tiketLain->nomor_tiket)
            ->assertDontSee($tiketTanpaPic->nomor_tiket);
    }
}
