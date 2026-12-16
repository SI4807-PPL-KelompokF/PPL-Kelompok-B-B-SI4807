<?php

namespace App\Http\Controllers;

use App\Models\TiketPengujian;
use App\Services\DokumenHasilUjiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Tampilkan halaman kerja sesuai peran pengguna (Admin / Laboran / Pemohon).
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        if ($user && $user->isAdmin()) {
            return app(DashboardController::class)->index($request);
        }

        if ($user && $user->isLaboran()) {
            return app(LaboranHasilUjiController::class)->index($request);
        }

        $tiketSaya = collect();

        $metrics = [
            'total' => 0,
            'menunggu' => 0,
            'dalam_antrean' => 0,
            'sedang_diuji' => 0,
            'selesai' => 0,
            'ditolak' => 0,
        ];

        // Pilihan status yang tersedia pada tab filter.
        $statusOptions = [
            'menunggu' => TiketPengujian::STATUS_MENUNGGU,
            'antrean' => TiketPengujian::STATUS_DALAM_ANTREAN,
            'sedang_diuji' => TiketPengujian::STATUS_SEDANG_DIUJI,
            'selesai' => TiketPengujian::STATUS_SELESAI,
            'ditolak' => TiketPengujian::STATUS_DITOLAK,
        ];

        // Pastikan parameter yang diterima berupa teks.
        $requestedStatus = $request->query('status', 'semua');
        $activeStatus = is_string($requestedStatus) && (
            $requestedStatus === 'semua' ||
            array_key_exists($requestedStatus, $statusOptions)
        ) ? $requestedStatus : 'semua';

        $requestedSearch = $request->query('q', '');
        $search = is_string($requestedSearch) ? trim($requestedSearch) : '';

        try {
            if ($user && $user->id && Schema::hasTable('tiket_pengujian')) {
                // Query dasar selalu dibatasi untuk tiket milik pemohon yang login.
                $baseQuery = TiketPengujian::query()
                    ->where('user_id', $user->id);

                // Statistik dihitung dari seluruh tiket, sebelum filter diterapkan.
                $metrics = [
                    'total' => (clone $baseQuery)->count(),

                    'menunggu' => (clone $baseQuery)
                        ->whereIn('status', [
                            TiketPengujian::STATUS_MENUNGGU,
                            TiketPengujian::STATUS_DALAM_ANTREAN,
                        ])->count(),

                    'dalam_antrean' => (clone $baseQuery)
                        ->where('status', TiketPengujian::STATUS_DALAM_ANTREAN)
                        ->count(),

                    'sedang_diuji' => (clone $baseQuery)
                        ->where('status', TiketPengujian::STATUS_SEDANG_DIUJI)
                        ->count(),

                    'selesai' => (clone $baseQuery)
                        ->where('status', TiketPengujian::STATUS_SELESAI)
                        ->count(),

                    'ditolak' => (clone $baseQuery)
                        ->where('status', TiketPengujian::STATUS_DITOLAK)
                        ->count(),
                ];

                $query = TiketPengujian::with([
                    'dokumenHasil',
                    'mesinLab',
                ])->where('user_id', $user->id);

                // Filter status berdasarkan tab yang dipilih.
                if ($activeStatus !== 'semua') {
                    $query->where('status', $statusOptions[$activeStatus]);
                }

                // Cari berdasarkan nomor tiket, nama sampel, atau nama instrumen/mesin.
                if ($search !== '') {
                    $query->where(function ($subQuery) use ($search) {
                        $subQuery
                            ->where('nomor_tiket', 'like', "%{$search}%")
                            ->orWhere('nama_sampel', 'like', "%{$search}%")
                            ->orWhere('instrumen', 'like', "%{$search}%")
                            ->orWhereHas('mesinLab', function ($machineQuery) use ($search) {
                                $machineQuery->where('nama_mesin', 'like', "%{$search}%");
                            });
                    });
                }

                $tiketSaya = $query
                    ->orderByDesc('tanggal_uji')
                    ->orderByDesc('id')
                    ->paginate(10)
                    ->withQueryString();
            }
        } catch (\Throwable $e) {
            // Fallback apabila tabel atau relasi belum tersedia.
        }

        return view('home', compact(
            'tiketSaya',
            'metrics',
            'statusOptions',
            'activeStatus',
            'search'
        ));
    }

    /**
     * Unduh Laporan Hasil Uji (LHU) terenkripsi untuk tiket milik pemohon yang bersangkutan.
     */
    public function downloadHasil(string $nomorTiket, DokumenHasilUjiService $hasilUjiService)
    {
        $tiket = TiketPengujian::with('dokumenHasil')
            ->where('nomor_tiket', $nomorTiket)
            ->firstOrFail();

        abort_unless(
            $tiket->isOwnedBy(Auth::user()),
            403,
            'Anda tidak memiliki izin untuk mengunduh dokumen hasil uji ini.'
        );
        abort_unless(
            $tiket->isCompleted(),
            403,
            'Dokumen hasil uji hanya dapat diunduh apabila status pengajuan sudah Selesai.'
        );
        abort_unless(
            $tiket->dokumenHasil !== null,
            404,
            'Laporan Hasil Uji belum tersedia.'
        );

        return $hasilUjiService->downloadResponse($tiket);
    }
}
