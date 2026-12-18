<?php

namespace Tests\Feature;

use App\Models\MesinLab;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi02SuspendAkunTest extends TestCase
{
    use RefreshDatabase;

    private User $laboran;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->laboran = User::factory()->create([
            'name' => 'Laboran QA PBI-02',
            'nama_lengkap' => 'Laboran QA PBI-02',
            'email' => 'laboran.qa.pbi02@telkomuniversity.ac.id',
            'role' => User::ROLE_LABORAN,
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Admin QA PBI-02',
            'nama_lengkap' => 'Admin QA PBI-02',
            'email' => 'admin.qa.pbi02@telkomuniversity.ac.id',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function createPemohon(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Pemohon QA Suspend',
            'nama_lengkap' => 'Pemohon QA Suspend',
            'nomor_induk' => '102022400321',
            'email' => 'pemohon.qa.pbi02@student.telkomuniversity.ac.id',
            'role' => User::ROLE_PEMOHON,
            'is_suspended' => false,
            'alasan_suspend' => null,
        ], $overrides));
    }

    public function test_hanya_laboran_yang_boleh_mengakses_endpoint_suspend_dan_unsuspend(): void
    {
        $pemohonLain = $this->createPemohon([
            'nomor_induk' => '102022400322',
            'email' => 'pemohon.lain.pbi02@student.telkomuniversity.ac.id',
        ]);
        $target = $this->createPemohon([
            'nomor_induk' => '102022400323',
            'email' => 'target.pbi02@student.telkomuniversity.ac.id',
        ]);

        $this->get(route('laboran.suspend.index'))->assertRedirect(route('login'));
        $this->post(route('laboran.suspend.store', $target->id), [
            'alasan_suspend' => 'Pelanggaran berulang pada meja laboratorium.',
        ])->assertRedirect(route('login'));
        $this->patch(route('laboran.suspend.unsuspend', $target->id))->assertRedirect(route('login'));

        foreach ([$pemohonLain, $this->admin] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)
                ->get(route('laboran.suspend.index'))
                ->assertForbidden();

            $this->actingAs($unauthorizedUser)
                ->post(route('laboran.suspend.store', $target->id), [
                    'alasan_suspend' => 'Percobaan suspend tanpa hak akses.',
                ])
                ->assertForbidden();

            $this->actingAs($unauthorizedUser)
                ->patch(route('laboran.suspend.unsuspend', $target->id))
                ->assertForbidden();
        }

        $target->refresh();
        $this->assertFalse($target->is_suspended);
        $this->assertNull($target->alasan_suspend);
    }

    public function test_laboran_menangguhkan_akun_dengan_alasan_wajib_dan_validasi_gagal_ditolak(): void
    {
        $targetDenganKategori = $this->createPemohon([
            'nomor_induk' => '102022400324',
            'email' => 'target.kategori@student.telkomuniversity.ac.id',
        ]);
        $targetTanpaKategori = $this->createPemohon([
            'nomor_induk' => '102022400325',
            'email' => 'target.tanpa.kategori@student.telkomuniversity.ac.id',
        ]);

        foreach (['', '     ', 'abc'] as $alasanTidakValid) {
            $this->actingAs($this->laboran)
                ->from(route('laboran.suspend.index'))
                ->post(route('laboran.suspend.store', $targetDenganKategori->id), [
                    'kategori_pelanggaran' => 'No-Show / Ghosting (Melewati batas 3x24 jam)',
                    'alasan_suspend' => $alasanTidakValid,
                ])
                ->assertRedirect(route('laboran.suspend.index'))
                ->assertSessionHasErrors('alasan_suspend');

            $targetDenganKategori->refresh();
            $this->assertFalse($targetDenganKategori->is_suspended);
            $this->assertNull($targetDenganKategori->alasan_suspend);
        }

        $this->actingAs($this->laboran)
            ->from(route('laboran.suspend.index'))
            ->post(route('laboran.suspend.store', $targetDenganKategori->id), [
                'kategori_pelanggaran' => 'Sampel Berbahaya / Melanggar SOP',
                'alasan_suspend' => '  Membawa larutan asam pekat tanpa wadah sekunder.  ',
            ])
            ->assertRedirect(route('laboran.suspend.index'))
            ->assertSessionHas('success');

        $targetDenganKategori->refresh();
        $this->assertTrue($targetDenganKategori->is_suspended);
        $this->assertSame(
            '[Sampel Berbahaya / Melanggar SOP] Membawa larutan asam pekat tanpa wadah sekunder.',
            $targetDenganKategori->alasan_suspend
        );

        $this->actingAs($this->laboran)
            ->from(route('laboran.suspend.index'))
            ->post(route('laboran.suspend.store', $targetTanpaKategori->id), [
                'kategori_pelanggaran' => '',
                'alasan_suspend' => '  Mengabaikan jadwal penyerahan spesimen berulang.  ',
            ])
            ->assertRedirect(route('laboran.suspend.index'))
            ->assertSessionHas('success');

        $targetTanpaKategori->refresh();
        $this->assertTrue($targetTanpaKategori->is_suspended);
        $this->assertSame(
            'Mengabaikan jadwal penyerahan spesimen berulang.',
            $targetTanpaKategori->alasan_suspend
        );
    }

    public function test_filter_status_pencarian_dan_metrik_halaman_suspend_akurat_serta_bebas_style_inline(): void
    {
        $pemohonAktif = $this->createPemohon([
            'name' => 'Alya Aktif',
            'nama_lengkap' => 'Alya Aktif',
            'nomor_induk' => '102022400331',
            'email' => 'alya.aktif@student.telkomuniversity.ac.id',
        ]);
        $pemohonSuspend = $this->createPemohon([
            'name' => 'Bima Ditangguhkan',
            'nama_lengkap' => 'Bima Ditangguhkan',
            'nomor_induk' => '102022400332',
            'email' => 'bima.suspend@student.telkomuniversity.ac.id',
            'is_suspended' => true,
            'alasan_suspend' => '[Lainnya] Menumpuk sisa botol uji di meja lab.',
        ]);

        $allPage = $this->actingAs($this->laboran)->get(route('laboran.suspend.index'));
        $allPage->assertOk()
            ->assertSee($pemohonAktif->nama_lengkap)
            ->assertSee($pemohonSuspend->nama_lengkap)
            ->assertSee('minlength="5"', false)
            ->assertSee('Minimal 5 karakter')
            ->assertSee('dark:bg-gray-900', false)
            ->assertSee('dark:text-white', false)
            ->assertDontSee('<style', false);

        $aktifPage = $this->actingAs($this->laboran)
            ->get(route('laboran.suspend.index', ['status' => 'aktif']));
        $aktifPage->assertOk()
            ->assertSee($pemohonAktif->nama_lengkap)
            ->assertDontSee($pemohonSuspend->nama_lengkap);

        $suspendPage = $this->actingAs($this->laboran)
            ->get(route('laboran.suspend.index', [
                'status' => 'ditangguhkan',
                'search' => $pemohonSuspend->nomor_induk,
            ]));
        $suspendPage->assertOk()
            ->assertSee($pemohonSuspend->nama_lengkap)
            ->assertSee('Menumpuk sisa botol uji di meja lab.')
            ->assertDontSee($pemohonAktif->nama_lengkap);
    }

    public function test_middleware_check_not_suspended_memblokir_pengajuan_baru_namun_izinkan_pelacakan(): void
    {
        $mesin = MesinLab::create([
            'nama_mesin' => 'Spektrofotometer PBI02',
            'kategori_layanan' => 'Material & Kimia Terapan',
            'laboratorium' => 'Lab Material Maju',
            'status_mesin' => MesinLab::STATUS_AKTIF,
            'kuota_harian' => 5,
            'estimasi_sla_hari' => 2,
        ]);

        $alasan = '[No-Show / Ghosting (Melewati batas 3x24 jam)] Tidak menyerahkan sampel fisik sesuai jadwal.';
        $pemohon = $this->createPemohon([
            'nomor_induk' => '102022400340',
            'email' => 'pemohon.blocked.pbi02@student.telkomuniversity.ac.id',
            'is_suspended' => true,
            'alasan_suspend' => $alasan,
        ]);

        $tiketLama = TiketPengujian::create([
            'nomor_tiket' => 'TLY-PBI02-EXIST-01',
            'user_id' => $pemohon->id,
            'mesin_lab_id' => $mesin->id,
            'nama_pemohon' => $pemohon->displayName(),
            'nim_nip' => $pemohon->nomor_induk,
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'nama_sampel' => 'Sampel Sebelum Suspend',
            'jenis_sampel' => 'fisik',
            'instrumen' => $mesin->nama_mesin,
            'laboratorium' => $mesin->laboratorium,
            'status' => TiketPengujian::STATUS_SEDANG_DIUJI,
            'tanggal_uji' => now()->addDay()->toDateString(),
            'submitted_at' => now()->subDay(),
        ]);

        $this->actingAs($pemohon)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('dusk="suspended-banner"', false)
            ->assertSee($alasan);

        $this->actingAs($pemohon)
            ->get(route('pengajuan.show', $tiketLama->nomor_tiket))
            ->assertOk()
            ->assertSee($tiketLama->nomor_tiket);

        $this->actingAs($pemohon)
            ->get(route('pengajuan.create'))
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('suspended');

        $this->actingAs($pemohon)
            ->post(route('pengajuan.store'), [
                'nama_pemohon' => $pemohon->displayName(),
                'nim_nip' => $pemohon->nomor_induk,
                'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
                'prodi' => 'S1 Sistem Informasi',
                'mesin_lab_id' => $mesin->id,
                'nama_sampel' => 'Sampel Terblokir Middleware',
                'deskripsi_sampel' => 'Seharusnya gagal disimpan saat akun ditangguhkan.',
                'tujuan_pengujian' => 'Verifikasi middleware CheckNotSuspended',
                'jenis_sampel' => 'fisik',
                'tanggal_uji' => now()->addDays(2)->toDateString(),
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('suspended');

        $this->assertSame(1, TiketPengujian::where('user_id', $pemohon->id)->count());

        // Jika alasan_suspend kosong padahal is_suspended true, middleware tetap memberi alasan fallback
        $pemohon->forceFill(['alasan_suspend' => null])->save();
        $redirectFallback = $this->actingAs($pemohon)->get(route('pengajuan.create'));
        $redirectFallback->assertRedirect(route('home'))
            ->assertSessionHasErrors('suspended');
        $this->assertStringContainsString(
            'Pelanggaran tata tertib / SOP laboratorium.',
            session('errors')->first('suspended')
        );
    }

    public function test_unsuspend_oleh_laboran_memulihkan_akses_pengajuan_baru_secara_penuh(): void
    {
        $mesin = MesinLab::create([
            'nama_mesin' => 'FTIR Pemulihan PBI02',
            'kategori_layanan' => 'Material & Kimia Terapan',
            'laboratorium' => 'Lab Material Maju',
            'status_mesin' => MesinLab::STATUS_AKTIF,
            'kuota_harian' => 5,
            'estimasi_sla_hari' => 2,
        ]);

        $pemohon = $this->createPemohon([
            'nomor_induk' => '102022400350',
            'email' => 'pemohon.pulih.pbi02@student.telkomuniversity.ac.id',
            'is_suspended' => true,
            'alasan_suspend' => '[Lainnya] Keterlambatan pengambilan sisa spesimen.',
        ]);

        $this->actingAs($pemohon)
            ->get(route('pengajuan.create'))
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('suspended');

        $this->actingAs($this->laboran)
            ->from(route('laboran.suspend.index'))
            ->patch(route('laboran.suspend.unsuspend', $pemohon->id))
            ->assertRedirect(route('laboran.suspend.index'))
            ->assertSessionHas('success');

        $pemohon->refresh();
        $this->assertFalse($pemohon->is_suspended);
        $this->assertNull($pemohon->alasan_suspend);

        $this->actingAs($pemohon)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('Akun Anda Sedang Ditangguhkan (Suspended)');

        $this->actingAs($pemohon)
            ->get(route('pengajuan.create'))
            ->assertOk()
            ->assertSee('Formulir Pengajuan Pengujian Sampel');

        $storeResponse = $this->actingAs($pemohon)
            ->post(route('pengajuan.store'), [
                'nama_pemohon' => $pemohon->displayName(),
                'nim_nip' => $pemohon->nomor_induk,
                'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
                'prodi' => 'S1 Sistem Informasi',
                'mesin_lab_id' => $mesin->id,
                'nama_sampel' => 'Sampel Pasca Pemulihan Akses',
                'deskripsi_sampel' => 'Serbuk halus 50 mg pasca sanksi dicabut.',
                'tujuan_pengujian' => 'Memastikan form pengajuan kembali dapat dikirim normal.',
                'jenis_sampel' => 'fisik',
                'tanggal_uji' => now()->addDay()->toDateString(),
            ]);

        $tiketBaru = TiketPengujian::where('user_id', $pemohon->id)->first();
        $this->assertNotNull($tiketBaru);
        $storeResponse->assertRedirect(route('pengajuan.show', $tiketBaru->nomor_tiket));
        $this->assertSame(TiketPengujian::STATUS_MENUNGGU, $tiketBaru->status);
    }
}
