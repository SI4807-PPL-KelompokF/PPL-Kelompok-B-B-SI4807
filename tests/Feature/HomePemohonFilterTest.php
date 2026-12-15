<?php

namespace Tests\Feature;

use App\Models\MesinLab;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePemohonFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $pemohon;
    private MesinLab $mesin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemohon = User::factory()->create([
            'role' => User::ROLE_PEMOHON,
        ]);

        $this->mesin = MesinLab::create([
            'nama_mesin' => 'Spektrofotometer UV-Vis',
            'kategori_layanan' => 'Material & Kimia',
            'laboratorium' => 'Lab Kimia',
            'status_mesin' => 'Aktif',
            'kuota_harian' => 5,
            'estimasi_sla_hari' => 2,
        ]);
    }

    private function buatTiket(array $data = []): TiketPengujian
    {
        $nomor = TiketPengujian::count() + 1;

        return TiketPengujian::create(array_merge([
            'nomor_tiket' => 'TLY-TEST-' . str_pad($nomor, 3, '0', STR_PAD_LEFT),
            'user_id' => $this->pemohon->id,
            'nama_pemohon' => $this->pemohon->name,
            'nim_nip' => '102022400284',
            'fakultas' => 'Fakultas Rekayasa Industri',
            'prodi' => 'S1 Sistem Informasi',
            'mesin_lab_id' => $this->mesin->id,
            'nama_sampel' => 'Sampel Pengujian',
            'instrumen' => $this->mesin->nama_mesin,
            'laboratorium' => $this->mesin->laboratorium,
            'status' => TiketPengujian::STATUS_MENUNGGU,
            'tanggal_uji' => now()->toDateString(),
            'submitted_at' => now(),
        ], $data));
    }

    public function test_pemohon_dapat_melihat_semua_tiket_miliknya(): void
    {
        $tiket = $this->buatTiket();

        $response = $this->actingAs($this->pemohon)
            ->get(route('home'));

        $response->assertOk();
        $response->assertSee($tiket->nomor_tiket);
        $response->assertSee('Semua');
        $response->assertSee('Menunggu');
        $response->assertSee('Antrean');
        $response->assertSee('Sedang Diuji');
        $response->assertSee('Selesai');
        $response->assertSee('Ditolak');
    }

    public function test_filter_status_menampilkan_tiket_yang_sesuai(): void
    {
        $menunggu = $this->buatTiket([
            'status' => TiketPengujian::STATUS_MENUNGGU,
            'nama_sampel' => 'Sampel Menunggu',
        ]);

        $selesai = $this->buatTiket([
            'status' => TiketPengujian::STATUS_SELESAI,
            'nama_sampel' => 'Sampel Selesai',
        ]);

        $response = $this->actingAs($this->pemohon)
            ->get(route('home', ['status' => 'selesai']));

        $response->assertOk();
        $response->assertSee($selesai->nomor_tiket);
        $response->assertDontSee($menunggu->nomor_tiket);
    }

    public function test_filter_status_antrean_sedang_diuji_dan_ditolak(): void
    {
        $statusOptions = [
            'antrean' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'sedang_diuji' => TiketPengujian::STATUS_SEDANG_DIUJI,
            'ditolak' => TiketPengujian::STATUS_DITOLAK,
        ];

        foreach ($statusOptions as $filter => $status) {
            $tiket = $this->buatTiket([
                'status' => $status,
                'nama_sampel' => 'Sampel ' . $filter,
            ]);

            $response = $this->actingAs($this->pemohon)
                ->get(route('home', ['status' => $filter]));

            $response->assertOk();
            $response->assertSee($tiket->nomor_tiket);
        }
    }

    public function test_pencarian_nomor_tiket_berfungsi(): void
    {
        $tiket = $this->buatTiket([
            'nomor_tiket' => 'TLY-CARI-001',
            'nama_sampel' => 'Sampel Khusus',
        ]);

        $response = $this->actingAs($this->pemohon)
            ->get(route('home', ['q' => 'TLY-CARI-001']));

        $response->assertOk();
        $response->assertSee($tiket->nomor_tiket);
    }

    public function test_pencarian_nama_sampel_berfungsi(): void
    {
        $tiket = $this->buatTiket([
            'nama_sampel' => 'Larutan Ekstrak Daun Sirih',
        ]);

        $response = $this->actingAs($this->pemohon)
            ->get(route('home', ['q' => 'Daun Sirih']));

        $response->assertOk();
        $response->assertSee($tiket->nomor_tiket);
    }

    public function test_pencarian_instrumen_dan_nama_mesin_berfungsi(): void
    {
        $tiket = $this->buatTiket([
            'instrumen' => 'Universal Testing Machine',
        ]);

        $responseInstrumen = $this->actingAs($this->pemohon)
            ->get(route('home', ['q' => 'Universal Testing']));

        $responseInstrumen->assertOk();
        $responseInstrumen->assertSee($tiket->nomor_tiket);

        $responseMesin = $this->actingAs($this->pemohon)
            ->get(route('home', ['q' => 'Spektrofotometer UV-Vis']));

        $responseMesin->assertOk();
        $responseMesin->assertSee($tiket->nomor_tiket);
    }

    public function test_pemohon_tidak_dapat_melihat_tiket_milik_pengguna_lain(): void
    {
        $penggunaLain = User::factory()->create([
            'role' => User::ROLE_PEMOHON,
        ]);

        $tiket = $this->buatTiket([
            'user_id' => $penggunaLain->id,
            'nomor_tiket' => 'TLY-RAHASIA-001',
            'nama_sampel' => 'Sampel Pengguna Lain',
        ]);

        $response = $this->actingAs($this->pemohon)
            ->get(route('home'));

        $response->assertOk();
        $response->assertDontSee($tiket->nomor_tiket);
        $response->assertDontSee('Sampel Pengguna Lain');
    }

    public function test_paginasi_menampilkan_maksimal_sepuluh_tiket_per_halaman(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->buatTiket([
                'nama_sampel' => 'Sampel Pagination ' . $i,
                'tanggal_uji' => now()->addDays($i)->toDateString(),
            ]);
        }

        $response = $this->actingAs($this->pemohon)
            ->get(route('home'));

        $response->assertOk();

        $this->assertCount(10, $response->viewData('tiketSaya'));

        $halamanKedua = $this->actingAs($this->pemohon)
            ->get(route('home', ['page' => 2]));

        $halamanKedua->assertOk();

        $this->assertCount(2, $halamanKedua->viewData('tiketSaya'));
    }

    public function test_pencarian_tetap_berlaku_saat_pindah_halaman(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->buatTiket([
                'nama_sampel' => 'Sampel Pagination Cari ' . $i,
                'tanggal_uji' => now()->addDays($i)->toDateString(),
            ]);
        }

        $response = $this->actingAs($this->pemohon)
            ->get(route('home', [
                'q' => 'Pagination Cari',
                'page' => 2,
            ]));

        $response->assertOk();
        $response->assertViewHas('search', 'Pagination Cari');
        $response->assertSee('q=Pagination');
    }
}
