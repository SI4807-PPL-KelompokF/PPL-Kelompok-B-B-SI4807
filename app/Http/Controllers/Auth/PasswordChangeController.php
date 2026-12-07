<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\ValidatesTelkomCampusAuth;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordChangeController extends Controller
{
    use ValidatesTelkomCampusAuth;

    /**
     * Hanya izinkan pengguna yang sudah login (Admin, Laboran, Pemohon).
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Tampilkan halaman ubah kata sandi bagi pengguna terautentikasi.
     */
    public function edit(): View
    {
        return view('auth.passwords.change', [
            'user' => Auth::user(),
        ]);
    }

    /**
     * Validasi kata sandi lama dan perbarui kata sandi dengan aturan kuat Telyuji.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => [
                'required',
                'string',
                function (string $attribute, $value, \Closure $fail) use ($user): void {
                    if (!Hash::check((string) $value, (string) $user->password)) {
                        $fail('Kata sandi saat ini tidak sesuai.');
                    }
                },
            ],
            'password' => array_merge($this->strongPasswordRules(), ['different:current_password']),
        ], array_merge($this->telkomAuthValidationMessages('email', true), [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.different' => 'Kata sandi baru harus berbeda dengan kata sandi saat ini.',
        ]));

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        return redirect()
            ->route('password.change.edit')
            ->with('status', 'Kata sandi Anda berhasil diperbarui.');
    }
}
