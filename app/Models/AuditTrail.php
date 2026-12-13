<?php

namespace App\Models;

use App\Models\Concerns\FormatsByteSize;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditTrail extends Model
{
    use FormatsByteSize, HasFactory;

    public const AKSI_PENGAJUAN = 'PENGAJUAN_SAMPEL_BARU';
    public const AKSI_EDIT_PENGAJUAN = 'EDIT_PENGAJUAN';
    public const AKSI_BATAL_PENGAJUAN = 'BATAL_PENGAJUAN';
    public const AKSI_TERIMA_FISIK = 'TERIMA_FISIK';
    public const AKSI_VERIFIKASI_DIGITAL = 'VERIFIKASI_DIGITAL';
    public const AKSI_PROSES_MESIN = 'PROSES_MESIN';
    public const AKSI_UNGGAH = 'UNGGAH_HASIL_UJI';
    public const AKSI_REVISI = 'REVISI_HASIL_UJI';
    public const AKSI_TOLAK_SAMPEL = 'TOLAK_SAMPEL';
    public const AKSI_PENGAMBILAN_SPESIMEN = 'PENGAMBILAN_SPESIMEN';

    public const LHU_ACTIONS = [
        self::AKSI_UNGGAH,
        self::AKSI_REVISI,
    ];

    protected $table = 'audit_trails';

    protected $fillable = [
        'tiket_pengujian_id',
        'user_id',
        'nama_aktor',
        'aksi',
        'status_lama',
        'status_baru',
        'berkas_lama',
        'berkas_baru',
        'ukuran_bytes',
        'versi',
        'keterangan',
        'ip_address',
    ];

    protected $casts = [
        'ukuran_bytes' => 'integer',
        'versi' => 'integer',
    ];

    public function tiketPengujian()
    {
        return $this->belongsTo(TiketPengujian::class, 'tiket_pengujian_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isRevision(): bool
    {
        return $this->aksi === self::AKSI_REVISI;
    }

    public function actionLabel(): string
    {
        $labels = [
            self::AKSI_PENGAJUAN => 'Pengajuan Sampel Baru',
            self::AKSI_EDIT_PENGAJUAN => 'Perubahan Pengajuan Sampel',
            self::AKSI_BATAL_PENGAJUAN => 'Pembatalan Pengajuan Sampel',
            self::AKSI_TERIMA_FISIK => 'Penerimaan Sampel Fisik',
            self::AKSI_VERIFIKASI_DIGITAL => 'Verifikasi Berkas Digital',
            self::AKSI_PROSES_MESIN => 'Proses Pengujian Mesin',
            self::AKSI_UNGGAH => 'Unggah Hasil Uji (LHU)',
            self::AKSI_REVISI => 'Revisi Hasil Uji (LHU)',
            self::AKSI_TOLAK_SAMPEL => 'Penolakan Pengajuan Sampel',
            self::AKSI_PENGAMBILAN_SPESIMEN => 'Konfirmasi Pengambilan Sisa Spesimen',
        ];

        return $labels[$this->aksi] ?? ucwords(strtolower(str_replace('_', ' ', (string) $this->aksi)));
    }

    public function getKodeAuditAttribute(): string
    {
        return 'AUD-2026-' . str_pad((string) (400 + (int) $this->id), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Kembalikan status sebelum transisi (mendukung fallback log lama).
     */
    public function resolvedStatusLama(): ?string
    {
        if (!empty($this->status_lama)) {
            return $this->status_lama;
        }

        if ($this->aksi === self::AKSI_PENGAJUAN) {
            return null;
        }

        $knownStatuses = [
            TiketPengujian::STATUS_MENUNGGU,
            TiketPengujian::STATUS_DALAM_ANTREAN,
            TiketPengujian::STATUS_SEDANG_DIUJI,
            TiketPengujian::STATUS_SELESAI,
            TiketPengujian::STATUS_DITOLAK,
            TiketPengujian::STATUS_DIBATALKAN,
        ];

        if (!empty($this->berkas_lama) && in_array($this->berkas_lama, $knownStatuses, true)) {
            return $this->berkas_lama;
        }

        $fallbackMap = [
            self::AKSI_EDIT_PENGAJUAN => TiketPengujian::STATUS_MENUNGGU,
            self::AKSI_BATAL_PENGAJUAN => TiketPengujian::STATUS_MENUNGGU,
            self::AKSI_TERIMA_FISIK => TiketPengujian::STATUS_MENUNGGU,
            self::AKSI_VERIFIKASI_DIGITAL => TiketPengujian::STATUS_MENUNGGU,
            self::AKSI_PROSES_MESIN => TiketPengujian::STATUS_DALAM_ANTREAN,
            self::AKSI_UNGGAH => TiketPengujian::STATUS_SEDANG_DIUJI,
            self::AKSI_REVISI => TiketPengujian::STATUS_SELESAI,
            self::AKSI_TOLAK_SAMPEL => TiketPengujian::STATUS_MENUNGGU,
            self::AKSI_PENGAMBILAN_SPESIMEN => TiketPengujian::STATUS_SELESAI,
        ];

        return $fallbackMap[$this->aksi] ?? null;
    }

    /**
     * Kembalikan status sesudah transisi (mendukung fallback log lama).
     */
    public function resolvedStatusBaru(): string
    {
        if (!empty($this->status_baru)) {
            return $this->status_baru;
        }

        $knownStatuses = [
            TiketPengujian::STATUS_MENUNGGU,
            TiketPengujian::STATUS_DALAM_ANTREAN,
            TiketPengujian::STATUS_SEDANG_DIUJI,
            TiketPengujian::STATUS_SELESAI,
            TiketPengujian::STATUS_DITOLAK,
            TiketPengujian::STATUS_DIBATALKAN,
        ];

        if (!empty($this->berkas_baru) && in_array($this->berkas_baru, $knownStatuses, true)) {
            return $this->berkas_baru;
        }

        $fallbackMap = [
            self::AKSI_PENGAJUAN => TiketPengujian::STATUS_MENUNGGU,
            self::AKSI_EDIT_PENGAJUAN => TiketPengujian::STATUS_MENUNGGU,
            self::AKSI_BATAL_PENGAJUAN => TiketPengujian::STATUS_DIBATALKAN,
            self::AKSI_TERIMA_FISIK => TiketPengujian::STATUS_DALAM_ANTREAN,
            self::AKSI_VERIFIKASI_DIGITAL => TiketPengujian::STATUS_DALAM_ANTREAN,
            self::AKSI_PROSES_MESIN => TiketPengujian::STATUS_SEDANG_DIUJI,
            self::AKSI_UNGGAH => TiketPengujian::STATUS_SELESAI,
            self::AKSI_REVISI => TiketPengujian::STATUS_SELESAI,
            self::AKSI_TOLAK_SAMPEL => TiketPengujian::STATUS_DITOLAK,
            self::AKSI_PENGAMBILAN_SPESIMEN => TiketPengujian::STATUS_SELESAI,
        ];

        return $fallbackMap[$this->aksi] ?? ($this->tiketPengujian ? $this->tiketPengujian->status : '-');
    }

    /**
     * Daftar aksi yang menghasilkan status baru tertentu (untuk filter log lama).
     */
    public static function actionsForStatusBaru(string $status): array
    {
        $map = [
            TiketPengujian::STATUS_MENUNGGU => [self::AKSI_PENGAJUAN, self::AKSI_EDIT_PENGAJUAN],
            TiketPengujian::STATUS_DALAM_ANTREAN => [self::AKSI_TERIMA_FISIK, self::AKSI_VERIFIKASI_DIGITAL],
            TiketPengujian::STATUS_SEDANG_DIUJI => [self::AKSI_PROSES_MESIN],
            TiketPengujian::STATUS_SELESAI => [self::AKSI_UNGGAH, self::AKSI_REVISI],
            TiketPengujian::STATUS_DITOLAK => [self::AKSI_TOLAK_SAMPEL],
            TiketPengujian::STATUS_DIBATALKAN => [self::AKSI_BATAL_PENGAJUAN],
        ];

        return $map[$status] ?? [];
    }

    /**
     * Kelas chip status standar Telyuji untuk tampilan tabel Audit Trail.
     */
    public static function statusChipClass(?string $status): string
    {
        if ($status === null || $status === '') {
            return 'bg-gray-100 text-gray-500 border-gray-200';
        }

        $classes = [
            TiketPengujian::STATUS_SELESAI => 'tu-chip--mint',
            TiketPengujian::STATUS_SEDANG_DIUJI => 'lu-chip--flame',
            TiketPengujian::STATUS_DALAM_ANTREAN => 'tu-chip--jasmine',
            TiketPengujian::STATUS_MENUNGGU => 'tu-chip--cream',
            TiketPengujian::STATUS_DITOLAK => 'bg-red-100 text-red-800 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800/70',
            TiketPengujian::STATUS_DIBATALKAN => 'bg-gray-100 text-gray-700 border-gray-300 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-700',
        ];

        return $classes[$status] ?? 'bg-gray-100 text-gray-700 border-gray-200';
    }

    /**
     * Filter query Audit Trail berdasarkan nomor resi (nomor_tiket) secara case-insensitive.
     */
    public function scopeSearchResi($query, ?string $term)
    {
        $keyword = trim((string) $term);

        if ($keyword === '') {
            return $query;
        }

        $like = '%' . mb_strtolower($keyword) . '%';

        return $query->whereHas('tiketPengujian', function ($q) use ($like) {
            $q->whereRaw('LOWER(nomor_tiket) LIKE ?', [$like]);
        });
    }

    /**
     * Filter query Audit Trail berdasarkan Status Baru (mencakup data legacy tanpa kolom status_baru).
     */
    public function scopeFilterStatusBaru($query, ?string $status)
    {
        $target = trim((string) $status);

        if ($target === '') {
            return $query;
        }

        $legacyActions = self::actionsForStatusBaru($target);

        return $query->where(function ($q) use ($target, $legacyActions) {
            $q->where('status_baru', $target);

            if (!empty($legacyActions)) {
                $q->orWhere(function ($legacy) use ($legacyActions) {
                    $legacy->whereNull('status_baru')
                        ->whereIn('aksi', $legacyActions);
                });
            }
        });
    }

    /**
     * Format data audit trail untuk antarmuka tabel riwayat aktivitas LHU (PBI-13).
     */
    public function toTimelinePayload(): array
    {
        $isRevision = $this->isRevision();

        return [
            'id' => $this->kode_audit,
            'type' => $isRevision ? 'revisi' : 'upload',
            'label' => $isRevision ? 'Revisi' : 'Unggah',
            'at' => $this->created_at ? $this->created_at->format('d M Y, H:i') : 'Baru saja',
            'ticket' => $this->tiketPengujian ? $this->tiketPengujian->nomor_tiket : '-',
            'detail' => $this->berkas_baru . ($this->versi > 1 || $isRevision ? ' (v' . $this->versi . ')' : ''),
            'actor' => $this->nama_aktor,
        ];
    }
}
