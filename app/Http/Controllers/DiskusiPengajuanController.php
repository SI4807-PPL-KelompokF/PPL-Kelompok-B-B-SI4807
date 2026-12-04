<?php

namespace App\Http\Controllers;

use App\Models\DiskusiPengajuan;
use App\Models\TiketPengujian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DiskusiPengajuanController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * PBI-17: Simpan pesan diskusi baru pada tiket pengajuan.
     *
     * Pemohon hanya dapat mengirim pesan pada tiket miliknya sendiri.
     * Laboran dapat mengirim pesan pada tiket mana pun dalam sistem.
     * Admin tidak diizinkan mengirim pesan (ruang diskusi khusus Pemohon & Laboran).
     */
    public function store(Request $request, string $nomorTiket)
    {
        $request->validate([
            'isi_pesan' => 'required|string|max:5000',
        ], [
            'isi_pesan.required' => 'Pesan tidak boleh kosong.',
            'isi_pesan.max' => 'Pesan maksimal 5000 karakter.',
        ]);

        // Pastikan pesan tidak hanya berisi spasi
        if (trim($request->input('isi_pesan')) === '') {
            return redirect()
                ->back()
                ->withErrors(['isi_pesan' => 'Pesan tidak boleh kosong.'])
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

        DiskusiPengajuan::create([
            'tiket_pengujian_id' => $tiket->id,
            'user_id' => $user->id,
            'isi_pesan' => trim($request->input('isi_pesan')),
            'waktu_kirim' => now(),
        ]);

        return redirect()
            ->route('pengajuan.show', $tiket->nomor_tiket)
            ->with('diskusi_status', 'Pesan berhasil dikirim.');
    }
}
