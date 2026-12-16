<?php

namespace Tests\Feature;

use App\Models\Fakultas;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Pbi01ProfilDanValidasiKtmTest extends TestCase
{
    use RefreshDatabase;

    private function createPemohon(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Syalfa Oktaviana',
            'nama_lengkap' => 'Syalfa Oktaviana',
            'email' => 'syalfa@student.telkomuniversity.ac.id',
            'role' => User::ROLE_PEMOHON,
            'status_validasi_ktm' => 'Belum Tervalidasi',
        ], $overrides));
    }

    private function createLaboran(): User
    {
        return User::factory()->create([
            'name' => 'Raka Pratama, S.T.',
            'email' => 'laboran.ktm@telkomuniversity.ac.id',
            'role' => User::ROLE_LABORAN,
        ]);
    }

    public function test_pemohon_can_view_profil_page_and_fetch_prodi_by_fakultas()
    {
        Fakultas::seedDefaultData();
        $fakultas = Fakultas::with('prodi')->firstOrFail();
        $pemohon = $this->createPemohon();

        $this->actingAs($pemohon)
            ->get(route('profil.show'))
            ->assertStatus(200)
            ->assertSee('Profil Akademik &amp; Validasi Identitas', false)
            ->assertSee('dusk="input-nama-lengkap"', false)
            ->assertSee('dusk="input-nomor-induk"', false)
            ->assertSee('dusk="select-fakultas"', false)
            ->assertSee('dusk="select-prodi"', false)
            ->assertSee('dusk="input-foto-identitas"', false)
            ->assertSee('dusk="btn-submit-profil"', false)
            ->assertSee('dusk="pill-status-validasi"', false)
            ->assertDontSee('<style>', false);

        $this->actingAs($pemohon)
            ->getJson(route('profil.prodi', ['fakultas_id' => $fakultas->nama_fakultas]))
            ->assertStatus(200)
            ->assertJsonStructure(['prodis']);
    }

    public function test_pemohon_can_update_profile_and_upload_ktm_resets_validation_status()
    {
        Storage::fake('public');
        Fakultas::seedDefaultData();

        $prodi = Prodi::with('fakultas')->firstOrFail();
        $fakultas = $prodi->fakultas;
        $pemohon = $this->createPemohon([
            'status_validasi_ktm' => 'Ditolak',
        ]);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $ktmFile = UploadedFile::fake()->createWithContent('ktm_syalfa.png', $pngBytes);

        $response = $this->actingAs($pemohon)
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Pemohon Akademik Uji',
                'nomor_induk' => '102022400228',
                'fakultas_id' => $fakultas->nama_fakultas,
                'prodi_id' => $prodi->nama_prodi,
                'foto_identitas' => $ktmFile,
            ]);

        $response->assertRedirect(route('profil.show'))
            ->assertSessionHas('status', 'Profil akademik berhasil diperbarui.');

        $pemohon->refresh();
        $this->assertEquals('Pemohon Akademik Uji', $pemohon->name);
        $this->assertEquals('Pemohon Akademik Uji', $pemohon->nama_lengkap);
        $this->assertEquals('102022400228', $pemohon->nomor_induk);
        $this->assertEquals($fakultas->nama_fakultas, $pemohon->fakultas_id);
        $this->assertEquals($prodi->nama_prodi, $pemohon->prodi_id);
        $this->assertEquals('Belum Tervalidasi', $pemohon->status_validasi_ktm);
        $this->assertNotNull($pemohon->foto_identitas);
        Storage::disk('public')->assertExists($pemohon->foto_identitas);

        $this->actingAs($pemohon)
            ->get(route('profil.identitas.preview'))
            ->assertStatus(200);
    }

    public function test_profile_update_rejects_mismatched_prodi_and_invalid_ktm_file()
    {
        Storage::fake('public');
        Fakultas::seedDefaultData();

        $fakultas = Fakultas::firstOrFail();
        $pemohon = $this->createPemohon();

        // Prodi tidak sesuai fakultas
        $this->actingAs($pemohon)
            ->from(route('profil.show'))
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Pemohon Uji',
                'nomor_induk' => '102022400300',
                'fakultas_id' => $fakultas->nama_fakultas,
                'prodi_id' => 'Prodi Tidak Ada Di Fakultas Ini',
            ])
            ->assertRedirect(route('profil.show'))
            ->assertSessionHasErrors(['prodi_id']);

        // Berkas KTM bukan JPG/PNG/PDF
        $invalidFile = UploadedFile::fake()->createWithContent('script.exe', 'MZfakebinarypayload');
        $this->actingAs($pemohon)
            ->from(route('profil.show'))
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Pemohon Uji',
                'nomor_induk' => '102022400300',
                'fakultas_id' => $fakultas->nama_fakultas,
                'prodi_id' => $fakultas->prodi()->first()->nama_prodi,
                'foto_identitas' => $invalidFile,
            ])
            ->assertRedirect(route('profil.show'))
            ->assertSessionHasErrors(['foto_identitas']);
    }

    public function test_laboran_can_approve_and_reject_pemohon_ktm_while_pemohon_is_forbidden()
    {
        Fakultas::seedDefaultData();
        $prodi = Prodi::with('fakultas')->firstOrFail();

        $pemohon = $this->createPemohon([
            'nomor_induk' => '102022400228',
            'fakultas_id' => $prodi->fakultas->nama_fakultas,
            'prodi_id' => $prodi->nama_prodi,
            'foto_identitas' => 'identitas/ktm_valid.png',
            'status_validasi_ktm' => 'Belum Tervalidasi',
        ]);
        $laboran = $this->createLaboran();

        // Pemohon dilarang mengakses halaman validasi KTM Laboran
        $this->actingAs($pemohon)
            ->get(route('laboran.validasi.ktm.index'))
            ->assertStatus(403);

        // Laboran dapat melihat daftar pemohon
        $this->actingAs($laboran)
            ->get(route('laboran.validasi.ktm.index'))
            ->assertStatus(200)
            ->assertSee('Validasi Identitas &amp; KTM', false)
            ->assertSee('dusk="row-pemohon-' . $pemohon->id . '"', false)
            ->assertSee('dusk="btn-setujui-' . $pemohon->id . '"', false)
            ->assertSee('dusk="btn-tolak-' . $pemohon->id . '"', false);

        // Laboran menyetujui KTM
        $this->actingAs($laboran)
            ->from(route('laboran.validasi.ktm.index'))
            ->post(route('laboran.validasi.ktm.approve', $pemohon->id))
            ->assertRedirect(route('laboran.validasi.ktm.index'))
            ->assertSessionHas('status');

        $this->assertEquals('Tervalidasi', $pemohon->fresh()->status_validasi_ktm);

        $this->actingAs($pemohon->fresh())
            ->get(route('profil.show'))
            ->assertStatus(200)
            ->assertSee('Tervalidasi')
            ->assertSee('Identitas Anda telah diverifikasi oleh Laboran.');

        // Laboran menolak KTM
        $this->actingAs($laboran)
            ->from(route('laboran.validasi.ktm.index'))
            ->post(route('laboran.validasi.ktm.reject', $pemohon->id))
            ->assertRedirect(route('laboran.validasi.ktm.index'))
            ->assertSessionHas('status');

        $this->assertEquals('Ditolak', $pemohon->fresh()->status_validasi_ktm);

        $this->actingAs($pemohon->fresh())
            ->get(route('profil.show'))
            ->assertStatus(200)
            ->assertSee('Ditolak')
            ->assertSee('Validasi KTM ditolak. Silakan unggah ulang foto KTM yang valid.');
    }

    public function test_admin_and_laboran_can_view_and_update_multi_role_profile_with_phone_and_optional_academic_fields(): void
    {
        Fakultas::seedDefaultData();
        $prodi = Prodi::with('fakultas')->firstOrFail();

        $laboran = $this->createLaboran();
        $admin = User::factory()->create([
            'name' => 'Administrator Telyuji',
            'nama_lengkap' => 'Administrator Telyuji',
            'email' => 'admin.spk33@telkomuniversity.ac.id',
            'role' => User::ROLE_ADMIN,
        ]);

        // Cek tautan @nav-user-profile, mobile drawer, dan footer pada halaman peran masing-masing
        $this->actingAs($laboran)
            ->get(route('laboran.pengujian.index'))
            ->assertOk()
            ->assertSee('dusk="nav-user-profile"', false)
            ->assertSee('dusk="header-role-badge"', false)
            ->assertSee('dusk="mobile-nav-profil"', false)
            ->assertSee('dusk="footer-nav-profil"', false)
            ->assertSee('Profil Saya');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('dusk="nav-user-profile"', false)
            ->assertSee('dusk="header-role-badge"', false)
            ->assertSee('dusk="mobile-nav-profil"', false)
            ->assertSee('dusk="footer-nav-profil"', false)
            ->assertSee('Profil Saya');

        // Cek tampilan adaptif /profil untuk Laboran
        $this->actingAs($laboran)
            ->get(route('profil.show'))
            ->assertOk()
            ->assertSee('Profil &amp; Identitas Laboran', false)
            ->assertSee('NIP / ID Pegawai')
            ->assertSee('dusk="input-no-telepon"', false)
            ->assertSee('dusk="panel-profil-laboran"', false)
            ->assertDontSee('dusk="input-foto-identitas"', false)
            ->assertDontSee('dusk="pill-status-validasi"', false)
            ->assertDontSee('dusk="btn-profil-buat-pengajuan"', false)
            ->assertDontSee('<style>', false);

        // Cek tampilan adaptif /profil untuk Admin
        $this->actingAs($admin)
            ->get(route('profil.show'))
            ->assertOk()
            ->assertSee('Profil &amp; Pengaturan Akun Admin', false)
            ->assertSee('NIP / ID Admin')
            ->assertSee('dusk="input-no-telepon"', false)
            ->assertSee('dusk="panel-profil-admin"', false)
            ->assertDontSee('dusk="input-foto-identitas"', false)
            ->assertDontSee('dusk="pill-status-validasi"', false)
            ->assertDontSee('dusk="btn-profil-buat-pengajuan"', false)
            ->assertDontSee('<style>', false);

        // Admin dapat memperbarui profil dengan no_telepon tanpa fakultas_id & prodi_id
        $this->actingAs($admin)
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Admin Telyuji Updated',
                'nomor_induk' => 'ADM-202601',
                'no_telepon' => '+62 812-3456-7890',
                'fakultas_id' => '',
                'prodi_id' => '',
            ])
            ->assertRedirect(route('profil.show'))
            ->assertSessionHas('status', 'Profil akademik berhasil diperbarui.');

        $admin->refresh();
        $this->assertSame('Admin Telyuji Updated', $admin->nama_lengkap);
        $this->assertSame('ADM-202601', $admin->nomor_induk);
        $this->assertSame('+62 812-3456-7890', $admin->no_telepon);
        $this->assertNull($admin->fakultas_id);
        $this->assertNull($admin->prodi_id);

        // Laboran gagal jika prodi_id diisi tetapi tidak sesuai fakultas_id
        $this->actingAs($laboran)
            ->from(route('profil.show'))
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Raka Pratama, S.T.',
                'nomor_induk' => 'LAB-202601',
                'no_telepon' => '081234567890',
                'fakultas_id' => $prodi->fakultas->nama_fakultas,
                'prodi_id' => 'Prodi Tidak Cocok',
            ])
            ->assertRedirect(route('profil.show'))
            ->assertSessionHasErrors('prodi_id');

        // Laboran berhasil memperbarui dengan fakultas & prodi yang sesuai
        $this->actingAs($laboran)
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Raka Pratama, S.T.',
                'nomor_induk' => 'LAB-202601',
                'no_telepon' => '081234567890',
                'fakultas_id' => $prodi->fakultas->nama_fakultas,
                'prodi_id' => $prodi->nama_prodi,
            ])
            ->assertRedirect(route('profil.show'))
            ->assertSessionHas('status');

        $laboran->refresh();
        $this->assertSame('081234567890', $laboran->no_telepon);
        $this->assertSame($prodi->fakultas->nama_fakultas, $laboran->fakultas_id);
        $this->assertSame($prodi->nama_prodi, $laboran->prodi_id);
    }

    public function test_profile_update_validates_no_telepon_format_and_protects_sensitive_attributes_for_non_pemohon(): void
    {
        Storage::fake('public');
        Notification::fake();
        Fakultas::seedDefaultData();
        $prodi = Prodi::with('fakultas')->firstOrFail();

        $pemohon = $this->createPemohon([
            'nomor_induk' => '102022400229',
        ]);
        $laboran = $this->createLaboran();

        // Format no_telepon tidak valid ditolak pada Pemohon & Laboran
        $this->actingAs($pemohon)
            ->from(route('profil.show'))
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Syalfa Oktaviana',
                'nomor_induk' => '102022400229',
                'no_telepon' => 'abc-123',
                'fakultas_id' => $prodi->fakultas->nama_fakultas,
                'prodi_id' => $prodi->nama_prodi,
            ])
            ->assertRedirect(route('profil.show'))
            ->assertSessionHasErrors('no_telepon');

        $this->actingAs($laboran)
            ->from(route('profil.show'))
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Raka Pratama, S.T.',
                'nomor_induk' => 'LAB-202699',
                'no_telepon' => '12345',
            ])
            ->assertRedirect(route('profil.show'))
            ->assertSessionHasErrors('no_telepon');

        // Pemohon dapat menyimpan no_telepon valid
        $this->actingAs($pemohon)
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Syalfa Oktaviana',
                'nomor_induk' => '102022400229',
                'no_telepon' => '(022) 7564108',
                'fakultas_id' => $prodi->fakultas->nama_fakultas,
                'prodi_id' => $prodi->nama_prodi,
            ])
            ->assertRedirect(route('profil.show'))
            ->assertSessionHas('status');

        $this->assertSame('(022) 7564108', $pemohon->fresh()->no_telepon);

        // Non-Pemohon tidak dapat mengubah role, email, is_suspended, status_validasi_ktm, atau mengunggah KTM
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $fakeKtm = UploadedFile::fake()->createWithContent('ktm_palsu.png', $pngBytes);

        $originalEmail = $laboran->email;
        $originalStatusKtm = $laboran->fresh()->status_validasi_ktm;

        $this->actingAs($laboran)
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Raka Pratama, S.T.',
                'nomor_induk' => 'LAB-202699',
                'no_telepon' => '081298765432',
                'role' => User::ROLE_ADMIN,
                'email' => 'hacked@telkomuniversity.ac.id',
                'is_suspended' => true,
                'status_validasi_ktm' => 'Tervalidasi',
                'foto_identitas' => $fakeKtm,
            ])
            ->assertRedirect(route('profil.show'))
            ->assertSessionHas('status');

        $laboran->refresh();
        $this->assertSame(User::ROLE_LABORAN, $laboran->role);
        $this->assertSame($originalEmail, $laboran->email);
        $this->assertFalse((bool) $laboran->is_suspended);
        $this->assertSame($originalStatusKtm, $laboran->status_validasi_ktm);
        $this->assertNull($laboran->foto_identitas);
        Notification::assertNothingSent();
    }

    public function test_avatar_multi_peran_hapus_ikon_gembok_dan_conditional_lock_identitas(): void
    {
        Storage::fake('public');

        Fakultas::seedDefaultData();
        $fakultas = Fakultas::with('prodi')->firstOrFail();
        $prodi = $fakultas->prodi->firstOrFail();
        $prodiLain = Prodi::create([
            'fakultas_id' => $fakultas->id,
            'nama_prodi' => 'S1 Teknik Industri',
            'jenjang' => 'S1',
        ]);

        // 1. Pemohon dengan KTM tervalidasi: navbar tampilkan inisial tanpa ikon gembok,
        //    upload avatar berhasil & menggantikan file lama, serta identitas terkunci.
        $pemohon = User::create([
            'name' => 'Syalfa Oktaviana',
            'nama_lengkap' => 'Syalfa Oktaviana',
            'email' => 'syalfa.lock@student.telkomuniversity.ac.id',
            'password' => bcrypt('Password123!'),
            'role' => User::ROLE_PEMOHON,
            'nomor_induk' => '102022400230',
            'fakultas_id' => $fakultas->nama_fakultas,
            'prodi_id' => $prodi->nama_prodi,
            'status_validasi_ktm' => 'Tervalidasi',
        ]);

        $this->actingAs($pemohon)
            ->get(route('profil.show'))
            ->assertOk()
            ->assertSee('dusk="nav-user-avatar"', false)
            ->assertSee('SO')
            ->assertDontSee('dusk="nav-change-password"', false);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $avatar1 = UploadedFile::fake()->createWithContent('avatar1.png', $pngBytes);

        $this->actingAs($pemohon)
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Syalfa Oktaviana Putri',
                'nomor_induk' => '999999999999', // coba ubah meski KTM tervalidasi
                'no_telepon' => '081234567890',
                'fakultas_id' => 'Fakultas Lain',
                'prodi_id' => $prodiLain->nama_prodi,
                'avatar' => $avatar1,
            ])
            ->assertRedirect(route('profil.show'))
            ->assertSessionHas('status');

        $pemohon->refresh();
        $firstAvatarPath = $pemohon->avatar;
        $this->assertNotNull($firstAvatarPath);
        Storage::disk('public')->assertExists($firstAvatarPath);
        // Terkunci: tetap nilai lama
        $this->assertSame('102022400230', $pemohon->nomor_induk);
        $this->assertSame($prodi->fakultas->nama_fakultas, $pemohon->fakultas_id);
        $this->assertSame($prodi->nama_prodi, $pemohon->prodi_id);
        // Nama, no_telepon, avatar tetap terbarui
        $this->assertSame('Syalfa Oktaviana Putri', $pemohon->nama_lengkap);
        $this->assertSame('081234567890', $pemohon->no_telepon);

        // Ganti avatar -> avatar lama terhapus
        $avatar2 = UploadedFile::fake()->createWithContent('avatar2.png', $pngBytes);
        $this->actingAs($pemohon)
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Syalfa Oktaviana Putri',
                'no_telepon' => '081234567891',
                'avatar' => $avatar2,
            ])
            ->assertRedirect(route('profil.show'));

        $pemohon->refresh();
        Storage::disk('public')->assertMissing($firstAvatarPath);
        Storage::disk('public')->assertExists($pemohon->avatar);

        // Endpoint /profil/avatar menyajikan gambar dengan HTTP 200 & tombol hapus tampil di /profil
        $this->actingAs($pemohon)
            ->get(route('profil.avatar'))
            ->assertOk();

        $this->actingAs($pemohon)
            ->get(route('profil.show'))
            ->assertOk()
            ->assertSee(route('profil.avatar'), false)
            ->assertSee('dusk="btn-delete-avatar"', false);

        // Hapus foto profil -> file terhapus, kembali ke avatar inisial, /profil/avatar menjadi 404
        $secondAvatarPath = $pemohon->avatar;
        $this->actingAs($pemohon)
            ->delete(route('profil.avatar.destroy'))
            ->assertRedirect(route('profil.show'))
            ->assertSessionHas('status', 'Foto profil berhasil dihapus.');

        $pemohon->refresh();
        $this->assertNull($pemohon->avatar);
        Storage::disk('public')->assertMissing($secondAvatarPath);

        $this->actingAs($pemohon)
            ->get(route('profil.avatar'))
            ->assertNotFound();

        $this->actingAs($pemohon)
            ->get(route('profil.show'))
            ->assertOk()
            ->assertDontSee('dusk="btn-delete-avatar"', false);

        // 2. Laboran dengan nomor_induk kosong -> dapat diisi sekali, lalu terkunci
        $laboran = User::create([
            'name' => 'Raka Pratama',
            'nama_lengkap' => 'Raka Pratama',
            'email' => 'raka.lock@telkomuniversity.ac.id',
            'password' => bcrypt('Password123!'),
            'role' => User::ROLE_LABORAN,
            'nomor_induk' => null,
        ]);

        $this->actingAs($laboran)
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Raka Pratama, S.T.',
                'nomor_induk' => 'LAB-NEW-001',
                'no_telepon' => '081200001111',
            ])
            ->assertRedirect(route('profil.show'));

        $this->assertSame('LAB-NEW-001', $laboran->fresh()->nomor_induk);

        // Setelah terisi, nomor_induk Laboran terkunci
        $this->actingAs($laboran->fresh())
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Raka Pratama, S.T.',
                'nomor_induk' => 'LAB-HIJACK-999',
                'no_telepon' => '081200002222',
            ])
            ->assertRedirect(route('profil.show'));

        $laboran->refresh();
        $this->assertSame('LAB-NEW-001', $laboran->nomor_induk);
        $this->assertSame('081200002222', $laboran->no_telepon);

        // 3. Admin dengan nomor_induk sudah terisi -> terkunci, avatar & no_telepon tetap bisa diperbarui
        $admin = User::create([
            'name' => 'Admin Lab',
            'nama_lengkap' => 'Admin Lab',
            'email' => 'admin.lock@telkomuniversity.ac.id',
            'password' => bcrypt('Password123!'),
            'role' => User::ROLE_ADMIN,
            'nomor_induk' => 'ADM-001',
        ]);

        $avatarAdmin = UploadedFile::fake()->createWithContent('admin.png', $pngBytes);
        $this->actingAs($admin)
            ->put(route('profil.update'), [
                'nama_lengkap' => 'Admin Lab Utama',
                'nomor_induk' => 'ADM-999',
                'no_telepon' => '081355556666',
                'avatar' => $avatarAdmin,
            ])
            ->assertRedirect(route('profil.show'));

        $admin->refresh();
        $this->assertSame('ADM-001', $admin->nomor_induk);
        $this->assertSame('081355556666', $admin->no_telepon);
        $this->assertNotNull($admin->avatar);
        Storage::disk('public')->assertExists($admin->avatar);
    }
}
