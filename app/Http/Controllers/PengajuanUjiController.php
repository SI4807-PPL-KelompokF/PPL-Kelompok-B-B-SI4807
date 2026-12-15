<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengajuanUjiRequest;
use App\Http\Requests\UpdatePengajuanUjiRequest;
use App\Models\AuditTrail;
use App\Models\Fakultas;
use App\Models\MesinLab;
use App\Models\TiketPengujian;
use App\Services\BarcodeGeneratorService;
use App\Services\NotifikasiService;
use App\Services\ResiPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PengajuanUjiController extends Controller
{
    /** @var ResiPdfService */
    private $resiPdfService;

    /** @var BarcodeGeneratorService */
    private $barcodeService;

    public function __construct(ResiPdfService $resiPdfService, BarcodeGeneratorService $barcodeService)
    {
        $this->middleware('auth');
        $this->resiPdfService = $resiPdfService;
        $this->barcodeService = $barcodeService;
    }

    /**
     * Tampilkan formulir dinamis pengajuan uji lab (PBI-07 / UC-07).
     */
    public function create()
    {
        $user = Auth::user();

        // Pemeriksaan sanksi akun suspended (UC-03 / UC-07 Alur Alternatif)
        if (isset($user->is_suspended) && $user->is_suspended) {
            return redirect()->route('home')->withErrors([
                'suspended' => 'Akun Anda saat ini ditangguhkan (suspended) oleh Laboran: ' . ($user->alasan_suspend ?: 'Pelanggaran SOP Laboratorium.') . ' Silakan hubungi koordinator laboratorium kampus.',
            ]);
        }

        MesinLab::seedDefaultData();

        $mesinList = MesinLab::orderBy('laboratorium')->orderBy('nama_mesin')->get();
        $fakultasProdiMap = Fakultas::getFakultasProdiMap();

        return view('pengajuan.create', [
            'mesinList' => $mesinList,
            'fakultasProdiMap' => $fakultasProdiMap,
            'user' => $user,
        ]);
    }

    /**
     * Simpan pengajuan uji baru, buat Resi PDF ber-barcode otomatis, dan catat ke antrean (PBI-07 & PBI-08).
     */
    public function store(PengajuanUjiRequest $request)
    {
        $user = Auth::user();
        $mesin = MesinLab::findOrFail($request->input('mesin_lab_id'));

        $nomorTiket = TiketPengujian::generateNomorTiket();
        $barcodeToken = TiketPengujian::generateBarcodeToken();

        $suratPath = null;
        $suratNama = null;

        if ($request->hasFile('surat_pengantar')) {
            $suratFile = $request->file('surat_pengantar');
            $suratNama = $this->sanitizeSuratPengantarName((string) $suratFile->getClientOriginalName(), $nomorTiket);
            $storedFileName = Str::uuid() . '.pdf';
            $targetDir = "surat_pengantar/{$nomorTiket}";

            try {
                $storedPath = Storage::disk('local')->putFileAs($targetDir, $suratFile, $storedFileName);
                if (!$storedPath) {
                    throw new \RuntimeException('Penyimpanan berkas surat pengantar gagal.');
                }
                $suratPath = $storedPath;
            } catch (\Throwable $e) {
                if ($suratPath) {
                    Storage::disk('local')->delete($suratPath);
                }

                throw ValidationException::withMessages([
                    'surat_pengantar' => 'Berkas surat pengantar riset gagal disimpan. Silakan coba unggah ulang.',
                ]);
            }
        }

        try {
            $tiket = DB::transaction(function () use ($request, $user, $mesin, $nomorTiket, $barcodeToken, $suratPath, $suratNama) {
                $t = TiketPengujian::create([
                    'nomor_tiket' => $nomorTiket,
                    'user_id' => $user->id,
                    'nama_pemohon' => $request->input('nama_pemohon'),
                    'nim_nip' => $request->input('nim_nip'),
                    'fakultas' => $request->input('fakultas'),
                    'prodi' => $request->input('prodi'),
                    'mesin_lab_id' => $mesin->id,
                    'nama_sampel' => $request->input('nama_sampel'),
                    'deskripsi_sampel' => $request->input('deskripsi_sampel'),
                    'tujuan_pengujian' => $request->input('tujuan_pengujian'),
                    'jenis_sampel' => $request->input('jenis_sampel'),
                    'tautan_file_cloud' => $request->input('tautan_file_cloud'),
                    'surat_pengantar_path' => $suratPath,
                    'surat_pengantar_nama' => $suratNama,
                    'instrumen' => $mesin->nama_mesin,
                    'laboratorium' => $mesin->laboratorium,
                    'status' => TiketPengujian::STATUS_MENUNGGU,
                    'tanggal_uji' => $request->input('tanggal_uji'),
                    'barcode_token' => $barcodeToken,
                    'submitted_at' => now(),
                ]);

                $lampiranInfo = $suratNama ? " Lampiran surat pengantar: {$suratNama}." : '';

                // Catat log Audit Trail awal
                AuditTrail::create([
                    'tiket_pengujian_id' => $t->id,
                    'user_id' => $user->id,
                    'nama_aktor' => $user->displayName(),
                    'aksi' => AuditTrail::AKSI_PENGAJUAN,
                    'status_lama' => null,
                    'status_baru' => TiketPengujian::STATUS_MENUNGGU,
                    'berkas_lama' => null,
                    'berkas_baru' => "Resi-{$nomorTiket}.pdf",
                    'ukuran_bytes' => 1024,
                    'versi' => 1,
                    'keterangan' => "Pengajuan sampel '{$t->nama_sampel}' terdaftar pada instrumen {$mesin->nama_mesin}. Resi E-Ticket diterbitkan.{$lampiranInfo}",
                    'ip_address' => $request->ip(),
                ]);

                return $t;
            });
        } catch (\Throwable $e) {
            if ($suratPath) {
                Storage::disk('local')->delete($suratPath);
            }

            throw $e;
        }

        // Simpan file fisik Resi PDF ke private storage
        try {
            $pdfContent = $this->resiPdfService->generate($tiket);
            $fileName = "resi_{$tiket->nomor_tiket}.pdf";
            $storagePath = "pengajuan_resi/{$fileName}";
            Storage::disk('local')->put($storagePath, $pdfContent);
            $tiket->update(['barcode_path' => $storagePath]);
        } catch (\Throwable $e) {
            // PDF dapat di-generate ulang on the fly bila ada kendala disk
        }

        app(NotifikasiService::class)->notifyLaboranPengajuanBaru($tiket);

        $flashMsg = $tiket->jenis_sampel === 'digital'
            ? "Pengajuan sampel digital berhasil disimpan dengan tiket {$tiket->nomor_tiket}. Resi E-Ticket telah terbit."
            : "Pengajuan pengujian sampel berhasil disimpan dengan nomor tiket {$tiket->nomor_tiket}. Silakan unduh dan cetak Resi Barcode berikut untuk ditempelkan pada sampel fisik Anda.";

        return redirect()
            ->route('pengajuan.show', $tiket->nomor_tiket)
            ->with('status', $flashMsg)
            ->with('baru_dibuat', true);
    }

    /**
     * Tampilkan detail pelacakan Visual Timeline Tracking (PBI-09 / UC-09).
     */
    public function show(string $nomorTiket)
    {
        $tiket = TiketPengujian::with(['mesinLab', 'dokumenHasil', 'auditTrails', 'diskusiTiket.user'])
            ->where('nomor_tiket', $nomorTiket)
            ->firstOrFail();

        $user = Auth::user();

        if (!$user->isLaboran() && !$user->isAdmin() && (int) $tiket->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat pengajuan ini.');
        }

        $timeline = $tiket->getTimelineData();
        $barcodeSvg = $this->barcodeService->getSvg($tiket->nomor_tiket, 280, 56, true);

        // PBI-17: Muat pesan diskusi berdasarkan tiket, urut kronologis
        $diskusi = $tiket->diskusiTiket;

        return view('pengajuan.show', [
            'tiket' => $tiket,
            'timeline' => $timeline,
            'barcodeSvg' => $barcodeSvg,
            'diskusi' => $diskusi,
        ]);
    }

    /**
     * Unduh berkas Resi PDF resmi ber-barcode (PBI-08 / UC-08).
     */
    public function downloadResi(string $nomorTiket)
    {
        $tiket = TiketPengujian::where('nomor_tiket', $nomorTiket)->firstOrFail();
        $user = Auth::user();

        if (!$user->isLaboran() && !$user->isAdmin() && (int) $tiket->user_id !== (int) $user->id) {
            abort(403, 'Akses ditolak.');
        }

        $pdfBinary = $this->resiPdfService->generate($tiket);
        $fileName = "Resi-Telyuji-{$tiket->nomor_tiket}.pdf";

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Pratinjau langsung Resi PDF di peramban (inline view).
     */
    public function previewResi(string $nomorTiket)
    {
        $tiket = TiketPengujian::where('nomor_tiket', $nomorTiket)->firstOrFail();
        $user = Auth::user();

        if (!$user->isLaboran() && !$user->isAdmin() && (int) $tiket->user_id !== (int) $user->id) {
            abort(403, 'Akses ditolak.');
        }

        $pdfBinary = $this->resiPdfService->generate($tiket);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Resi-Telyuji-' . $tiket->nomor_tiket . '.pdf"',
        ]);
    }

    /**
     * Cetak Resi via halaman ramah printer (window.print).
     */
    public function printResi(string $nomorTiket)
    {
        $tiket = TiketPengujian::where('nomor_tiket', $nomorTiket)->firstOrFail();
        $user = Auth::user();

        if (!$user->isLaboran() && !$user->isAdmin() && (int) $tiket->user_id !== (int) $user->id) {
            abort(403, 'Akses ditolak.');
        }

        $barcodeSvg = $this->barcodeService->getSvg($tiket->nomor_tiket, 320, 68, true);

        return view('pengajuan.print-resi', [
            'tiket' => $tiket,
            'barcodeSvg' => $barcodeSvg,
        ]);
    }

    /**
     * SPK-29: Unduh lampiran surat pengantar riset PDF secara privat & terotorisasi.
     */
    public function downloadSuratPengantar(string $nomorTiket)
    {
        return $this->serveSuratPengantar($nomorTiket, false);
    }

    /**
     * SPK-29: Pratinjau inline lampiran surat pengantar riset PDF secara privat & terotorisasi.
     */
    public function previewSuratPengantar(string $nomorTiket)
    {
        return $this->serveSuratPengantar($nomorTiket, true);
    }

    /**
     * SPK-25: Tampilkan formulir edit pengajuan (khusus pemilik & status Menunggu Verifikasi).
     */
    public function edit(string $nomorTiket)
    {
        $tiket = TiketPengujian::with('mesinLab')
            ->where('nomor_tiket', $nomorTiket)
            ->firstOrFail();

        $user = Auth::user();
        abort_unless(
            $tiket->canBeEditedOrCancelledBy($user),
            403,
            'Pengajuan hanya dapat diubah oleh pemilik tiket saat berstatus Menunggu Verifikasi.'
        );

        MesinLab::seedDefaultData();

        $mesinList = MesinLab::orderBy('laboratorium')->orderBy('nama_mesin')->get();
        $fakultasProdiMap = Fakultas::getFakultasProdiMap();

        $existingDate = $tiket->tanggal_uji ? $tiket->tanggal_uji->toDateString() : now()->toDateString();
        $windowStart = min($existingDate, now()->toDateString());
        $windowEnd = max($existingDate, now()->addDays(30)->toDateString());

        $activeBookings = TiketPengujian::select(['id', 'mesin_lab_id', 'instrumen', 'tanggal_uji'])
            ->whereBetween('tanggal_uji', [$windowStart, $windowEnd])
            ->whereNotIn('status', [
                TiketPengujian::STATUS_DITOLAK,
                TiketPengujian::STATUS_DIBATALKAN,
            ])
            ->get();

        $terpakaiPerMesinTanggal = [];
        foreach ($mesinList as $m) {
            $byDate = [];
            foreach ($activeBookings as $b) {
                $matchesMachine = ((int) $b->mesin_lab_id === (int) $m->id) || ($b->instrumen === $m->nama_mesin);
                if (!$matchesMachine || !$b->tanggal_uji) {
                    continue;
                }
                $dKey = $b->tanggal_uji->toDateString();
                $byDate[$dKey] = ($byDate[$dKey] ?? 0) + 1;
            }
            $terpakaiPerMesinTanggal[$m->id] = $byDate;
        }

        $originalSlot = [
            'mesin_id' => $tiket->mesin_lab_id ? (int) $tiket->mesin_lab_id : null,
            'instrumen' => (string) $tiket->instrumen,
            'tanggal' => $tiket->tanggal_uji ? $tiket->tanggal_uji->toDateString() : null,
        ];

        return view('pengajuan.edit', [
            'tiket' => $tiket,
            'mesinList' => $mesinList,
            'fakultasProdiMap' => $fakultasProdiMap,
            'terpakaiPerMesinTanggal' => $terpakaiPerMesinTanggal,
            'originalSlot' => $originalSlot,
            'user' => $user,
        ]);
    }

    /**
     * SPK-25: Simpan perubahan pengajuan saat status masih Menunggu Verifikasi.
     */
    public function update(UpdatePengajuanUjiRequest $request, string $nomorTiket)
    {
        $user = Auth::user();
        $mesin = MesinLab::findOrFail($request->input('mesin_lab_id'));

        $tiket = DB::transaction(function () use ($request, $user, $nomorTiket, $mesin) {
            $lockedTiket = TiketPengujian::where('nomor_tiket', $nomorTiket)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedTiket->canBeEditedOrCancelledBy($user),
                403,
                'Pengajuan hanya dapat diubah oleh pemilik tiket saat berstatus Menunggu Verifikasi.'
            );

            $tanggalBaru = (string) $request->input('tanggal_uji');
            $tanggalLamaIso = $lockedTiket->tanggal_uji ? $lockedTiket->tanggal_uji->toDateString() : null;
            $sameSlot = (((int) $lockedTiket->mesin_lab_id === (int) $mesin->id) || ($lockedTiket->instrumen === $mesin->nama_mesin))
                && $tanggalLamaIso === $tanggalBaru;

            if (!$sameSlot && $mesin->sisaKuotaHarian($tanggalBaru) <= 0) {
                throw ValidationException::withMessages([
                    'tanggal_uji' => "Kuota pengujian harian untuk {$mesin->nama_mesin} pada tanggal tersebut telah penuh (0/{$mesin->kuota_harian} slot tersisa). Silakan pilih tanggal lain.",
                ]);
            }

            $jenisSampel = (string) $request->input('jenis_sampel');
            $tautanBaru = $jenisSampel === 'digital' ? $request->input('tautan_file_cloud') : null;
            $prevDate = $lockedTiket->tanggal_uji ? $lockedTiket->tanggal_uji->format('d/m/Y') : '-';
            $prevSummary = Str::limit("{$lockedTiket->nama_sampel} ({$lockedTiket->instrumen}, {$prevDate})", 240);

            $perubahan = [];
            if ((string) $lockedTiket->instrumen !== (string) $mesin->nama_mesin) {
                $perubahan[] = "Instrumen ({$lockedTiket->instrumen} -> {$mesin->nama_mesin})";
            }
            if ($tanggalLamaIso !== $tanggalBaru) {
                $newDatePreview = \Carbon\Carbon::parse($tanggalBaru)->format('d/m/Y');
                $perubahan[] = "Tanggal Uji ({$prevDate} -> {$newDatePreview})";
            }
            if ((string) $lockedTiket->nama_sampel !== (string) $request->input('nama_sampel')) {
                $perubahan[] = 'Nama Sampel';
            }
            if ((string) $lockedTiket->jenis_sampel !== $jenisSampel) {
                $perubahan[] = "Bentuk Sampel ({$lockedTiket->jenis_sampel} -> {$jenisSampel})";
            }
            if ((string) ($lockedTiket->tautan_file_cloud ?? '') !== (string) ($tautanBaru ?? '')) {
                $perubahan[] = 'Tautan Cloud';
            }
            if ((string) $lockedTiket->deskripsi_sampel !== (string) $request->input('deskripsi_sampel')) {
                $perubahan[] = 'Deskripsi Sampel';
            }
            if ((string) $lockedTiket->tujuan_pengujian !== (string) $request->input('tujuan_pengujian')) {
                $perubahan[] = 'Tujuan Pengujian';
            }
            if (
                (string) $lockedTiket->nama_pemohon !== (string) $request->input('nama_pemohon')
                || (string) $lockedTiket->nim_nip !== (string) $request->input('nim_nip')
                || (string) $lockedTiket->fakultas !== (string) $request->input('fakultas')
                || (string) $lockedTiket->prodi !== (string) $request->input('prodi')
            ) {
                $perubahan[] = 'Identitas Akademik';
            }

            $lockedTiket->update([
                'nama_pemohon' => $request->input('nama_pemohon'),
                'nim_nip' => $request->input('nim_nip'),
                'fakultas' => $request->input('fakultas'),
                'prodi' => $request->input('prodi'),
                'mesin_lab_id' => $mesin->id,
                'nama_sampel' => $request->input('nama_sampel'),
                'deskripsi_sampel' => $request->input('deskripsi_sampel'),
                'tujuan_pengujian' => $request->input('tujuan_pengujian'),
                'jenis_sampel' => $jenisSampel,
                'tautan_file_cloud' => $tautanBaru,
                'instrumen' => $mesin->nama_mesin,
                'laboratorium' => $mesin->laboratorium,
                'tanggal_uji' => $tanggalBaru,
            ]);

            $editVersi = AuditTrail::where('tiket_pengujian_id', $lockedTiket->id)
                ->where('aksi', AuditTrail::AKSI_EDIT_PENGAJUAN)
                ->count() + 1;

            $newDate = $lockedTiket->tanggal_uji ? $lockedTiket->tanggal_uji->format('d/m/Y') : '-';
            $rincianDiff = !empty($perubahan)
                ? ' Perubahan: ' . implode(', ', $perubahan) . '.'
                : '';

            AuditTrail::create([
                'tiket_pengujian_id' => $lockedTiket->id,
                'user_id' => $user->id,
                'nama_aktor' => $user->displayName(),
                'aksi' => AuditTrail::AKSI_EDIT_PENGAJUAN,
                'status_lama' => TiketPengujian::STATUS_MENUNGGU,
                'status_baru' => TiketPengujian::STATUS_MENUNGGU,
                'berkas_lama' => $prevSummary,
                'berkas_baru' => "Resi-{$lockedTiket->nomor_tiket}.pdf",
                'ukuran_bytes' => 1024,
                'versi' => $editVersi,
                'keterangan' => Str::limit(
                    "Pemohon memperbarui data pengajuan '{$lockedTiket->nama_sampel}' pada instrumen {$mesin->nama_mesin} (tanggal uji {$newDate}).{$rincianDiff}",
                    480
                ),
                'ip_address' => $request->ip(),
            ]);

            return $lockedTiket;
        });

        try {
            $pdfContent = $this->resiPdfService->generate($tiket->fresh());
            $fileName = "resi_{$tiket->nomor_tiket}.pdf";
            $storagePath = "pengajuan_resi/{$fileName}";
            Storage::disk('local')->put($storagePath, $pdfContent);
            $tiket->update(['barcode_path' => $storagePath]);
        } catch (\Throwable $e) {
            // PDF dapat di-generate ulang on the fly bila ada kendala disk
        }

        return redirect()
            ->route('pengajuan.show', $tiket->nomor_tiket)
            ->with('status', "Perubahan pada pengajuan {$tiket->nomor_tiket} berhasil disimpan.");
    }

    /**
     * SPK-25: Batalkan pengajuan uji saat status masih Menunggu Verifikasi.
     */
    public function cancel(Request $request, string $nomorTiket)
    {
        $user = Auth::user();

        $tiketAwal = TiketPengujian::where('nomor_tiket', $nomorTiket)->firstOrFail();
        abort_unless(
            $tiketAwal->canBeEditedOrCancelledBy($user),
            403,
            'Pengajuan hanya dapat dibatalkan oleh pemilik tiket saat berstatus Menunggu Verifikasi.'
        );

        $validated = $request->validate([
            'alasan_pembatalan' => ['nullable', 'string', 'max:500'],
        ]);

        $tiket = DB::transaction(function () use ($request, $user, $nomorTiket, $validated) {
            $lockedTiket = TiketPengujian::where('nomor_tiket', $nomorTiket)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedTiket->canBeEditedOrCancelledBy($user),
                403,
                'Pengajuan hanya dapat dibatalkan oleh pemilik tiket saat berstatus Menunggu Verifikasi.'
            );

            $lockedTiket->update([
                'status' => TiketPengujian::STATUS_DIBATALKAN,
            ]);

            $alasan = trim((string) ($validated['alasan_pembatalan'] ?? ''));
            $tglSlot = $lockedTiket->tanggal_uji ? $lockedTiket->tanggal_uji->format('d/m/Y') : '-';
            $keterangan = $alasan !== ''
                ? "Pemohon membatalkan pengajuan '{$lockedTiket->nama_sampel}' ({$lockedTiket->instrumen}, jadwal {$tglSlot}) sebelum verifikasi laboran. Alasan: {$alasan}"
                : "Pemohon membatalkan pengajuan '{$lockedTiket->nama_sampel}' ({$lockedTiket->instrumen}, jadwal {$tglSlot}) sebelum verifikasi laboran. Kuota harian instrumen dibebaskan.";

            AuditTrail::create([
                'tiket_pengujian_id' => $lockedTiket->id,
                'user_id' => $user->id,
                'nama_aktor' => $user->displayName(),
                'aksi' => AuditTrail::AKSI_BATAL_PENGAJUAN,
                'status_lama' => TiketPengujian::STATUS_MENUNGGU,
                'status_baru' => TiketPengujian::STATUS_DIBATALKAN,
                'berkas_lama' => "Resi-{$lockedTiket->nomor_tiket}.pdf",
                'berkas_baru' => '-',
                'ukuran_bytes' => 0,
                'versi' => 1,
                'keterangan' => Str::limit($keterangan, 480),
                'ip_address' => $request->ip(),
            ]);

            return $lockedTiket;
        });

        try {
            $pdfContent = $this->resiPdfService->generate($tiket->fresh());
            $fileName = "resi_{$tiket->nomor_tiket}.pdf";
            $storagePath = "pengajuan_resi/{$fileName}";
            Storage::disk('local')->put($storagePath, $pdfContent);
            $tiket->update(['barcode_path' => $storagePath]);
        } catch (\Throwable $e) {
            // PDF dapat di-generate ulang on the fly bila ada kendala disk
        }

        return redirect()
            ->route('pengajuan.show', $tiket->nomor_tiket)
            ->with('status', "Pengajuan {$tiket->nomor_tiket} berhasil dibatalkan dan kuota instrumen telah dibebaskan.");
    }

    /**
     * SPK-29: Sajikan surat pengantar riset PDF dari disk privat hanya untuk pemilik tiket atau Laboran.
     */
    private function serveSuratPengantar(string $nomorTiket, bool $inline)
    {
        $user = Auth::user();
        $tiket = TiketPengujian::where('nomor_tiket', $nomorTiket)->firstOrFail();

        abort_unless(
            $user && ($user->isLaboran() || $tiket->isOwnedBy($user)),
            403,
            'Anda tidak memiliki izin mengakses surat pengantar riset pada tiket ini.'
        );

        $storedPath = str_replace('\\', '/', trim((string) $tiket->surat_pengantar_path));
        if (
            $storedPath === '' ||
            str_contains($storedPath, '..') ||
            !str_starts_with($storedPath, 'surat_pengantar/') ||
            !Storage::disk('local')->exists($storedPath)
        ) {
            abort(404, 'Surat pengantar riset tidak ditemukan.');
        }

        $content = Storage::disk('local')->get($storedPath);
        $downloadName = $this->sanitizeSuratPengantarName(
            (string) ($tiket->surat_pengantar_nama ?? ''),
            $tiket->nomor_tiket
        );
        $disposition = ($inline ? 'inline' : 'attachment') . '; filename="' . $downloadName . '"';

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * SPK-29: Sanitasi nama file surat pengantar riset agar aman dari path traversal & header injection.
     */
    private function sanitizeSuratPengantarName(string $originalName, string $nomorTiket): string
    {
        $base = basename(str_replace('\\', '/', trim($originalName)));
        $clean = preg_replace('/[\x00-\x1F\x7F"\\\\\/;<>|:*?]+/', '_', $base) ?: '';
        $clean = trim($clean, '. ');

        $stem = preg_replace('/\.pdf$/i', '', $clean) ?: '';
        $stem = trim($stem, '. ');

        if ($stem === '') {
            $stem = "Surat-Pengantar-{$nomorTiket}";
        }

        if (strlen($stem) > 160) {
            $stem = substr($stem, 0, 160);
        }

        return $stem . '.pdf';
    }
}
