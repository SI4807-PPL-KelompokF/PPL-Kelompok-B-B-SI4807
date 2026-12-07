<?php

namespace App\Http\Controllers;

use App\Models\AuditTrail;
use App\Models\TiketPengujian;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAuditTrailController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'admin']);
    }

    /**
     * Tampilkan tabel rekam jejak Audit Trail sistem beserta pencarian nomor resi (PBI-15).
     */
    public function index(Request $request): View
    {
        $statusOptions = [
            TiketPengujian::STATUS_MENUNGGU,
            TiketPengujian::STATUS_DALAM_ANTREAN,
            TiketPengujian::STATUS_SEDANG_DIUJI,
            TiketPengujian::STATUS_SELESAI,
            TiketPengujian::STATUS_DITOLAK,
        ];

        $search = trim((string) $request->query('q', ''));
        $rawStatus = trim((string) $request->query('status', ''));
        $statusFilter = in_array($rawStatus, $statusOptions, true) ? $rawStatus : '';

        $logs = AuditTrail::with(['tiketPengujian', 'user'])
            ->searchResi($search)
            ->filterStatusBaru($statusFilter)
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $metrics = [
            'total_logs' => AuditTrail::count(),
            'tiket_tercatat' => AuditTrail::distinct()->count('tiket_pengujian_id'),
            'hari_ini' => AuditTrail::whereDate('created_at', today())->count(),
            'hasil_filter' => $logs->total(),
        ];

        return view('admin.audit-trail', [
            'logs' => $logs,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'statusOptions' => $statusOptions,
            'metrics' => $metrics,
        ]);
    }
}
