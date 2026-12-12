<?php

namespace App\Http\Controllers;

use App\Models\AuditTrail;
use App\Models\TiketPengujian;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LaboranAntreanController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'laboran']);
    }

    /**
     * Menampilkan antrean penerimaan sampel & progres pengujian Laboran (PBI-10).
     */
    public function index(Request $request)
    {
        $statusFilter = $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));
        $scan = trim((string) $request->query('scan', ''));
        $tugasSaya = $request->boolean('tugas_saya');

        $baseActive = TiketPengujian::whereIn('status', [
            TiketPengujian::STATUS_MENUNGGU,
            TiketPengujian::STATUS_DALAM_ANTREAN,
        ]);

        $metrics = [
            'total' => (clone $baseActive)->count(),
            'menunggu' => TiketPengujian::where('status', TiketPengujian::STATUS_MENUNGGU)->count(),
            'antrean' => TiketPengujian::where('status', TiketPengujian::STATUS_DALAM_ANTREAN)->count(),
            'sedang_diuji' => TiketPengujian::where('status', TiketPengujian::STATUS_SEDANG_DIUJI)->count(),
            'tugas_saya' => (clone $baseActive)->where('laboran_in_charge', Auth::id())->count(),
        ];

        $query = TiketPengujian::with(['mesinLab', 'laboranInCharge'])
            ->whereIn('status', [
                TiketPengujian::STATUS_MENUNGGU,
                TiketPengujian::STATUS_DALAM_ANTREAN,
            ]);

        if ($statusFilter === 'menunggu') {
            $query->where('status', TiketPengujian::STATUS_MENUNGGU);
        } elseif ($statusFilter === 'antrean') {
            $query->where('status', TiketPengujian::STATUS_DALAM_ANTREAN);
        }

        if ($tugasSaya) {
            $query->where('laboran_in_charge', Auth::id());
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_tiket', 'like', "%{$search}%")
                    ->orWhere('nama_sampel', 'like', "%{$search}%")
                    ->orWhere('nama_pemohon', 'like', "%{$search}%")
                    ->orWhere('instrumen', 'like', "%{$search}%");
            });
        }

        $tiketList = $query
            ->orderByRaw("CASE WHEN status = 'Menunggu Verifikasi' THEN 0 ELSE 1 END")
            ->orderBy('id', 'asc')
            ->get();

        $laboranList = User::where('role', User::ROLE_LABORAN)
            ->orderBy('nama_lengkap')
            ->orderBy('name')
            ->get();

        $scannedTicket = null;
        $scanMatches = collect();

        if ($scan !== '') {
            $scanLower = mb_strtolower($scan);
            $scannedTicket = TiketPengujian::with(['mesinLab', 'laboranInCharge', 'dokumenHasil'])
                ->where(function ($q) use ($scanLower) {
                    $q->whereRaw('LOWER(nomor_tiket) = ?', [$scanLower])
                        ->orWhereRaw('LOWER(barcode_token) = ?', [$scanLower]);
                })
                ->first();

            if ($scannedTicket === null) {
                $like = '%' . $scanLower . '%';
                $scanMatches = TiketPengujian::with(['mesinLab', 'laboranInCharge', 'dokumenHasil'])
                    ->where(function ($q) use ($like) {
                        $q->whereRaw('LOWER(nomor_tiket) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(barcode_token) LIKE ?', [$like]);
                    })
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get();

                if ($scanMatches->count() === 1) {
                    $scannedTicket = $scanMatches->first();
                    $scanMatches = collect();
                }
            }
        }

        return view('laboran.antrean', compact(
            'tiketList',
            'metrics',
            'statusFilter',
            'search',
            'scan',
            'scannedTicket',
            'scanMatches',
            'tugasSaya',
            'laboranList'
        ));
    }

    /**
     * Menugaskan atau memperbarui PIC Laboran pada tiket pengujian (SPK-11).
     */
    public function assignPic(Request $request, string $nomorTiket)
    {
        $validated = $request->validate([
            'laboran_in_charge' => ['nullable', 'integer', 'exists:users,id'],
            'laboran_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $hasExplicitInput = $request->exists('laboran_in_charge') || $request->exists('laboran_id');
        $rawTargetId = $validated['laboran_in_charge'] ?? $validated['laboran_id'] ?? null;

        if (!$hasExplicitInput) {
            $targetPicId = Auth::id();
        } else {
            $targetPicId = $rawTargetId !== null ? (int) $rawTargetId : null;
        }

        $picUser = null;
        if ($targetPicId !== null) {
            $picUser = User::findOrFail($targetPicId);
            if (!$picUser->isLaboran()) {
                throw ValidationException::withMessages([
                    'laboran_in_charge' => 'Pengguna yang ditugaskan sebagai PIC harus memiliki peran Laboran.',
                ]);
            }
        }

        $tiket = DB::transaction(function () use ($request, $nomorTiket, $targetPicId, $picUser) {
            $tiket = TiketPengujian::where('nomor_tiket', $nomorTiket)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($tiket->status, [TiketPengujian::STATUS_SELESAI, TiketPengujian::STATUS_DITOLAK], true)) {
                abort(422, 'Tiket yang sudah selesai atau ditolak tidak dapat diubah penugasan PIC-nya.');
            }

            $tiket->laboran_in_charge = $targetPicId;
            $tiket->save();

            $keterangan = $picUser
                ? "Laboran menugaskan {$picUser->displayName()} sebagai PIC pengujian."
                : 'Laboran mengosongkan penugasan PIC pengujian.';

            $this->catatAudit(
                $tiket,
                $tiket->status,
                $tiket->status,
                'TUGASKAN_PIC',
                $keterangan,
                $request
            );

            return $tiket;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'nomor_tiket' => $tiket->nomor_tiket,
                'laboran_in_charge' => $tiket->laboran_in_charge,
                'pic_name' => $picUser ? $picUser->displayName() : null,
            ]);
        }

        $message = $picUser
            ? "PIC tiket {$nomorTiket} berhasil ditugaskan kepada {$picUser->displayName()}."
            : "Penugasan PIC untuk tiket {$nomorTiket} berhasil dikosongkan.";

        return redirect()
            ->route('laboran.antrean.index', $request->only(['status', 'q', 'tugas_saya']))
            ->with('status', $message);
    }

    /**
     * Menerima sampel fisik di meja laboratorium (Menunggu Verifikasi -> Dalam Antrean).
     */
    public function terimaFisik(Request $request, string $nomorTiket)
    {
        $tiket = DB::transaction(function () use ($request, $nomorTiket) {
            $tiket = TiketPengujian::where('nomor_tiket', $nomorTiket)
                ->lockForUpdate()
                ->firstOrFail();

            if ($tiket->jenis_sampel !== 'fisik') {
                abort(422, 'Tiket ini bukan pengajuan sampel fisik.');
            }

            if ($tiket->status !== TiketPengujian::STATUS_MENUNGGU) {
                abort(422, 'Status tiket bukan Menunggu Verifikasi.');
            }

            $statusLama = $tiket->status;

            $tiket->status = TiketPengujian::STATUS_DALAM_ANTREAN;
            $tiket->received_at = now();
            $tiket->save();

            $this->catatAudit(
                $tiket,
                $statusLama,
                $tiket->status,
                AuditTrail::AKSI_TERIMA_FISIK,
                'Laboran menerima sampel fisik di meja penerimaan laboratorium.',
                $request
            );

            return $tiket;
        });

        app(NotifikasiService::class)->notifySampelDiterima($tiket, 'fisik');

        return redirect()
            ->route('laboran.antrean.index')
            ->with('status', "Sampel berhasil diterima ({$nomorTiket}) dan masuk Dalam Antrean.");
    }

    /**
     * Memverifikasi berkas sampel digital / tautan cloud (Menunggu Verifikasi -> Dalam Antrean).
     */
    public function verifikasiDigital(Request $request, string $nomorTiket)
    {
        $tiket = DB::transaction(function () use ($request, $nomorTiket) {
            $tiket = TiketPengujian::where('nomor_tiket', $nomorTiket)
                ->lockForUpdate()
                ->firstOrFail();

            if ($tiket->jenis_sampel !== 'digital') {
                abort(422, 'Tiket ini bukan pengajuan sampel digital.');
            }

            if ($tiket->status !== TiketPengujian::STATUS_MENUNGGU) {
                abort(422, 'Status tiket bukan Menunggu Verifikasi.');
            }

            $statusLama = $tiket->status;

            $tiket->status = TiketPengujian::STATUS_DALAM_ANTREAN;
            $tiket->received_at = now();
            $tiket->save();

            $this->catatAudit(
                $tiket,
                $statusLama,
                $tiket->status,
                AuditTrail::AKSI_VERIFIKASI_DIGITAL,
                'Laboran memverifikasi tautan berkas sampel digital pemohon.',
                $request
            );

            return $tiket;
        });

        app(NotifikasiService::class)->notifySampelDiterima($tiket, 'digital');

        return redirect()
            ->route('laboran.antrean.index')
            ->with('status', "Berkas digital tiket {$nomorTiket} berhasil diverifikasi dan masuk Dalam Antrean.");
    }

    /**
     * Memulai proses pengujian pada instrumen laboratorium (Dalam Antrean -> Sedang Diuji).
     */
    public function prosesMesin(Request $request, string $nomorTiket)
    {
        $tiket = DB::transaction(function () use ($request, $nomorTiket) {
            $tiket = TiketPengujian::where('nomor_tiket', $nomorTiket)
                ->lockForUpdate()
                ->firstOrFail();

            if ($tiket->status !== TiketPengujian::STATUS_DALAM_ANTREAN) {
                abort(422, 'Tiket harus berstatus Dalam Antrean sebelum diproses.');
            }

            $statusLama = $tiket->status;

            $tiket->status = TiketPengujian::STATUS_SEDANG_DIUJI;
            $tiket->testing_at = now();
            $tiket->save();

            $this->catatAudit(
                $tiket,
                $statusLama,
                $tiket->status,
                AuditTrail::AKSI_PROSES_MESIN,
                'Laboran memulai proses pengujian menggunakan mesin laboratorium.',
                $request
            );

            return $tiket;
        });

        app(NotifikasiService::class)->notifySampelDiproses($tiket);

        return redirect()
            ->route('laboran.antrean.index')
            ->with('status', "Status tiket {$nomorTiket} berhasil diubah menjadi Sedang Diuji. Lanjutkan unggah LHU pada Panel Hasil Uji.");
    }

    /**
     * Menolak pengajuan sampel beserta alasan wajib isi (SPK-12).
     *
     * Catatan: Notifikasi penolakan ke pemohon dipicu otomatis oleh
     * TiketPengujian::booted() saat status berubah menjadi Ditolak.
     */
    public function tolak(Request $request, string $nomorTiket)
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:1000'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'alasan_penolakan.string' => 'Alasan penolakan harus berupa teks.',
            'alasan_penolakan.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ]);

        $alasan = trim($validated['alasan_penolakan']);
        if ($alasan === '') {
            throw ValidationException::withMessages([
                'alasan_penolakan' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        $tiket = DB::transaction(function () use ($request, $nomorTiket, $alasan) {
            $tiket = TiketPengujian::where('nomor_tiket', $nomorTiket)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($tiket->status, [
                TiketPengujian::STATUS_MENUNGGU,
                TiketPengujian::STATUS_DALAM_ANTREAN,
            ], true)) {
                abort(422, 'Hanya tiket berstatus Menunggu Verifikasi atau Dalam Antrean yang dapat ditolak.');
            }

            $statusLama = $tiket->status;

            $tiket->status = TiketPengujian::STATUS_DITOLAK;
            $tiket->alasan_penolakan = $alasan;
            $tiket->rejected_at = now();
            $tiket->save();

            $this->catatAudit(
                $tiket,
                $statusLama,
                $tiket->status,
                AuditTrail::AKSI_TOLAK_SAMPEL,
                "Laboran menolak pengajuan sampel. Alasan: {$alasan}",
                $request
            );

            return $tiket;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'nomor_tiket' => $tiket->nomor_tiket,
                'ticket_status' => $tiket->status,
                'alasan_penolakan' => $tiket->alasan_penolakan,
                'rejected_at' => optional($tiket->rejected_at)->toIso8601String(),
            ]);
        }

        return redirect()
            ->route('laboran.antrean.index', $request->only(['status', 'q', 'tugas_saya']))
            ->with('status', "Pengajuan tiket {$nomorTiket} berhasil ditolak.");
    }

    /**
     * Mengonfirmasi pengambilan sisa spesimen fisik untuk tiket berstatus Selesai (SPK-28).
     */
    public function konfirmasiPengambilan(Request $request, string $nomorTiket)
    {
        $tiket = DB::transaction(function () use ($request, $nomorTiket) {
            $tiket = TiketPengujian::where('nomor_tiket', $nomorTiket)
                ->lockForUpdate()
                ->firstOrFail();

            if ($tiket->jenis_sampel !== 'fisik') {
                abort(422, 'Konfirmasi pengambilan sisa spesimen hanya berlaku untuk sampel fisik.');
            }

            if ($tiket->status !== TiketPengujian::STATUS_SELESAI) {
                abort(422, 'Konfirmasi pengambilan sisa spesimen hanya dapat dilakukan pada tiket berstatus Selesai.');
            }

            if ($tiket->specimen_returned_at !== null) {
                abort(422, 'Pengambilan sisa spesimen untuk tiket ini sudah pernah dikonfirmasi.');
            }

            $tiket->specimen_returned_at = now();
            $tiket->save();

            $this->catatAudit(
                $tiket,
                $tiket->status,
                $tiket->status,
                AuditTrail::AKSI_PENGAMBILAN_SPESIMEN,
                'Laboran mengonfirmasi pengambilan sisa spesimen fisik oleh pemohon.',
                $request
            );

            return $tiket;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'nomor_tiket' => $tiket->nomor_tiket,
                'specimen_returned_at' => optional($tiket->specimen_returned_at)->toIso8601String(),
                'message' => "Pengambilan sisa spesimen untuk tiket {$nomorTiket} berhasil dikonfirmasi.",
            ]);
        }

        return redirect()
            ->route('pengajuan.show', $tiket->nomor_tiket)
            ->with('status', "Pengambilan sisa spesimen untuk tiket {$nomorTiket} berhasil dikonfirmasi.");
    }

    /**
     * Mencatat perubahan status antrean ke audit_trails.
     */
    private function catatAudit(
        TiketPengujian $tiket,
        string $statusLama,
        string $statusBaru,
        string $aksi,
        string $keterangan,
        Request $request
    ): void {
        AuditTrail::create([
            'tiket_pengujian_id' => $tiket->id,
            'user_id' => Auth::id(),
            'nama_aktor' => Auth::user()->displayName(),
            'aksi' => $aksi,
            'status_lama' => $statusLama,
            'status_baru' => $statusBaru,
            'berkas_lama' => $statusLama,
            'berkas_baru' => $statusBaru,
            'ukuran_bytes' => 0,
            'versi' => 1,
            'keterangan' => $keterangan,
            'ip_address' => $request->ip(),
        ]);
    }
}
