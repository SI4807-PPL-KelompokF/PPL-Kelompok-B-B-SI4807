<?php

namespace App\Http\Controllers;

use App\Models\DiskusiTiket;
use App\Models\TiketPengujian;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DiskusiTiketController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * PBI-17 (SPK-17): Simpan pesan diskusi baru pada tiket pengajuan
     * dan kirim notifikasi diskusi_baru melalui NotifikasiService (SPK-27).
     *
     * Pemohon hanya dapat mengirim pesan pada tiket miliknya sendiri.
     * Laboran dapat mengirim pesan pada tiket mana pun dalam sistem.
     * Admin tidak diizinkan mengirim pesan (ruang diskusi khusus Pemohon & Laboran).
     */
    public function store(Request $request, string $nomorTiket)
    {
        $request->validate([
            'pesan' => 'required|string|max:5000',
        ], [
            'pesan.required' => 'Pesan tidak boleh kosong.',
            'pesan.max' => 'Pesan maksimal 5000 karakter.',
        ]);

        // Pastikan pesan tidak hanya berisi spasi
        if (trim($request->input('pesan')) === '') {
            return redirect()
                ->back()
                ->withErrors(['pesan' => 'Pesan tidak boleh kosong.'])
                ->withInput();
        }

        $tiket = TiketPengujian::where('nomor_tiket', $nomorTiket)->firstOrFail();
        $user = Auth::user();

        // Otorisasi: hanya Pemohon pemilik tiket atau Laboran yang boleh mengirim pesan
        if ($user->isPemohon()) {
            if ((int) $tiket->user_id !== (int) $user->id) {
                abort(403, 'Anda tidak memiliki hak akses untuk mengirim pesan pada tiket ini.');
            }
        } elseif ($user->isLaboran()) {
            // Laboran diizinkan mengirim pesan pada semua tiket
        } else {
            // Admin tidak diizinkan mengirim pesan diskusi
            abort(403, 'Fitur diskusi hanya tersedia untuk Pemohon dan Laboran.');
        }

        $diskusi = DiskusiTiket::create([
            'tiket_pengujian_id' => $tiket->id,
            'user_id' => $user->id,
            'pesan' => trim($request->input('pesan')),
            'waktu_kirim' => now(),
        ]);

        app(NotifikasiService::class)->notifyPesanDiskusiBaru($tiket, $user, $diskusi->pesan);

        return redirect()
            ->route('pengajuan.show', $tiket->nomor_tiket)
            ->with('diskusi_status', 'Pesan berhasil dikirim.');
    }
}
