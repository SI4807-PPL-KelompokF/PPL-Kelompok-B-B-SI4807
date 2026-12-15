<?php

namespace App\Services;

use App\Models\AuditTrail;
use App\Models\DokumenHasil;
use App\Models\TiketPengujian;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class DokumenHasilSeederService
{
    /**
     * Inisialisasi data sampel antrean laboratorium apabila tabel belum memiliki data dasar.
     */
    public function ensureInitialDataSeeded(): void
    {
        $sentinel = (string) config('lhu_seed.sentinel_ticket', 'TLY-20261015-089');

        if (!Schema::hasTable('tiket_pengujian') || TiketPengujian::where('nomor_tiket', $sentinel)->exists()) {
            return;
        }

        $pemohonId = $this->resolveDefaultPemohonId();
        $createdTickets = $this->seedTickets($pemohonId);
        $this->seedDocuments($createdTickets);
        $this->seedAudits($createdTickets);
    }

    private function resolveDefaultPemohonId(): ?int
    {
        if (!Schema::hasTable('users')) {
            return null;
        }

        $user = User::whereIn('email', [
            'pemohon@telkomuniversity.ac.id',
            'pemohon@student.telkomuniversity.ac.id',
        ])->first();

        return $user ? $user->id : null;
    }

    /**
     * @return array<string, TiketPengujian>
     */
    private function seedTickets(?int $pemohonId): array
    {
        $created = [];

        foreach (config('lhu_seed.tickets', []) as $row) {
            $attributes = [
                'nomor_tiket' => $row['nomor_tiket'],
                'nama_pemohon' => $row['nama_pemohon'],
                'nim_nip' => $row['nim_nip'],
                'fakultas' => $row['fakultas'],
                'nama_sampel' => $row['nama_sampel'],
                'instrumen' => $row['instrumen'],
                'laboratorium' => $row['laboratorium'],
                'status' => $row['status'],
                'tanggal_uji' => $row['tanggal_uji'],
            ];

            if (!empty($row['bind_default_pemohon'])) {
                $attributes['user_id'] = $pemohonId;
            }

            $created[$row['key']] = TiketPengujian::create($attributes);
        }

        return $created;
    }

    /**
     * @param  array<string, TiketPengujian>  $tickets
     */
    private function seedDocuments(array $tickets): void
    {
        foreach (config('lhu_seed.documents', []) as $doc) {
            $ticket = $tickets[$doc['ticket_key']] ?? null;
            if (!$ticket) {
                continue;
            }

            DokumenHasil::create([
                'tiket_pengujian_id' => $ticket->id,
                'nama_berkas_asli' => $doc['nama_berkas_asli'],
                'path_berkas' => $doc['path_berkas'],
                'ekstensi' => $doc['ekstensi'],
                'mime_type' => $doc['mime_type'],
                'ukuran_bytes' => $doc['ukuran_bytes'],
                'versi' => $doc['versi'],
                'catatan_laboran' => $doc['catatan_laboran'],
                'enkripsi_algoritma' => DokumenHasil::ENKRIPSI_DEFAULT,
                'sha256_checksum' => hash('sha256', $doc['nama_berkas_asli']),
            ]);
        }
    }

    /**
     * @param  array<string, TiketPengujian>  $tickets
     */
    private function seedAudits(array $tickets): void
    {
        foreach (config('lhu_seed.audits', []) as $audit) {
            $ticket = $tickets[$audit['ticket_key']] ?? null;
            if (!$ticket) {
                continue;
            }

            AuditTrail::create([
                'tiket_pengujian_id' => $ticket->id,
                'nama_aktor' => $audit['nama_aktor'],
                'aksi' => $audit['aksi'],
                'status_lama' => $audit['status_lama'],
                'status_baru' => $audit['status_baru'],
                'berkas_lama' => $audit['berkas_lama'],
                'berkas_baru' => $audit['berkas_baru'],
                'ukuran_bytes' => $audit['ukuran_bytes'],
                'versi' => $audit['versi'],
                'keterangan' => $audit['keterangan'],
            ]);
        }
    }
}
