<?php

namespace App\Services;

use App\Models\TiketPengujian;
use App\Models\User;
use App\Notifications\TelyujiActivityNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class NotifikasiService
{
    /**
     * Hindari duplikasi notifikasi penolakan beruntun dalam satu siklus pembaruan tiket.
     *
     * @var array<int, string>
     */
    private static array $dispatchedSampleRejections = [];

    private function notificationsReady(): bool
    {
        return Schema::hasTable('notifications');
    }

    private function sendActivity($users, array $payload): void
    {
        if (!$this->notificationsReady()) {
            return;
        }

        $recipients = collect($users)
            ->filter(fn ($user) => $user instanceof User)
            ->unique('id')
            ->values();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new TelyujiActivityNotification($payload));
    }

    private function allLaboran()
    {
        return User::where('role', User::ROLE_LABORAN)->get();
    }

    private function ticketOwner(TiketPengujian $tiket): ?User
    {
        if (!$tiket->user_id) {
            return null;
        }

        return $tiket->pemohon ?: User::find($tiket->user_id);
    }

    private function safeRoute(string $name, array $parameters = [], string $fallback = '/home'): string
    {
        return Route::has($name) ? route($name, $parameters, false) : $fallback;
    }

    private function ticketShowUrl(TiketPengujian $tiket): string
    {
        return $this->safeRoute('pengajuan.show', [$tiket->nomor_tiket], '/pengajuan/' . $tiket->nomor_tiket);
    }

    /**
     * Pemohon menerima notifikasi saat KTM disetujui Laboran.
     */
    public function notifyKtmApproved(User $pemohon, ?User $laboran = null): void
    {
        $aktor = $laboran ? $laboran->displayName() : 'Laboran';

        $this->sendActivity([$pemohon], [
            'category' => 'ktm_approved',
            'title' => 'Identitas & KTM Tervalidasi',
            'message' => "Berkas KTM Anda telah disetujui oleh {$aktor}. Anda siap mengajukan pengujian laboratorium.",
            'url' => $this->safeRoute('profil.show', [], '/profil'),
            'tone' => 'success',
            'meta' => ['user_id' => $pemohon->id, 'status_ktm' => 'Tervalidasi'],
        ]);
    }

    /**
     * Pemohon menerima notifikasi saat KTM ditolak Laboran.
     */
    public function notifyKtmRejected(User $pemohon, ?string $alasan = null, ?User $laboran = null): void
    {
        $aktor = $laboran ? $laboran->displayName() : 'Laboran';
        $catatan = trim((string) $alasan);
        $detail = $catatan !== ''
            ? " Alasan: {$catatan}"
            : ' Silakan unggah ulang foto KTM yang jelas melalui halaman Profil.';

        $this->sendActivity([$pemohon], [
            'category' => 'ktm_rejected',
            'title' => 'Validasi KTM Ditolak',
            'message' => "Pengajuan verifikasi KTM Anda ditolak oleh {$aktor}.{$detail}",
            'url' => $this->safeRoute('profil.show', [], '/profil'),
            'tone' => 'danger',
            'meta' => ['user_id' => $pemohon->id, 'status_ktm' => 'Ditolak'],
        ]);
    }

    /**
     * Pemohon menerima notifikasi saat sampel fisik/digital diterima ke dalam antrean.
     */
    public function notifySampelDiterima(TiketPengujian $tiket, string $mode = 'fisik'): void
    {
        $owner = $this->ticketOwner($tiket);
        if (!$owner) {
            return;
        }

        $judul = $mode === 'digital'
            ? "Berkas Digital {$tiket->nomor_tiket} Diverifikasi"
            : "Sampel Fisik {$tiket->nomor_tiket} Diterima";

        $pesan = $mode === 'digital'
            ? "Tautan sampel digital \"{$tiket->nama_sampel}\" telah diverifikasi Laboran dan masuk Dalam Antrean."
            : "Sampel fisik \"{$tiket->nama_sampel}\" telah diterima Laboran di meja laboratorium dan masuk Dalam Antrean.";

        $this->sendActivity([$owner], [
            'category' => 'sampel_diterima',
            'title' => $judul,
            'message' => $pesan,
            'url' => $this->ticketShowUrl($tiket),
            'tone' => 'info',
            'meta' => ['nomor_tiket' => $tiket->nomor_tiket, 'status' => $tiket->status, 'mode' => $mode],
        ]);
    }

    /**
     * Pemohon menerima notifikasi saat sampel mulai diproses pada instrumen lab.
     */
    public function notifySampelDiproses(TiketPengujian $tiket): void
    {
        $owner = $this->ticketOwner($tiket);
        if (!$owner) {
            return;
        }

        $this->sendActivity([$owner], [
            'category' => 'sampel_diproses',
            'title' => "Pengujian {$tiket->nomor_tiket} Sedang Berlangsung",
            'message' => "Sampel \"{$tiket->nama_sampel}\" kini sedang diuji menggunakan {$tiket->instrumen}.",
            'url' => $this->ticketShowUrl($tiket),
            'tone' => 'warning',
            'meta' => ['nomor_tiket' => $tiket->nomor_tiket, 'status' => $tiket->status],
        ]);
    }

    /**
     * Pemohon menerima notifikasi saat sampel/pengajuan ditolak.
     */
    public function notifySampelDitolak(TiketPengujian $tiket, ?string $alasan = null): void
    {
        $owner = $this->ticketOwner($tiket);
        if (!$owner || !$this->notificationsReady()) {
            return;
        }

        $stamp = (string) optional($tiket->updated_at)->timestamp;
        if (isset(self::$dispatchedSampleRejections[$tiket->id]) && self::$dispatchedSampleRejections[$tiket->id] === $stamp) {
            return;
        }
        self::$dispatchedSampleRejections[$tiket->id] = $stamp;

        $catatan = trim((string) ($alasan ?: $tiket->alasan_penolakan));
        $detail = $catatan !== ''
            ? " Alasan penolakan: {$catatan}"
            : ' Silakan periksa detail tiket dan SOP pengujian untuk mengajukan ulang.';

        $this->sendActivity([$owner], [
            'category' => 'sampel_ditolak',
            'title' => "Pengajuan {$tiket->nomor_tiket} Ditolak",
            'message' => "Pengajuan sampel \"{$tiket->nama_sampel}\" ditolak.{$detail}",
            'url' => $this->ticketShowUrl($tiket),
            'tone' => 'danger',
            'meta' => ['nomor_tiket' => $tiket->nomor_tiket, 'status' => TiketPengujian::STATUS_DITOLAK],
        ]);
    }

    /**
     * Pemohon menerima notifikasi saat LHU terbit perdana atau direvisi.
     */
    public function notifyLhuPublished(TiketPengujian $tiket, bool $isRevision = false, int $version = 1): void
    {
        $owner = $this->ticketOwner($tiket);
        if (!$owner) {
            return;
        }

        $title = $isRevision
            ? "Revisi LHU {$tiket->nomor_tiket} (v{$version})"
            : "Hasil Uji (LHU) {$tiket->nomor_tiket} Telah Terbit";

        $message = $isRevision
            ? "Dokumen LHU untuk sampel \"{$tiket->nama_sampel}\" telah diperbarui ke versi v{$version} dan siap diunduh."
            : "Pengujian sampel \"{$tiket->nama_sampel}\" telah selesai. Dokumen LHU resmi kini dapat diunduh.";

        $this->sendActivity([$owner], [
            'category' => $isRevision ? 'lhu_revised' : 'lhu_published',
            'title' => $title,
            'message' => $message,
            'url' => $this->ticketShowUrl($tiket),
            'tone' => 'success',
            'meta' => [
                'nomor_tiket' => $tiket->nomor_tiket,
                'is_revision' => $isRevision,
                'version' => $version,
            ],
        ]);
    }

    /**
     * Hook notifikasi pesan diskusi baru tiket pengujian (PBI-17).
     */
    public function notifyPesanDiskusiBaru(
        TiketPengujian $tiket,
        User $pengirim,
        string $pesan,
        ?User $penerima = null
    ): void {
        $cuplikan = mb_strlen(trim($pesan)) > 90
            ? mb_substr(trim($pesan), 0, 87) . '...'
            : trim($pesan);

        if ($penerima instanceof User) {
            $recipients = collect([$penerima]);
        } elseif ($pengirim->isPemohon()) {
            $recipients = $this->allLaboran();
        } else {
            $owner = $this->ticketOwner($tiket);
            $recipients = $owner ? collect([$owner]) : collect();
        }

        $filteredRecipients = $recipients
            ->filter(fn ($user) => $user instanceof User && (int) $user->id !== (int) $pengirim->id)
            ->values();

        if ($filteredRecipients->isEmpty()) {
            return;
        }

        $this->sendActivity($filteredRecipients, [
            'category' => 'diskusi_baru',
            'title' => "Pesan Diskusi Baru pada {$tiket->nomor_tiket}",
            'message' => "{$pengirim->displayName()}: \"{$cuplikan}\"",
            'url' => $this->ticketShowUrl($tiket),
            'tone' => 'info',
            'meta' => [
                'nomor_tiket' => $tiket->nomor_tiket,
                'sender_id' => $pengirim->id,
            ],
        ]);
    }

    /**
     * Seluruh Laboran menerima notifikasi saat ada pengajuan pengujian baru.
     */
    public function notifyLaboranPengajuanBaru(TiketPengujian $tiket): void
    {
        $this->sendActivity($this->allLaboran(), [
            'category' => 'pengajuan_baru',
            'title' => "Pengajuan Baru {$tiket->nomor_tiket}",
            'message' => "{$tiket->nama_pemohon} mengajukan pengujian \"{$tiket->nama_sampel}\" ({$tiket->instrumen}).",
            'url' => $this->safeRoute('laboran.antrean.index', [], '/laboran/antrean'),
            'tone' => 'info',
            'meta' => ['nomor_tiket' => $tiket->nomor_tiket, 'jenis_sampel' => $tiket->jenis_sampel],
        ]);
    }

    /**
     * Seluruh Laboran menerima notifikasi saat Pemohon mengunggah/memperbarui berkas KTM.
     */
    public function notifyLaboranUnggahKtmBaru(User $pemohon): void
    {
        $nama = $pemohon->displayName();
        $nim = $pemohon->nomor_induk ? " ({$pemohon->nomor_induk})" : '';

        $this->sendActivity($this->allLaboran(), [
            'category' => 'unggah_ktm_baru',
            'title' => 'Unggahan Berkas KTM Baru',
            'message' => "{$nama}{$nim} mengunggah berkas identitas / KTM dan menunggu validasi Laboran.",
            'url' => $this->safeRoute('laboran.validasi.ktm.index', [], '/laboran/validasi-ktm'),
            'tone' => 'warning',
            'meta' => ['pemohon_id' => $pemohon->id],
        ]);
    }
}
