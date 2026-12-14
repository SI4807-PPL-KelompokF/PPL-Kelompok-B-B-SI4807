<?php

namespace App\Http\Controllers;

use App\Models\TiketPengujian;
use App\Services\LaporanExcelService;
use App\Services\LaporanPdfService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AdminLaporanController extends Controller
{
    /** @var LaporanExcelService */
    private $excelService;

    /** @var LaporanPdfService */
    private $pdfService;

    public function __construct(LaporanExcelService $excelService, LaporanPdfService $pdfService)
    {
        $this->middleware(['auth', 'admin']);
        $this->excelService = $excelService;
        $this->pdfService = $pdfService;
    }

    /**
     * Daftar status resmi TiketPengujian yang tersedia untuk filter laporan.
     *
     * @return array<int, string>
     */
    public static function statusOptions(): array
    {
        return [
            TiketPengujian::STATUS_MENUNGGU,
            TiketPengujian::STATUS_DALAM_ANTREAN,
            TiketPengujian::STATUS_SEDANG_DIUJI,
            TiketPengujian::STATUS_SELESAI,
            TiketPengujian::STATUS_DITOLAK,
            TiketPengujian::STATUS_DIBATALKAN,
        ];
    }

    /**
     * Tampilkan halaman laporan riwayat pengujian Admin beserta filter & tabel preview (SPK-18).
     */
    public function index(Request $request): View|RedirectResponse
    {
        $validator = $this->validateFilterInput($request);
        if ($validator->fails()) {
            return redirect()
                ->route('admin.laporan.index')
                ->withErrors($validator)
                ->withInput();
        }

        $filters = $this->extractFilters($validator->validated());

        $tikets = $this->buildFilteredQuery($filters)
            ->paginate(20)
            ->withQueryString();

        return view('admin.laporan', [
            'tikets' => $tikets,
            'filters' => $filters,
            'statusOptions' => self::statusOptions(),
            'totalFiltered' => $tikets->total(),
            'hasActiveFilters' => $this->hasActiveFilters($filters),
        ]);
    }

    /**
     * Ekspor hasil filter riwayat pengujian ke file Excel (.xlsx).
     */
    public function exportExcel(Request $request): Response
    {
        $validator = $this->validateFilterInput($request);
        if ($validator->fails()) {
            return redirect()
                ->route('admin.laporan.index')
                ->withErrors($validator)
                ->withInput();
        }

        $filters = $this->extractFilters($validator->validated());
        $tikets = $this->buildFilteredQuery($filters)->get();

        $binary = $this->excelService->generate($tikets, $filters);
        $filename = 'laporan-riwayat-pengujian.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'Content-Length' => (string) strlen($binary),
        ]);
    }

    /**
     * Ekspor hasil filter riwayat pengujian ke file PDF (.pdf).
     */
    public function exportPdf(Request $request): Response
    {
        $validator = $this->validateFilterInput($request);
        if ($validator->fails()) {
            return redirect()
                ->route('admin.laporan.index')
                ->withErrors($validator)
                ->withInput();
        }

        $filters = $this->extractFilters($validator->validated());
        $tikets = $this->buildFilteredQuery($filters)->get();

        $binary = $this->pdfService->generate($tikets, $filters);
        $filename = 'laporan-riwayat-pengujian.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'Content-Length' => (string) strlen($binary),
        ]);
    }

    /**
     * Validasi parameter filter tanggal dan status secara konsisten.
     */
    private function validateFilterInput(Request $request): \Illuminate\Contracts\Validation\Validator
    {
        $endDateRules = ['nullable', 'date_format:Y-m-d'];
        if ($request->filled('start_date')) {
            $endDateRules[] = 'after_or_equal:start_date';
        }

        return Validator::make(
            $request->only(['start_date', 'end_date', 'status']),
            [
                'start_date' => ['nullable', 'date_format:Y-m-d'],
                'end_date' => $endDateRules,
                'status' => ['nullable', 'string', Rule::in(self::statusOptions())],
            ],
            [
                'start_date.date_format' => 'Format tanggal mulai tidak valid (gunakan YYYY-MM-DD).',
                'end_date.date_format' => 'Format tanggal akhir tidak valid (gunakan YYYY-MM-DD).',
                'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal daripada tanggal mulai.',
                'status.in' => 'Status pengujian yang dipilih tidak valid.',
            ]
        );
    }

    /**
     * Normalisasi nilai filter tervalidasi.
     *
     * @param  array<string, mixed>  $validated
     * @return array{start_date: string, end_date: string, status: string}
     */
    private function extractFilters(array $validated): array
    {
        return [
            'start_date' => trim((string) ($validated['start_date'] ?? '')),
            'end_date' => trim((string) ($validated['end_date'] ?? '')),
            'status' => trim((string) ($validated['status'] ?? '')),
        ];
    }

    /**
     * Periksa apakah terdapat minimal satu filter aktif.
     *
     * @param  array{start_date: string, end_date: string, status: string}  $filters
     */
    private function hasActiveFilters(array $filters): bool
    {
        return $filters['start_date'] !== ''
            || $filters['end_date'] !== ''
            || $filters['status'] !== '';
    }

    /**
     * Bangun query reusable untuk tabel preview, ekspor Excel, dan ekspor PDF
     * agar sumber data dan kondisi filter selalu identik.
     *
     * @param  array{start_date: string, end_date: string, status: string}  $filters
     */
    private function buildFilteredQuery(array $filters): Builder
    {
        $query = TiketPengujian::query()
            ->with([
                'pemohon:id,name,nama_lengkap,nim_nip,fakultas',
                'mesinLab:id,nama_mesin,laboratorium',
            ]);

        if ($filters['start_date'] !== '') {
            $start = Carbon::createFromFormat('Y-m-d', $filters['start_date'])
                ->startOfDay()
                ->format('Y-m-d H:i:s');

            $query->whereRaw('COALESCE(submitted_at, created_at) >= ?', [$start]);
        }

        if ($filters['end_date'] !== '') {
            $end = Carbon::createFromFormat('Y-m-d', $filters['end_date'])
                ->endOfDay()
                ->format('Y-m-d H:i:s');

            $query->whereRaw('COALESCE(submitted_at, created_at) <= ?', [$end]);
        }

        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        return $query
            ->orderByRaw('COALESCE(submitted_at, created_at) DESC')
            ->orderByDesc('id');
    }
}
