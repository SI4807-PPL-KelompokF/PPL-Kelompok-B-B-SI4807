@extends('layouts.app')

@section('content')
<div class="relative overflow-hidden">
    <div class="tu-grid-backdrop opacity-50" aria-hidden="true"></div>
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 sm:pt-14 pb-16 relative z-10">
        <div class="mb-8">
            <nav class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400 mb-4" aria-label="Breadcrumb">
                <a href="{{ Auth::user()->homeRoute() }}" class="tu-link">Beranda</a>
                <span aria-hidden="true">&rarr;</span>
                <span class="font-semibold text-gray-900 dark:text-white">Ubah Kata Sandi</span>
            </nav>

            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-gray-950 dark:text-white leading-[1.1]">
                        Keamanan Akun &amp; Kata Sandi
                    </h1>
                    <p class="mt-2.5 text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                        Perbarui kata sandi akun <span class="font-semibold text-gray-900 dark:text-white">{{ $user->email }}</span> secara berkala dengan kombinasi kuat Telyuji.
                    </p>
                </div>

                <a href="{{ Auth::user()->homeRoute() }}" class="tu-btn tu-btn--ghost tu-btn--sm shrink-0 self-start sm:self-auto">
                    <span>&larr; Kembali</span>
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="tu-alert mb-6" dusk="alert-password-status" role="alert">
                {{ session('status') }}
            </div>
        @endif

        <div class="tu-card bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 sm:p-8">
            <div class="flex items-center justify-between gap-4 pb-5 mb-6 border-b border-gray-200 dark:border-gray-800">
                <div>
                    <h2 class="text-base font-bold text-gray-950 dark:text-white">Ganti Kata Sandi</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Verifikasi kata sandi saat ini diperlukan sebelum menyimpan kata sandi baru.</p>
                </div>
                <span class="tu-chip {{ $user->roleChipClass() }} shrink-0">{{ $user->roleLabel() }}</span>
            </div>

            <form method="POST" action="{{ route('password.change.update') }}" class="space-y-5" dusk="form-change-password">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="tu-label dark:text-gray-200">{{ __('Kata Sandi Saat Ini') }}</label>
                    <x-password-input
                        id="current_password"
                        name="current_password"
                        autocomplete="current-password"
                        :invalid="$errors->has('current_password')"
                        autofocus
                    />
                    @error('current_password')
                        <p class="tu-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="new-password" class="tu-label dark:text-gray-200">{{ __('Kata Sandi Baru') }}</label>
                    <x-password-input
                        id="new-password"
                        name="password"
                        autocomplete="new-password"
                        minlength="8"
                        aria-describedby="change-password-rules"
                        :invalid="$errors->has('password')"
                    />
                    <ul id="change-password-rules" data-password-rules="new-password" class="mt-2 space-y-1 text-xs text-gray-600 dark:text-gray-400">
                        <li data-rule="length" class="flex items-center gap-2 transition-colors">
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
                            <span>Minimal 8 karakter</span>
                        </li>
                        <li data-rule="case" class="flex items-center gap-2 transition-colors">
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
                            <span>Kombinasi huruf kecil &amp; huruf besar (a-z, A-Z)</span>
                        </li>
                        <li data-rule="symbol" class="flex items-center gap-2 transition-colors">
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
                            <span>Mengandung simbol (!@#$%^&amp;*)</span>
                        </li>
                    </ul>
                    @error('password')
                        <p class="tu-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="new-password-confirm" class="tu-label dark:text-gray-200">{{ __('Konfirmasi Kata Sandi Baru') }}</label>
                    <x-password-input
                        id="new-password-confirm"
                        name="password_confirmation"
                        autocomplete="new-password"
                        minlength="8"
                        aria-describedby="change-password-match-hint"
                    />
                    <p id="change-password-match-hint" data-password-match="new-password" data-password-confirm="new-password-confirm" class="mt-2 hidden items-center gap-2 text-xs font-medium" aria-live="polite">
                        <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
                        <span data-match-text>Konfirmasi kata sandi cocok</span>
                    </p>
                </div>

                <div class="pt-2 flex flex-wrap items-center justify-between gap-3">
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="tu-link text-xs text-gray-600 dark:text-gray-300 hover:text-racing-red dark:hover:text-red-400">
                            Lupa kata sandi saat ini?
                        </a>
                    @endif

                    <button type="submit" dusk="btn-submit-change-password" class="tu-btn ml-auto">
                        <span>Simpan Kata Sandi Baru</span>
                        <span class="arr" aria-hidden="true">&rarr;</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
