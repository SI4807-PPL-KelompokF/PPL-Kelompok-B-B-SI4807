<?php

namespace App\Http\Controllers;

use App\Models\TiketPengujian;
use App\Services\DokumenHasilUjiService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class VerifikasiLhuController extends Controller
{
    public function show(string $nomorTiket): View
    {
        $tiket = TiketPengujian::with('dokumenHasil')
            ->where('nomor_tiket', $nomorTiket)
            ->first();

        $dokumen = $tiket ? $tiket->dokumenHasil : null;

        $sah = false;

        if (
            $tiket &&
            $tiket->status === TiketPengujian::STATUS_SELESAI &&
            $dokumen &&
            $dokumen->sha256_checksum &&
            DokumenHasilUjiService::existsPrivateFile($dokumen->path_berkas)
        ) {
            try {
                $encrypted = DokumenHasilUjiService::getPrivateFile($dokumen->path_berkas);
                $isiAsli = Crypt::decrypt($encrypted);
                $checksumAktual = hash('sha256', $isiAsli);

                $sah = hash_equals($dokumen->sha256_checksum, $checksumAktual);
            } catch (DecryptException $e) {
                $sah = false;
            }
        }

        if (!$sah) {
            abort(404, 'Dokumen tidak dapat diverifikasi.');
        }

        return view('verifikasi-lhu', [
            'tiket' => $tiket,
            'dokumen' => $dokumen,
            'potonganChecksum' => strtoupper(substr($dokumen->sha256_checksum, 0, 12)),
        ]);
    }
}
