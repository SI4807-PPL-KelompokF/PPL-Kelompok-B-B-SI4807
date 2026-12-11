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

        $tiket = DB::transaction(function () use ($request, $user, $mesin, $nomorTiket, $barcodeToken) {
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
                'instrumen' => $mesin->nama_mesin,
                'laboratorium' => $mesin->laboratorium,
                'status' => TiketPengujian::STATUS_MENUNGGU,
                'tanggal_uji' => $request->input('tanggal_uji'),
                'barcode_token' => $barcodeToken,
                'submitted_at' => now(),
            ]);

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
                'keterangan' => "Pengajuan sampel '{$t->nama_sampel}' terdaftar pada instrumen {$mesin->nama_mesin}. Resi E-Ticket diterbitkan.",
                'ip_address' => $request->ip(),
            ]);

            return $t;
        });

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

        return view('pengajuan.edit', [
            'tiket' => $tiket,
            'mesinList' => $mesinList,
            'fakultasProdiMap' => $fakultasProdiMap,
            'user' => $user,
        ]);
    }

    /**
     * SPK-25: Simpan perubahan pengajuan saat status masih Menunggu Verifikasi.
     */
    public function update(UpdatePengajuanUjiRequest $request, string $nomorTiket)
    {
        $tiket = TiketPengujian::where('nomor_tiket', $nomorTiket)->firstOrFail();
        $user = Auth::user();

        abort_unless(
            $tiket->canBeEditedOrCancelledBy($user),
            403,
            'Pengajuan hanya dapat diubah oleh pemilik tiket saat berstatus Menunggu Verifikasi.'
        );

        $mesin = MesinLab::findOrFail($request->input('mesin_lab_id'));

        DB::transaction(function () use ($request, $user, $tiket, $mesin) {
            $jenisSampel = $request->input('jenis_sampel');
            $prevDate = $tiket->tanggal_uji ? $tiket->tanggal_uji->format('d/m/Y') : '-';
            $prevSummary = Str::limit("{$tiket->nama_sampel} ({$tiket->instrumen}, {$prevDate})", 240);

            $tiket->update([
                'nama_pemohon' => $request->input('nama_pemohon'),
                'nim_nip' => $request->input('nim_nip'),
                'fakultas' => $request->input('fakultas'),
                'prodi' => $request->input('prodi'),
                'mesin_lab_id' => $mesin->id,
                'nama_sampel' => $request->input('nama_sampel'),
                'deskripsi_sampel' => $request->input('deskripsi_sampel'),
                'tujuan_pengujian' => $request->input('tujuan_pengujian'),
                'jenis_sampel' => $jenisSampel,
                'tautan_file_cloud' => $jenisSampel === 'digital' ? $request->input('tautan_file_cloud') : null,
                'instrumen' => $mesin->nama_mesin,
                'laboratorium' => $mesin->laboratorium,
                'tanggal_uji' => $request->input('tanggal_uji'),
            ]);

            $editVersi = AuditTrail::where('tiket_pengujian_id', $tiket->id)
                ->where('aksi', AuditTrail::AKSI_EDIT_PENGAJUAN)
                ->count() + 1;

            $newDate = $tiket->tanggal_uji ? $tiket->tanggal_uji->format('d/m/Y') : '-';

            AuditTrail::create([
                'tiket_pengujian_id' => $tiket->id,
                'user_id' => $user->id,
                'nama_aktor' => $user->displayName(),
                'aksi' => AuditTrail::AKSI_EDIT_PENGAJUAN,
                'status_lama' => TiketPengujian::STATUS_MENUNGGU,
                'status_baru' => TiketPengujian::STATUS_MENUNGGU,
                'berkas_lama' => $prevSummary,
                'berkas_baru' => "Resi-{$tiket->nomor_tiket}.pdf",
                'ukuran_bytes' => 1024,
                'versi' => $editVersi,
                'keterangan' => "Pemohon memperbarui data pengajuan '{$tiket->nama_sampel}' pada instrumen {$mesin->nama_mesin} (tanggal uji {$newDate}).",
                'ip_address' => $request->ip(),
            ]);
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
        $tiket = TiketPengujian::where('nomor_tiket', $nomorTiket)->firstOrFail();
        $user = Auth::user();

        abort_unless(
            $tiket->canBeEditedOrCancelledBy($user),
            403,
            'Pengajuan hanya dapat dibatalkan oleh pemilik tiket saat berstatus Menunggu Verifikasi.'
        );

        $validated = $request->validate([
            'alasan_pembatalan' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $user, $tiket, $validated) {
            $tiket->update([
                'status' => TiketPengujian::STATUS_DIBATALKAN,
            ]);

            $alasan = trim((string) ($validated['alasan_pembatalan'] ?? ''));
            $keterangan = $alasan !== ''
                ? "Pemohon membatalkan pengajuan '{$tiket->nama_sampel}' sebelum verifikasi laboran. Alasan: {$alasan}"
                : "Pemohon membatalkan pengajuan '{$tiket->nama_sampel}' sebelum verifikasi laboran. Kuota harian instrumen dibebaskan.";

            AuditTrail::create([
                'tiket_pengujian_id' => $tiket->id,
                'user_id' => $user->id,
                'nama_aktor' => $user->displayName(),
                'aksi' => AuditTrail::AKSI_BATAL_PENGAJUAN,
                'status_lama' => TiketPengujian::STATUS_MENUNGGU,
                'status_baru' => TiketPengujian::STATUS_DIBATALKAN,
                'berkas_lama' => "Resi-{$tiket->nomor_tiket}.pdf",
                'berkas_baru' => '-',
                'ukuran_bytes' => 0,
                'versi' => 1,
                'keterangan' => $keterangan,
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('pengajuan.show', $tiket->nomor_tiket)
            ->with('status', "Pengajuan {$tiket->nomor_tiket} berhasil dibatalkan.");
    }
}
