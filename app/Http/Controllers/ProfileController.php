<?php

namespace App\Http\Controllers;

use App\Models\Fakultas;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * PBI-01: Master data Fakultas -> Prodi Telkom University dari sumber tunggal (PBI-03).
     */
    private function getFakultasProdiMap(): array
    {
        return Fakultas::getFakultasProdiMap(true);
    }

    /**
     * PBI-01 (GET): Tampilkan halaman Profil Akademik & Validasi KTM.
     */
    public function show()
    {
        $user              = Auth::user();
        $fakultasProdiMap  = $this->getFakultasProdiMap();

        return view('profil.index', compact('user', 'fakultasProdiMap'));
    }

    /**
     * PBI-01 & SPK-33 (PUT): Simpan pembaruan profil multi-peran (Pemohon, Laboran, Admin).
     */
    public function update(Request $request)
    {
        $user = Auth::user();
        $isPemohon = $user->isPemohon();
        $isKtmVerifiedLock = $isPemohon && $user->isValidasiKtm();
        $isStaffNomorIndukLock = !$isPemohon && !empty($user->nomor_induk);
        $isNomorIndukLocked = $isKtmVerifiedLock || $isStaffNomorIndukLock;

        $rules = [
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'no_telepon'   => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'avatar'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if (!$isNomorIndukLocked) {
            $rules['nomor_induk'] = [
                'required', 'string', 'max:50',
                Rule::unique('users', 'nomor_induk')->ignore($user->id),
            ];
        }

        if (!$isKtmVerifiedLock) {
            $rules['fakultas_id'] = [$isPemohon ? 'required' : 'nullable', 'string', 'max:150'];
            $rules['prodi_id']    = [$isPemohon ? 'required' : 'nullable', 'string', 'max:150'];
        }

        if ($isPemohon) {
            $rules['foto_identitas'] = ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'];
        }

        $messages = [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max'      => 'Nama lengkap maksimal 150 karakter.',
            'nomor_induk.required'  => 'Nomor induk (NIM/NIDN/NIP) wajib diisi.',
            'nomor_induk.max'       => 'Nomor induk maksimal 50 karakter.',
            'nomor_induk.unique'    => 'Nomor induk ini sudah digunakan oleh akun lain.',
            'no_telepon.max'        => 'Nomor telepon maksimal 20 karakter.',
            'no_telepon.regex'      => 'Format nomor telepon tidak valid (8-20 karakter: angka, +, -, spasi, atau tanda kurung).',
            'avatar.image'          => 'Foto profil harus berupa file gambar.',
            'avatar.mimes'          => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'avatar.max'            => 'Ukuran foto profil maksimal 2 MB.',
            'fakultas_id.required'  => 'Pilih fakultas asal terlebih dahulu.',
            'prodi_id.required'     => 'Pilih program studi terlebih dahulu.',
            'foto_identitas.mimes'  => 'Format berkas KTM harus JPG, PNG, atau PDF.',
            'foto_identitas.max'    => 'Ukuran berkas KTM maksimal 2 MB.',
        ];

        $validated = $request->validate($rules, $messages);

        if ($isKtmVerifiedLock) {
            $fakultasId = $user->fakultas_id;
            $prodiId    = $user->prodi_id;
        } else {
            $fakultasId = $validated['fakultas_id'] ?? null;
            $prodiId    = $validated['prodi_id'] ?? null;
            $map        = $this->getFakultasProdiMap();

            if ($isPemohon) {
                if (!isset($map[$fakultasId]) || !in_array($prodiId, $map[$fakultasId], true)) {
                    return back()
                        ->withInput()
                        ->withErrors(['prodi_id' => 'Program studi tidak sesuai dengan fakultas yang dipilih.']);
                }
            } else {
                if (!empty($fakultasId) && !isset($map[$fakultasId])) {
                    return back()
                        ->withInput()
                        ->withErrors(['fakultas_id' => 'Fakultas yang dipilih tidak valid.']);
                }

                if (!empty($prodiId) && (empty($fakultasId) || !isset($map[$fakultasId]) || !in_array($prodiId, $map[$fakultasId], true))) {
                    return back()
                        ->withInput()
                        ->withErrors(['prodi_id' => 'Program studi tidak sesuai dengan fakultas yang dipilih.']);
                }
            }
        }

        // Bangun payload aman (mencegah perubahan role, email, is_suspended, dan status_validasi_ktm langsung)
        $updatePayload = [
            'name'         => $validated['nama_lengkap'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'nomor_induk'  => $isNomorIndukLocked ? $user->nomor_induk : $validated['nomor_induk'],
            'no_telepon'   => $validated['no_telepon'] ?? null,
            'fakultas_id'  => $fakultasId,
            'prodi_id'     => $prodiId,
        ];

        // Handle unggah foto profil (berlaku untuk semua peran)
        if ($request->hasFile('avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            $updatePayload['avatar'] = $request->file('avatar')->store('avatars/' . $user->id, 'public');
        }

        // Handle unggah foto identitas & notifikasi KTM khusus untuk Pemohon
        $uploadedNewKtm = $isPemohon && $request->hasFile('foto_identitas');
        if ($uploadedNewKtm) {
            $file = $request->file('foto_identitas');

            // Hapus berkas lama jika ada
            if ($user->foto_identitas && Storage::disk('public')->exists($user->foto_identitas)) {
                Storage::disk('public')->delete($user->foto_identitas);
            }

            // Simpan berkas baru: storage/app/public/identitas/{user_id}/
            $path = $file->store('identitas/' . $user->id, 'public');
            $updatePayload['foto_identitas'] = $path;
            // Berkas baru diunggah -> status diset kembali ke Belum Tervalidasi agar diperiksa laboran
            $updatePayload['status_validasi_ktm'] = 'Belum Tervalidasi';
        }

        $user->update($updatePayload);

        if ($uploadedNewKtm) {
            app(NotifikasiService::class)->notifyLaboranUnggahKtmBaru($user->fresh());
        }

        return redirect()
            ->route('profil.show')
            ->with('status', 'Profil akademik berhasil diperbarui.');
    }

    /**
     * PBI-01 (GET JSON): Endpoint AJAX — daftar prodi berdasarkan fakultas_id.
     */
    public function prodiByFakultas(Request $request)
    {
        $map      = $this->getFakultasProdiMap();
        $fakultas = $request->input('fakultas_id', '');
        $prodis   = $map[$fakultas] ?? [];

        return response()->json(['prodis' => $prodis]);
    }

    /**
     * PBI-01: Pratinjau berkas identitas/KTM milik pemohon sendiri.
     */
    public function previewIdentitas()
    {
        $user = Auth::user();

        if (empty($user->foto_identitas) || !Storage::disk('public')->exists($user->foto_identitas)) {
            abort(404, 'Berkas foto identitas belum diunggah atau tidak ditemukan.');
        }

        return Storage::disk('public')->response($user->foto_identitas);
    }

    /**
     * SPK-33: Menyajikan foto profil (avatar) milik pengguna login dari disk public.
     */
    public function previewAvatar()
    {
        $user = Auth::user();

        if (empty($user->avatar) || !Storage::disk('public')->exists($user->avatar)) {
            abort(404, 'Foto profil tidak ditemukan.');
        }

        return Storage::disk('public')->response($user->avatar);
    }

    /**
     * SPK-33: Menghapus foto profil milik pengguna login agar kembali ke avatar inisial.
     */
    public function destroyAvatar()
    {
        $user = Auth::user();

        if (!empty($user->avatar) && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->update(['avatar' => null]);

        return redirect()
            ->route('profil.show')
            ->with('status', 'Foto profil berhasil dihapus.');
    }
}
