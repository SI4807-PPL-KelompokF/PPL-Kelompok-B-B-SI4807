<?php

namespace Tests\Feature;

use App\Models\MesinLab;
use App\Models\TiketPengujian;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Spk27NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        $privateDir = storage_path('app/private/dokumen_hasil');
        if (is_dir($privateDir)) {
            File::deleteDirectory($privateDir);
        }

        $publicDir = storage_path('app/public/identitas');
        if (is_dir($publicDir)) {
            File::deleteDirectory($publicDir);
        }

        parent::tearDown();
    }

    private function createUser(string $role, string $email, string $name, array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'name' => $name,
            'nama_lengkap' => $name,
            'email' => $email,
            'password' => Hash::make('Telyuji#2026'),
            'role' => $role,
        ], $extra));
    }

    private function createMesin(): MesinLab
    {
        return MesinLab::create([
            'nama_mesin' => 'Spektrofotometer UV-Vis SPK27',
            'kategori_layanan' => 'Kimia & Material',
            'laboratorium' => 'Lab Material Maju',
            'status_mesin' => 'Aktif',
            'kuota_harian' => 10,
            'estimasi_sla_hari' => 2,
            'sop_penyiapan' => 'Gunakan vial kaca bersih.',
        ]);
    }

    private function createTiket(User $pemohon, string $nomorTiket, string $jenis = 'fisik', string $status = TiketPengujian::STATUS_MENUNGGU): TiketPengujian
    {
        return TiketPengujian::create([
            'nomor_tiket' => $nomorTiket,
            'user_id' => $pemohon->id,
            'nama_pemohon' => $pemohon->displayName(),
            'nim_nip' => '102022400270',
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'nama_sampel' => 'Sampel SPK27 ' . $nomorTiket,
            'instrumen' => 'Spektrofotometer UV-Vis',
            'laboratorium' => 'Lab Material Maju',
            'jenis_sampel' => $jenis,
            'status' => $status,
            'tanggal_uji' => now()->addDay()->toDateString(),
        ]);
    }

    public function test_tamu_tidak_dapat_mengakses_pusat_notifikasi_dan_lonceng_hanya_tampil_saat_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('dusk="notif-bell-btn"', false);

        $this->get(route('notifications.index'))
            ->assertRedirect(route('login'));

        $this->post(route('notifications.read-all'))
            ->assertRedirect(route('login'));
    }

    public function test_pemohon_menerima_notifikasi_ktm_disetujui_dan_ditolak(): void
    {
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.ktm27@telkomuniversity.ac.id', 'Laboran KTM');
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.ktm27@telkomuniversity.ac.id', 'Pemohon KTM', [
            'foto_identitas' => 'identitas/dummy-ktm.jpg',
            'status_validasi_ktm' => 'Belum Tervalidasi',
        ]);

        // Setujui KTM
        $this->actingAs($laboran)
            ->post(route('laboran.validasi.ktm.approve', $pemohon->id))
            ->assertRedirect();

        // Tolak KTM dengan alasan
        $this->actingAs($laboran)
            ->post(route('laboran.validasi.ktm.reject', $pemohon->id), [
                'catatan_penolakan' => 'Foto KTM buram tidak terbaca.',
            ])
            ->assertRedirect();

        $notifications = $pemohon->fresh()->notifications()->orderBy('created_at')->get();
        $this->assertCount(2, $notifications);

        $categories = $notifications->pluck('data.category')->all();
        $this->assertContains('ktm_approved', $categories);
        $this->assertContains('ktm_rejected', $categories);
    }

    public function test_pemohon_menerima_notifikasi_sampel_diterima_ditolak_lhu_terbit_revisi_dan_diskusi_pbi17(): void
    {
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.flow27@telkomuniversity.ac.id', 'Nadia Pemohon');
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.flow27@telkomuniversity.ac.id', 'Raka Laboran');

        // 1. Sampel fisik diterima & diproses
        $tiketFisik = $this->createTiket($pemohon, 'TLY-SPK27-001', 'fisik', TiketPengujian::STATUS_MENUNGGU);

        $this->actingAs($laboran)
            ->post(route('laboran.antrean.terima-fisik', $tiketFisik->nomor_tiket))
            ->assertRedirect();

        $this->actingAs($laboran)
            ->post(route('laboran.antrean.proses-mesin', $tiketFisik->nomor_tiket))
            ->assertRedirect();

        // 2. LHU terbit perdana & revisi
        $pdfV1 = UploadedFile::fake()->createWithContent('LHU-v1.pdf', '%PDF-1.4 Hasil V1');
        $this->actingAs($laboran)
            ->post(route('laboran.pengujian.upload', $tiketFisik->nomor_tiket), [
                'berkas_hasil' => $pdfV1,
                'catatan_laboran' => 'Terbit versi awal.',
            ])
            ->assertRedirect();

        $pdfV2 = UploadedFile::fake()->createWithContent('LHU-v2.pdf', '%PDF-1.4 Hasil V2');
        $this->actingAs($laboran)
            ->post(route('laboran.pengujian.upload', $tiketFisik->nomor_tiket), [
                'berkas_hasil' => $pdfV2,
                'catatan_laboran' => 'Perbaikan lampiran grafik.',
            ])
            ->assertRedirect();

        // 3. Sampel digital diterima lalu status diubah menjadi Ditolak (model event hook)
        $tiketDitolak = $this->createTiket($pemohon, 'TLY-SPK27-002', 'digital', TiketPengujian::STATUS_MENUNGGU);
        $this->actingAs($laboran)
            ->post(route('laboran.antrean.verifikasi-digital', $tiketDitolak->nomor_tiket))
            ->assertRedirect();

        $tiketDitolak->update([
            'status' => TiketPengujian::STATUS_DITOLAK,
            'rejected_at' => now(),
            'alasan_penolakan' => 'File tautan cloud terkunci privat.',
        ]);

        // 4. Pesan diskusi baru PBI-17 dari Laboran ke Pemohon
        app(NotifikasiService::class)->notifyPesanDiskusiBaru(
            $tiketFisik,
            $laboran,
            'Mohon konfirmasi parameter rentang panjang gelombang uji UV-Vis.'
        );

        $categories = $pemohon->fresh()->notifications()->get()->pluck('data.category')->all();
        $this->assertContains('sampel_diterima', $categories);
        $this->assertContains('sampel_diproses', $categories);
        $this->assertContains('lhu_published', $categories);
        $this->assertContains('lhu_revised', $categories);
        $this->assertContains('sampel_ditolak', $categories);
        $this->assertContains('diskusi_baru', $categories);

        // Pastikan hanya ada 1 notifikasi penolakan (tidak terduplikasi)
        $rejectedCount = collect($categories)->filter(fn ($c) => $c === 'sampel_ditolak')->count();
        $this->assertSame(1, $rejectedCount);
    }

    public function test_laboran_menerima_notifikasi_pengajuan_baru_dan_unggahan_ktm_baru(): void
    {
        \App\Models\Fakultas::seedDefaultData();
        $mesin = $this->createMesin();

        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.lab27@telkomuniversity.ac.id', 'Mahasiswa Pengaju');
        $laboranA = $this->createUser(User::ROLE_LABORAN, 'laboran.a27@telkomuniversity.ac.id', 'Laboran Pertama');
        $laboranB = $this->createUser(User::ROLE_LABORAN, 'laboran.b27@telkomuniversity.ac.id', 'Laboran Kedua');

        // 1. Unggah KTM baru oleh Pemohon
        $ktmFile = UploadedFile::fake()->create('ktm-baru.pdf', 120, 'application/pdf');
        $this->actingAs($pemohon)->put(route('profil.update'), [
            'nama_lengkap' => 'Mahasiswa Pengaju',
            'nomor_induk' => '102022400271',
            'fakultas_id' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi_id' => 'S1 Sistem Informasi',
            'foto_identitas' => $ktmFile,
        ])->assertRedirect(route('profil.show'));

        // 2. Pengajuan uji baru oleh Pemohon
        $this->actingAs($pemohon)->post(route('pengajuan.store'), [
            'nama_pemohon' => 'Mahasiswa Pengaju',
            'nim_nip' => '102022400271',
            'fakultas' => 'Fakultas Rekayasa Industri (FRI)',
            'prodi' => 'S1 Sistem Informasi',
            'mesin_lab_id' => $mesin->id,
            'nama_sampel' => 'Katalis Ni/Al2O3',
            'deskripsi_sampel' => 'Serbuk halus 100 mg dalam vial.',
            'tujuan_pengujian' => 'Analisis absorbansi UV-Vis.',
            'jenis_sampel' => 'fisik',
            'tanggal_uji' => now()->addDay()->toDateString(),
        ])->assertRedirect();

        foreach ([$laboranA, $laboranB] as $lab) {
            $cats = $lab->fresh()->notifications()->get()->pluck('data.category')->all();
            $this->assertContains('unggah_ktm_baru', $cats);
            $this->assertContains('pengajuan_baru', $cats);
        }
    }

    public function test_badge_unread_tandai_satu_dibaca_dan_tandai_semua_sudah_dibaca(): void
    {
        $pemohon = $this->createUser(User::ROLE_PEMOHON, 'pemohon.ui27@telkomuniversity.ac.id', 'Pemohon Badge');
        $other = $this->createUser(User::ROLE_PEMOHON, 'pemohon.other27@telkomuniversity.ac.id', 'Pemohon Lain');
        $laboran = $this->createUser(User::ROLE_LABORAN, 'laboran.ui27@telkomuniversity.ac.id', 'Laboran Badge');

        $tiket = $this->createTiket($pemohon, 'TLY-SPK27-BADGE', 'fisik', TiketPengujian::STATUS_MENUNGGU);
        $service = app(NotifikasiService::class);
        $service->notifyKtmApproved($pemohon, $laboran);
        $service->notifySampelDiterima($tiket, 'fisik');
        $service->notifyPesanDiskusiBaru($tiket, $laboran, 'Halo, sampel sudah masuk meja lab.');

        $this->assertSame(3, $pemohon->fresh()->unreadNotifications()->count());

        // Halaman pusat notifikasi dan navbar bell menampilkan unread badge 3 tanpa tag <style>
        $page = $this->actingAs($pemohon)->get(route('notifications.index'));
        $page->assertOk()
            ->assertSee('dusk="notif-bell-btn"', false)
            ->assertSee('dusk="notif-unread-badge"', false)
            ->assertSee('Tandai semua sudah dibaca')
            ->assertSee('Identitas &amp; KTM Tervalidasi', false)
            ->assertSee('Sampel Fisik TLY-SPK27-BADGE Diterima')
            ->assertDontSee('<style>', false);

        // Isolasi kepemilikan: user lain tidak bisa menandai notifikasi milik pemohon
        $firstNotif = $pemohon->notifications()->firstOrFail();
        $this->actingAs($other)
            ->post(route('notifications.read', $firstNotif->id))
            ->assertNotFound();

        // Menandai satu notifikasi sebagai dibaca dan redirect ke target URL
        $this->actingAs($pemohon)
            ->post(route('notifications.read', $firstNotif->id))
            ->assertRedirect($firstNotif->data['url']);

        $this->assertSame(2, $pemohon->fresh()->unreadNotifications()->count());

        // Filter unread hanya menampilkan 2 item
        $this->actingAs($pemohon)
            ->get(route('notifications.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertSee('Belum Dibaca');

        // Tandai semua sudah dibaca
        $this->actingAs($pemohon)
            ->from(route('notifications.index'))
            ->post(route('notifications.read-all'))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('status', 'Semua notifikasi telah ditandai sudah dibaca.');

        $this->assertSame(0, $pemohon->fresh()->unreadNotifications()->count());

        // Navbar tidak lagi merender unread badge saat unread = 0
        $this->actingAs($pemohon)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('dusk="notif-unread-badge"', false);
    }
}
