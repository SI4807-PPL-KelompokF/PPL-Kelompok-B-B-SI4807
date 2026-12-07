@extends('layouts.app')

@section('body_class', 'is-auth')

@section('content')
<x-auth-shell
    heading="Atur Ulang Kata Sandi"
    subheading="Buat kata sandi baru untuk akun Telyuji Anda."
    aside-text="Satu langkah lagi. Pilih kata sandi baru yang kuat dan mudah Anda ingat."
>
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="tu-label">{{ __('Alamat Email') }}</label>
            <input id="email" type="email" name="email" value="{{ $email ?? old('email') }}" required autocomplete="email" autofocus
                placeholder="nama@telkomuniversity.ac.id"
                title="Gunakan alamat email berdomain @telkomuniversity.ac.id"
                class="tu-input @error('email') is-invalid @enderror">
            @error('email')
                <p class="tu-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="tu-label">{{ __('Kata Sandi Baru') }}</label>
            <x-password-input
                id="password"
                name="password"
                autocomplete="new-password"
                minlength="8"
                aria-describedby="reset-password-rules"
                :invalid="$errors->has('password')"
            />
            <ul id="reset-password-rules" data-password-rules="password" class="mt-2 space-y-1 text-xs text-gray-500">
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
            <label for="password-confirm" class="tu-label">{{ __('Konfirmasi Kata Sandi Baru') }}</label>
            <x-password-input
                id="password-confirm"
                name="password_confirmation"
                autocomplete="new-password"
                minlength="8"
                aria-describedby="reset-password-match-hint"
            />
            <p id="reset-password-match-hint" data-password-match="password" data-password-confirm="password-confirm" class="mt-2 hidden items-center gap-2 text-xs font-medium" aria-live="polite">
                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
                <span data-match-text>Konfirmasi kata sandi cocok</span>
            </p>
        </div>

        <button type="submit" class="tu-btn tu-btn--block">
            <span>{{ __('Perbarui Kata Sandi') }}</span>
            <span class="arr" aria-hidden="true">&rarr;</span>
        </button>
    </form>
</x-auth-shell>
@endsection
