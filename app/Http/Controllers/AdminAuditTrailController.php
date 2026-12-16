<?php

namespace App\Http\Controllers;

use App\Models\AuditTrail;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAuditTrailController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'admin']);
    }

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
        $statusFilter = in_array($rawStatus, $statusOptions, true)
            ? $rawStatus
            : '';

        // Filter tanggal
        $startDate = $request->query('start_date', '');
        $endDate = $request->query('end_date', '');

        $isValidDate = function ($value): bool {
            if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return false;
            }

            $date = \DateTime::createFromFormat('!Y-m-d', $value);
            $errors = \DateTime::getLastErrors();

            return $date !== false
                && ($errors === false || (
                    $errors['warning_count'] === 0
                    && $errors['error_count'] === 0
                ))
                && $date->format('Y-m-d') === $value;
        };

        $startDate = $isValidDate($startDate) ? $startDate : '';
        $endDate = $isValidDate($endDate) ? $endDate : '';

        // Filter aktor / pengguna
        $rawUserId = $request->query('user_id');
        $userId = filter_var($rawUserId, FILTER_VALIDATE_INT) !== false
            ? (int) $rawUserId
            : null;

        $actorOptions = User::whereIn(
            'id',
            AuditTrail::whereNotNull('user_id')->select('user_id')
        )
            ->orderBy('name')
            ->get(['id', 'name']);

        if ($userId !== null && !$actorOptions->contains('id', $userId)) {
            $userId = null;
        }

        // Filter aksi
        $actionOptions = AuditTrail::query()
            ->whereNotNull('aksi')
            ->distinct()
            ->orderBy('aksi')
            ->pluck('aksi');

        $rawAction = trim((string) $request->query('aksi', ''));
        $actionFilter = $actionOptions->contains($rawAction)
            ? $rawAction
            : '';

        // Query audit trail
        $logsQuery = AuditTrail::with(['tiketPengujian', 'user'])
            ->searchResi($search)
            ->filterStatusBaru($statusFilter);

        if ($startDate !== '') {
            $logsQuery->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate !== '') {
            $logsQuery->whereDate('created_at', '<=', $endDate);
        }

        if ($userId !== null) {
            $logsQuery->where('user_id', $userId);
        }

        if ($actionFilter !== '') {
            $logsQuery->where('aksi', $actionFilter);
        }

        $logs = $logsQuery
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        // Statistik audit trail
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
            'startDate' => $startDate,
            'endDate' => $endDate,
            'userId' => $userId,
            'actorOptions' => $actorOptions,
            'actionFilter' => $actionFilter,
            'actionOptions' => $actionOptions,
            'metrics' => $metrics,
        ]);
    }
}
