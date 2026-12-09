<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi02SuspendPemohonTest extends TestCase
{
    use RefreshDatabase;

    private function createLaboran(): User
    {
        return User::factory()->create([
            'name' => 'Raka Pratama, S.T.',
            'email' => 'laboran.pbi02@telkomuniversity.ac.id',
            'role' => User::ROLE_LABORAN,
        ]);
    }

    private function createPemohon(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Pemohon Uji PBI-02',
            'nama_lengkap' => 'Pemohon Uji PBI-02',
            'email' => 'pemohon.pbi02@student.telkomuniversity.ac.id',
            'nomor_induk' => '102022400202',
            'role' => User::ROLE_PEMOHON,
            'is_suspended' => false,
            'alasan_suspend' => null,
        ], $attributes));
    }

    public function test_only_laboran_can_access_suspend_management_page(): void
    {
        $pemohon = $this->createPemohon();
        $admin = User::factory()->create([
            'email' => 'admin.pbi02@telkomuniversity.ac.id',
            'role' => User::ROLE_ADMIN,
        ]);
        $laboran = $this->createLaboran();

        $this->get(route('laboran.suspend.index'))->assertRedirect(route('login'));
        $this->actingAs($pemohon)->get(route('laboran.suspend.index'))->assertStatus(403);
        $this->actingAs($admin)->get(route('laboran.suspend.index'))->assertStatus(403);

        $this->actingAs($laboran)
            ->get(route('laboran.suspend.index'))
            ->assertStatus(200)
            ->assertSee('Kelola Sanksi &amp; Suspend', false)
            ->assertSee($pemohon->nama_lengkap);
    }

    public function test_laboran_can_suspend_and_unsuspend_pemohon_with_validation(): void
    {
        $laboran = $this->createLaboran();
        $pemohon = $this->createPemohon();

        // Validasi alasan_suspend minimal 5 karakter
        $this->actingAs($laboran)
            ->from(route('laboran.suspend.index'))
            ->post(route('laboran.suspend.store', $pemohon->id), [
                'kategori_pelanggaran' => 'No-Show / Ghosting (Melewati batas 3x24 jam)',
                'alasan_suspend' => 'abc',
            ])
            ->assertRedirect(route('laboran.suspend.index'))
            ->assertSessionHasErrors('alasan_suspend');

        $pemohon->refresh();
        $this->assertFalse($pemohon->is_suspended);

        // Suspend berhasil
        $this->actingAs($laboran)
            ->from(route('laboran.suspend.index'))
            ->post(route('laboran.suspend.store', $pemohon->id), [
                'kategori_pelanggaran' => 'No-Show / Ghosting (Melewati batas 3x24 jam)',
                'alasan_suspend' => 'Tidak menyerahkan sampel melewati batas 3x24 jam.',
            ])
            ->assertRedirect(route('laboran.suspend.index'))
            ->assertSessionHas('success');

        $pemohon->refresh();
        $this->assertTrue($pemohon->is_suspended);
        $this->assertSame(
            '[No-Show / Ghosting (Melewati batas 3x24 jam)] Tidak menyerahkan sampel melewati batas 3x24 jam.',
            $pemohon->alasan_suspend
        );

        // Filter status ditangguhkan & pencarian
        $this->actingAs($laboran)
            ->get(route('laboran.suspend.index', ['status' => 'ditangguhkan', 'search' => $pemohon->nomor_induk]))
            ->assertStatus(200)
            ->assertSee($pemohon->nama_lengkap)
            ->assertSee('Ditangguhkan');

        // Cabut suspend berhasil
        $this->actingAs($laboran)
            ->from(route('laboran.suspend.index'))
            ->patch(route('laboran.suspend.unsuspend', $pemohon->id))
            ->assertRedirect(route('laboran.suspend.index'))
            ->assertSessionHas('success');

        $pemohon->refresh();
        $this->assertFalse($pemohon->is_suspended);
        $this->assertNull($pemohon->alasan_suspend);
    }

    public function test_suspended_pemohon_is_blocked_from_pengajuan_and_sees_banner_on_home(): void
    {
        $alasan = '[Sampel Berbahaya / Melanggar SOP] Membawa reagen korosif tanpa izin.';
        $pemohon = $this->createPemohon([
            'is_suspended' => true,
            'alasan_suspend' => $alasan,
        ]);

        // Banner peringatan tampil di dashboard pemohon
        $this->actingAs($pemohon)
            ->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Akun Anda Sedang Ditangguhkan (Suspended)')
            ->assertSee($alasan);

        // Akses form pengajuan ditolak oleh middleware CheckNotSuspended
        $this->actingAs($pemohon)
            ->get(route('pengajuan.create'))
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('suspended');

        // Proses submit pengajuan juga ditolak oleh middleware CheckNotSuspended
        $this->actingAs($pemohon)
            ->post(route('pengajuan.store'), [])
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('suspended');

        // Setelah suspend dicabut, akses pengajuan terbuka kembali
        $pemohon->cabutSuspend();

        $this->actingAs($pemohon)
            ->get(route('pengajuan.create'))
            ->assertStatus(200)
            ->assertSee('Formulir Pengajuan Pengujian Sampel');
    }
}
