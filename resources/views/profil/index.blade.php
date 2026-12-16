@extends('layouts.app')

@section('content')
@php
    $isAdmin               = $user->isAdmin();
    $isLaboran             = $user->isLaboran();
    $isPemohon             = $user->isPemohon();
    $isValidated           = $user->isValidasiKtm();
    $isRejected            = $user->isKtmDitolak();
    $isKtmVerifiedLock     = $isPemohon && $isValidated;
    $isStaffNomorIndukLock = !$isPemohon && !empty($user->nomor_induk);
    $isNomorIndukLocked    = $isKtmVerifiedLock || $isStaffNomorIndukLock;
    $avatarUrl             = $user->avatarUrl();
    $userInitials          = $user->initials();
    $homeUrl               = $user->homeRoute();

    if ($isAdmin) {
        $pageTitle       = 'Profil & Pengaturan Akun Admin';
        $pageSubtitle    = 'Kelola identitas administrator, informasi kontak aktif, dan pantau ringkasan operasional sistem Telyuji.';
        $breadcrumbLabel = 'Profil Saya';
        $nomorIndukLabel = 'NIP / ID Admin';
        $nomorIndukHint  = 'Contoh: ADM-202601';
        $formCardDesc    = 'Perbarui nama resmi, ID administrator, nomor telepon, dan unit fakultas/prodi terkait.';
    } elseif ($isLaboran) {
        $pageTitle       = 'Profil & Identitas Laboran';
        $pageSubtitle    = 'Kelola identitas operator laboratorium, nomor telepon aktif, serta informasi unit akademik terkait.';
        $breadcrumbLabel = 'Profil Saya';
        $nomorIndukLabel = 'NIP / ID Pegawai';
        $nomorIndukHint  = 'Contoh: 199004122020121001';
        $formCardDesc    = 'Pastikan identitas pegawai dan kontak aktif selalu terbarui untuk koordinasi pengujian sampel.';
    } else {
        $pageTitle       = 'Profil Akademik & Validasi Identitas';
        $pageSubtitle    = 'Kelola data akademik dan unggah kartu identitas (KTM / ID) Anda sebagai identitas resmi layanan pengujian laboratorium Telkom University.';
        $breadcrumbLabel = 'Profil & Validasi KTM';
        $nomorIndukLabel = 'Nomor Induk (NIM / NIDN / NIP)';
        $nomorIndukHint  = 'Contoh: 102022400228';
        $formCardDesc    = 'Pastikan data sesuai dengan identitas resmi pada KTM / kartu pegawai Anda.';
    }

    $totalTiketDitangani = 0;
    $tiketAktifDitangani = 0;
    if ($isLaboran && \Illuminate\Support\Facades\Schema::hasTable('tiket_pengujian') && \Illuminate\Support\Facades\Schema::hasColumn('tiket_pengujian', 'laboran_in_charge')) {
        $totalTiketDitangani = \App\Models\TiketPengujian::where('laboran_in_charge', $user->id)->count();
        $tiketAktifDitangani = \App\Models\TiketPengujian::where('laboran_in_charge', $user->id)
            ->whereNotIn('status', [\App\Models\TiketPengujian::STATUS_SELESAI, \App\Models\TiketPengujian::STATUS_DITOLAK])
            ->count();
    }

    $totalPenggunaSistem = 0;
    $totalMesinAktif     = 0;
    if ($isAdmin) {
        if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
            $totalPenggunaSistem = \App\Models\User::count();
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('mesin_lab')) {
            $totalMesinAktif = \App\Models\MesinLab::where('status_mesin', \App\Models\MesinLab::STATUS_AKTIF)->count();
        }
    }
@endphp
<div class="relative overflow-hidden" id="profil-root">
    <x-bg-pattern uid="profil-pat" />
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-8">
        <!-- Breadcrumb & Header -->
        <div class="space-y-3">
            <nav class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400" aria-label="Breadcrumb">
                <a href="{{ $homeUrl }}" class="transition-colors hover:text-racing-red dark:hover:text-red-400">Dashboard</a>
                <span aria-hidden="true">&rarr;</span>
                <span class="font-semibold text-gray-900 dark:text-white">{{ $breadcrumbLabel }}</span>
            </nav>

            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
                <div class="max-w-2xl">
                    <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-gray-950 dark:text-white leading-[1.05]">
                        {{ $pageTitle }}
                    </h1>
                    <p class="mt-4 text-sm sm:text-base leading-relaxed text-gray-600 dark:text-gray-300">
                        {{ $pageSubtitle }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a href="{{ $homeUrl }}" dusk="btn-kembali-dashboard" class="tu-btn tu-btn--ghost tu-btn--sm">
                        <span>&larr; Dashboard</span>
                    </a>
                    @if (Route::has('password.change.edit'))
                        <a href="{{ route('password.change.edit') }}" dusk="btn-profil-ubah-sandi" class="tu-btn tu-btn--ghost tu-btn--sm">
                            <span>Ubah Kata Sandi</span>
                        </a>
                    @endif
                    @if ($isPemohon && Route::has('pengajuan.create'))
                        <a href="{{ route('pengajuan.create') }}" dusk="btn-profil-buat-pengajuan" class="tu-btn tu-btn--sm">
                            <span>+ Buat Pengajuan</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>

        @if (session('status'))
            <div class="tu-alert" dusk="alert-status" role="alert">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any() && !$errors->has('avatar') && !$errors->has('foto_identitas') && !$errors->has('nama_lengkap') && !$errors->has('nomor_induk') && !$errors->has('no_telepon') && !$errors->has('fakultas_id') && !$errors->has('prodi_id'))
            <div class="tu-alert tu-alert--danger" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- Grid: Profil Akun (kiri) + Panel Kontekstual Peran (kanan) -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
            <!-- Kartu Data Profil -->
            <section class="xl:col-span-7 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg overflow-hidden" aria-labelledby="profil-form-heading">
                <div class="flex items-center gap-3 px-6 py-5 border-b border-gray-200 dark:border-gray-800">
                    <span class="inline-grid place-items-center w-8 h-8 rounded-[3px] bg-racing-red text-white text-xs font-bold shrink-0">01</span>
                    <div>
                        <h2 id="profil-form-heading" class="text-base font-bold tracking-tight text-gray-950 dark:text-white">
                            {{ $isPemohon ? 'Data Profil Akademik' : 'Informasi Identitas & Kontak' }}
                        </h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $formCardDesc }}</p>
                    </div>
                </div>

                <form action="{{ route('profil.update') }}" method="POST" enctype="multipart/form-data" id="form-profil" class="p-6 space-y-5" novalidate>
                    @csrf
                    @method('PUT')

                    <!-- Foto Profil / Avatar (Semua Peran) -->
                    <div class="rounded-lg border border-gray-200 dark:border-gray-800 bg-gray-50/80 dark:bg-gray-950/60 p-4">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                            <div id="avatar-preview-box" dusk="profil-avatar-preview" class="relative inline-flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-full border-2 border-red-200 bg-red-50 text-lg font-extrabold text-[#800000] dark:border-red-800/70 dark:bg-red-950/70 dark:text-red-200">
                                @if ($avatarUrl)
                                    <img id="avatar-preview-img" src="{{ $avatarUrl }}" alt="Foto Profil {{ $user->displayName() }}" class="h-full w-full object-cover">
                                    <span id="avatar-preview-initials" class="hidden">{{ $userInitials }}</span>
                                @else
                                    <img id="avatar-preview-img" src="" alt="" class="hidden h-full w-full object-cover">
                                    <span id="avatar-preview-initials">{{ $userInitials }}</span>
                                @endif
                            </div>

                            <div class="flex-1 min-w-0 space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label for="avatar" class="block text-sm font-semibold text-gray-900 dark:text-gray-100">
                                        {{ $avatarUrl ? 'Ganti Foto Profil' : 'Foto Profil' }} <span class="text-xs font-normal text-gray-500 dark:text-gray-400">(Opsional)</span>
                                    </label>
                                    @if ($avatarUrl && Route::has('profil.avatar.destroy'))
                                        <button
                                            type="submit"
                                            form="form-delete-avatar"
                                            dusk="btn-delete-avatar"
                                            onclick="return confirm('Hapus foto profil dan kembali ke avatar inisial?')"
                                            class="inline-flex items-center gap-1.5 rounded-md border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700 transition-colors hover:bg-red-100 dark:border-red-800/60 dark:bg-red-950/60 dark:text-red-300 dark:hover:bg-red-900/60"
                                        >
                                            Hapus Foto
                                        </button>
                                    @endif
                                </div>
                                <input
                                    type="file"
                                    id="avatar"
                                    name="avatar"
                                    dusk="input-avatar"
                                    accept="image/jpeg,image/png,image/webp,image/*"
                                    onchange="previewAvatarFile(this)"
                                    class="block w-full text-xs text-gray-700 dark:text-gray-200 file:mr-3 file:rounded-md file:border file:border-gray-300 dark:file:border-gray-700 file:bg-white dark:file:bg-gray-800 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-gray-800 dark:file:text-gray-100 hover:file:bg-gray-100 dark:hover:file:bg-gray-700 cursor-pointer"
                                >
                                <p class="text-xs text-gray-600 dark:text-gray-400">
                                    JPG, JPEG, PNG, atau WEBP &middot; Maks. 2 MB. Pilih file baru untuk mengganti foto kapan saja, atau hapus untuk kembali ke inisial nama.
                                </p>
                                @error('avatar')
                                    <p class="tu-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="nama_lengkap" class="tu-label dark:text-gray-200">
                            Nama Lengkap <span class="text-racing-red">*</span>
                        </label>
                        <input
                            type="text"
                            id="nama_lengkap"
                            name="nama_lengkap"
                            dusk="input-nama-lengkap"
                            class="tu-input dark:bg-gray-950 dark:text-gray-100 dark:border-gray-700 dark:placeholder-gray-500 @error('nama_lengkap') is-invalid @enderror"
                            value="{{ old('nama_lengkap', $user->nama_lengkap ?? $user->name) }}"
                            placeholder="Masukkan nama lengkap sesuai identitas resmi"
                            maxlength="150"
                            required
                            autocomplete="name"
                        >
                        @error('nama_lengkap')
                            <p class="tu-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="nomor_induk" class="tu-label dark:text-gray-200">
                                {{ $nomorIndukLabel }} <span class="text-racing-red">*</span>
                            </label>
                            <input
                                type="text"
                                id="nomor_induk"
                                name="nomor_induk"
                                dusk="input-nomor-induk"
                                class="tu-input tu-mono {{ $isNomorIndukLocked ? 'opacity-80 cursor-not-allowed bg-gray-100 text-gray-700 border-gray-300 dark:bg-gray-800/80 dark:text-gray-200 dark:border-gray-700' : 'dark:bg-gray-950 dark:text-gray-100 dark:border-gray-700 dark:placeholder-gray-500' }} @error('nomor_induk') is-invalid @enderror"
                                value="{{ old('nomor_induk', $user->nomor_induk) }}"
                                placeholder="{{ $nomorIndukHint }}"
                                maxlength="50"
                                @if($isNomorIndukLocked) disabled readonly @else required @endif
                                autocomplete="off"
                            >
                            @if ($isKtmVerifiedLock)
                                <p class="text-xs text-gray-600 dark:text-gray-400 mt-1.5">Terkunci karena status KTM sudah tervalidasi.</p>
                            @elseif ($isStaffNomorIndukLock)
                                <p class="text-xs text-gray-600 dark:text-gray-400 mt-1.5">Identitas resmi akun sudah terdaftar dan terkunci.</p>
                            @endif
                            @error('nomor_induk')
                                <p class="tu-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="no_telepon" class="tu-label dark:text-gray-200">
                                Nomor Telepon / WhatsApp <span class="text-xs font-normal text-gray-500 dark:text-gray-400">(Opsional)</span>
                            </label>
                            <input
                                type="tel"
                                id="no_telepon"
                                name="no_telepon"
                                dusk="input-no-telepon"
                                class="tu-input tu-mono dark:bg-gray-950 dark:text-gray-100 dark:border-gray-700 dark:placeholder-gray-500 @error('no_telepon') is-invalid @enderror"
                                value="{{ old('no_telepon', $user->no_telepon) }}"
                                placeholder="Contoh: +62 812-3456-7890"
                                maxlength="20"
                                autocomplete="tel"
                            >
                            @error('no_telepon')
                                <p class="tu-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="email_institusi" class="tu-label dark:text-gray-200">Email Institusi</label>
                        <input
                            type="email"
                            id="email_institusi"
                            dusk="input-email-institusi"
                            class="tu-input opacity-80 cursor-not-allowed bg-gray-100 text-gray-700 border-gray-300 dark:bg-gray-800/80 dark:text-gray-200 dark:border-gray-700"
                            value="{{ $user->email }}"
                            disabled
                            readonly
                            aria-describedby="email-profile-hint"
                        >
                        <p id="email-profile-hint" class="text-xs text-gray-600 dark:text-gray-400 mt-1.5">
                            Email institusi terhubung dengan akun dan tidak dapat diubah.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="fakultas_id" class="tu-label dark:text-gray-200">
                                Fakultas @if ($isPemohon)<span class="text-racing-red">*</span>@else<span class="text-xs font-normal text-gray-500 dark:text-gray-400">(Opsional)</span>@endif
                            </label>
                            <select
                                id="fakultas_id"
                                name="fakultas_id"
                                dusk="select-fakultas"
                                class="tu-input {{ $isKtmVerifiedLock ? 'opacity-80 cursor-not-allowed bg-gray-100 text-gray-700 border-gray-300 dark:bg-gray-800/80 dark:text-gray-200 dark:border-gray-700' : 'dark:bg-gray-950 dark:text-gray-100 dark:border-gray-700' }} @error('fakultas_id') is-invalid @enderror"
                                @if($isKtmVerifiedLock) disabled @elseif($isPemohon) required @endif
                                onchange="updateProdiOptions()"
                            >
                                <option value="">-- Pilih Fakultas --</option>
                                @foreach ($fakultasProdiMap as $fak => $prodis)
                                    <option value="{{ $fak }}" {{ old('fakultas_id', $user->fakultas_id) === $fak ? 'selected' : '' }}>
                                        {{ $fak }}
                                    </option>
                                @endforeach
                            </select>
                            @error('fakultas_id')
                                <p class="tu-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="prodi_id" class="tu-label dark:text-gray-200">
                                Program Studi @if ($isPemohon)<span class="text-racing-red">*</span>@else<span class="text-xs font-normal text-gray-500 dark:text-gray-400">(Opsional)</span>@endif
                            </label>
                            <select
                                id="prodi_id"
                                name="prodi_id"
                                dusk="select-prodi"
                                class="tu-input {{ $isKtmVerifiedLock ? 'opacity-80 cursor-not-allowed bg-gray-100 text-gray-700 border-gray-300 dark:bg-gray-800/80 dark:text-gray-200 dark:border-gray-700' : 'dark:bg-gray-950 dark:text-gray-100 dark:border-gray-700' }} @error('prodi_id') is-invalid @enderror"
                                @if($isKtmVerifiedLock) disabled @elseif($isPemohon) required @endif
                            >
                                <option value="">-- Pilih Program Studi --</option>
                            </select>
                            @error('prodi_id')
                                <p class="tu-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @if ($isKtmVerifiedLock)
                        <p class="text-xs text-gray-600 dark:text-gray-400">
                            Fakultas dan Program Studi terkunci karena KTM Anda sudah tervalidasi oleh Laboran.
                        </p>
                    @endif

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-800">
                        <a href="{{ $homeUrl }}" class="tu-btn tu-btn--ghost tu-btn--sm">Batal</a>
                        <button type="submit" dusk="btn-submit-profil" class="tu-btn tu-btn--sm">
                            <span>Simpan Perubahan Profil</span>
                            <span class="arr" aria-hidden="true">&rarr;</span>
                        </button>
                    </div>
                </form>

                @if ($avatarUrl && Route::has('profil.avatar.destroy'))
                    <form id="form-delete-avatar" action="{{ route('profil.avatar.destroy') }}" method="POST" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            </section>

            <!-- Kolom Kanan: Kontekstual Berdasarkan Peran -->
            <div class="xl:col-span-5 space-y-6">
                @if ($isPemohon)
                    <!-- Kartu Status Validasi KTM (Pemohon) -->
                    <section class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-6 space-y-3" aria-labelledby="status-ktm-heading">
                        <h2 id="status-ktm-heading" class="text-sm font-bold text-gray-950 dark:text-white">Status Validasi KTM</h2>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <div dusk="pill-status-validasi">
                                @if ($isValidated)
                                    <span class="tu-chip tu-chip--mint">Tervalidasi</span>
                                @elseif ($isRejected)
                                    <span class="tu-chip bg-red-100 dark:bg-red-950/60 text-red-800 dark:text-red-300 border-red-200 dark:border-red-800/60">Ditolak</span>
                                @else
                                    <span class="tu-chip tu-chip--jasmine">Belum Tervalidasi</span>
                                @endif
                            </div>
                            @if ($isValidated)
                                <p class="text-xs text-gray-600 dark:text-gray-300">Identitas Anda telah diverifikasi oleh Laboran.</p>
                            @elseif ($isRejected)
                                <p class="text-xs text-red-700 dark:text-red-300 font-medium">Validasi KTM ditolak. Silakan unggah ulang foto KTM yang valid.</p>
                            @else
                                <p class="text-xs text-gray-600 dark:text-gray-300">Menunggu pemeriksaan oleh Laboran.</p>
                            @endif
                        </div>

                        @if (!$isValidated && !$isRejected)
                            <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed pt-1 border-t border-gray-100 dark:border-gray-800">
                                Lengkapi data profil dan unggah foto KTM Anda, lalu Laboran akan memvalidasi identitas dalam 1&times;24 jam kerja.
                            </p>
                        @elseif ($isRejected)
                            <p class="text-xs text-red-600 dark:text-red-400 leading-relaxed pt-1 border-t border-gray-100 dark:border-gray-800">
                                Pastikan nama dan NIM pada berkas KTM terbaca jelas dan sesuai dengan profil akademik Anda.
                            </p>
                        @endif
                    </section>

                    <!-- Kartu Unggah Identitas KTM (Pemohon) -->
                    <section class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg overflow-hidden" aria-labelledby="ktm-upload-heading">
                        <div class="flex items-center gap-3 px-6 py-5 border-b border-gray-200 dark:border-gray-800">
                            <span class="inline-grid place-items-center w-8 h-8 rounded-[3px] bg-tiger-flame text-white text-xs font-bold shrink-0">02</span>
                            <div>
                                <h2 id="ktm-upload-heading" class="text-base font-bold tracking-tight text-gray-950 dark:text-white">Unggah Identitas KTM / ID</h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">JPG, PNG, atau PDF &middot; Maks. 2 MB</p>
                            </div>
                        </div>

                        <div class="p-6 space-y-4">
                            @if ($user->foto_identitas)
                                <div id="berkas-preview" dusk="berkas-preview" class="rounded-[3px] border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950/60 p-4">
                                    <p class="tu-eyebrow !text-[10px] uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3">Berkas Terunggah</p>
                                    <div class="flex items-center gap-3.5">
                                        @php
                                            $ext = strtolower(pathinfo($user->foto_identitas, PATHINFO_EXTENSION));
                                        @endphp
                                        @if (in_array($ext, ['jpg', 'jpeg', 'png']))
                                            <img src="{{ route('profil.identitas.preview') }}"
                                                 onerror="if(!this.dataset.fallback){this.dataset.fallback='1';this.src='{{ asset('storage/' . ltrim($user->foto_identitas, '/')) }}';}else{this.onerror=null;this.classList.add('hidden');}"
                                                 alt="Foto Identitas KTM"
                                                 class="w-20 h-20 object-cover rounded-[3px] border border-gray-200 dark:border-gray-700 shrink-0">
                                        @else
                                            <div class="w-20 h-20 rounded-[3px] border border-gray-200 dark:border-gray-700 bg-red-50 dark:bg-red-950/40 flex items-center justify-center shrink-0">
                                                <span class="lu-badge lu-badge--pdf !w-12 !h-14">PDF</span>
                                            </div>
                                        @endif
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs font-semibold text-gray-900 dark:text-gray-100 truncate">{{ basename($user->foto_identitas) }}</p>
                                            <p class="tu-mono text-[11px] text-gray-500 dark:text-gray-400 uppercase mt-0.5">{{ strtoupper($ext) }}</p>
                                            <div class="flex flex-wrap items-center gap-2 mt-3">
                                                <a href="{{ route('profil.identitas.preview') }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   dusk="btn-lihat-berkas"
                                                   class="tu-link text-xs font-semibold text-racing-red dark:text-red-400">
                                                    Lihat Berkas &rarr;
                                                </a>
                                                <button type="button"
                                                        onclick="triggerFileInput()"
                                                        dusk="btn-ganti-berkas"
                                                        class="tu-btn tu-btn--ghost tu-btn--sm !py-1 !px-2.5 text-xs">
                                                    Ganti Berkas
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div id="dropzone"
                                     dusk="dropzone-ktm"
                                     class="lu-drop cursor-pointer"
                                     onclick="triggerFileInput()">
                                    <span class="tu-bracket tu-bracket--tl" aria-hidden="true"></span>
                                    <span class="tu-bracket tu-bracket--tr" aria-hidden="true"></span>
                                    <span class="tu-bracket tu-bracket--bl" aria-hidden="true"></span>
                                    <span class="tu-bracket tu-bracket--br" aria-hidden="true"></span>
                                    <svg class="w-9 h-9 text-gray-400 dark:text-gray-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">Klik untuk unggah KTM / ID</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">JPG, PNG, atau PDF &middot; Maks. 2 MB</p>
                                </div>
                            @endif

                            <input
                                type="file"
                                id="foto_identitas_input"
                                name="foto_identitas"
                                dusk="input-foto-identitas"
                                accept=".jpg,.jpeg,.png,.pdf"
                                class="sr-only"
                                form="form-profil"
                                onchange="handleFileSelect(this)"
                            >

                            <div id="new-file-preview" class="hidden rounded-[3px] border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50 dark:bg-emerald-950/30 p-4">
                                <p class="tu-eyebrow !text-[10px] uppercase tracking-wider text-emerald-800 dark:text-emerald-300 mb-2">Berkas Siap Diunggah</p>
                                <div class="flex items-center gap-3">
                                    <p id="new-file-name" class="text-xs font-semibold text-gray-900 dark:text-gray-100 truncate flex-1"></p>
                                    <button type="button" onclick="clearFileInput()" class="text-xs font-semibold text-gray-500 dark:text-gray-400 hover:text-racing-red dark:hover:text-red-400">
                                        Batal
                                    </button>
                                </div>
                            </div>

                            @error('foto_identitas')
                                <p class="tu-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </section>
                @elseif ($isLaboran)
                    <!-- Panel Ringkasan Operasional Laboran -->
                    <section dusk="panel-profil-laboran" class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg overflow-hidden" aria-labelledby="laboran-summary-heading">
                        <div class="flex items-center gap-3 px-6 py-5 border-b border-gray-200 dark:border-gray-800">
                            <span class="inline-grid place-items-center w-8 h-8 rounded-[3px] bg-tiger-flame text-white text-xs font-bold shrink-0">02</span>
                            <div>
                                <h2 id="laboran-summary-heading" class="text-base font-bold tracking-tight text-gray-950 dark:text-white">Ringkasan Operasional Laboran</h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Status peran dan beban tugas pengujian Anda sebagai PIC.</p>
                            </div>
                        </div>

                        <div class="p-6 space-y-5">
                            <div class="flex items-center justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-800">
                                <div>
                                    <p class="tu-eyebrow !text-[10px] text-gray-400 dark:text-gray-500">Peran Aktif</p>
                                    <p class="text-sm font-semibold text-gray-950 dark:text-white mt-0.5">Operator Pengujian Laboratorium</p>
                                </div>
                                <span class="tu-chip {{ $user->roleChipClass() }}">{{ $user->roleLabel() }}</span>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-[3px] border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950/60 p-4">
                                    <p class="tu-eyebrow !text-[10px] text-gray-500 dark:text-gray-400">Tiket Ditangani</p>
                                    <p class="mt-1.5 text-3xl font-extrabold tracking-tight text-gray-950 dark:text-white tabular-nums" dusk="stat-laboran-total-tiket">{{ $totalTiketDitangani }}</p>
                                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">Total PIC tercatat</p>
                                </div>
                                <div class="rounded-[3px] border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950/60 p-4">
                                    <p class="tu-eyebrow !text-[10px] text-tiger-flame">Tugas Aktif</p>
                                    <p class="mt-1.5 text-3xl font-extrabold tracking-tight text-gray-950 dark:text-white tabular-nums" dusk="stat-laboran-aktif-tiket">{{ $tiketAktifDitangani }}</p>
                                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">Sedang berjalan</p>
                                </div>
                            </div>

                            <div class="space-y-2.5 pt-2">
                                <p class="tu-eyebrow !text-[10px] text-gray-400 dark:text-gray-500">Pintasan Ruang Kerja</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    @if (Route::has('laboran.antrean.index'))
                                        <a href="{{ route('laboran.antrean.index') }}"
                                           dusk="btn-profil-laboran-antrean"
                                           class="flex items-center justify-between px-3.5 py-2.5 rounded-[3px] border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950/60 text-xs font-semibold text-gray-900 dark:text-gray-100 hover:border-racing-red dark:hover:border-red-500 hover:text-racing-red dark:hover:text-red-400 transition-colors">
                                            <span>Antrean Fisik</span>
                                            <span aria-hidden="true">&rarr;</span>
                                        </a>
                                    @endif
                                    @if (Route::has('laboran.validasi.ktm.index'))
                                        <a href="{{ route('laboran.validasi.ktm.index') }}"
                                           dusk="btn-profil-laboran-validasi-ktm"
                                           class="flex items-center justify-between px-3.5 py-2.5 rounded-[3px] border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950/60 text-xs font-semibold text-gray-900 dark:text-gray-100 hover:border-racing-red dark:hover:border-red-500 hover:text-racing-red dark:hover:text-red-400 transition-colors">
                                            <span>Validasi KTM</span>
                                            <span aria-hidden="true">&rarr;</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </section>
                @elseif ($isAdmin)
                    <!-- Panel Ringkasan Akun & Keamanan Admin -->
                    <section dusk="panel-profil-admin" class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg overflow-hidden" aria-labelledby="admin-summary-heading">
                        <div class="flex items-center gap-3 px-6 py-5 border-b border-gray-200 dark:border-gray-800">
                            <span class="inline-grid place-items-center w-8 h-8 rounded-[3px] bg-racing-red text-white text-xs font-bold shrink-0">02</span>
                            <div>
                                <h2 id="admin-summary-heading" class="text-base font-bold tracking-tight text-gray-950 dark:text-white">Ringkasan Akun &amp; Keamanan Admin</h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Hak akses tata kelola sistem dan ringkasan aset laboratorium.</p>
                            </div>
                        </div>

                        <div class="p-6 space-y-5">
                            <div class="flex items-center justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-800">
                                <div>
                                    <p class="tu-eyebrow !text-[10px] text-gray-400 dark:text-gray-500">Hak Akses</p>
                                    <p class="text-sm font-semibold text-gray-950 dark:text-white mt-0.5">Administrator Penuh Sistem</p>
                                </div>
                                <span class="tu-chip {{ $user->roleChipClass() }}">{{ $user->roleLabel() }}</span>
                            </div>

                            <div class="rounded-[3px] border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950/60 p-4 space-y-1.5">
                                <p class="text-xs font-semibold text-gray-900 dark:text-gray-100">Cakupan Otoritas</p>
                                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                                    Mengelola akun civitas akademika, master Fakultas &amp; Program Studi, katalog mesin laboratorium, dan memantau Audit Trail aktivitas.
                                </p>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-[3px] border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950/60 p-4">
                                    <p class="tu-eyebrow !text-[10px] text-gray-500 dark:text-gray-400">Pengguna Terdaftar</p>
                                    <p class="mt-1.5 text-3xl font-extrabold tracking-tight text-gray-950 dark:text-white tabular-nums" dusk="stat-admin-total-user">{{ $totalPenggunaSistem }}</p>
                                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">Seluruh akun aktif</p>
                                </div>
                                <div class="rounded-[3px] border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950/60 p-4">
                                    <p class="tu-eyebrow !text-[10px] text-emerald-700 dark:text-emerald-300">Mesin Lab Aktif</p>
                                    <p class="mt-1.5 text-3xl font-extrabold tracking-tight text-gray-950 dark:text-white tabular-nums" dusk="stat-admin-mesin-aktif">{{ $totalMesinAktif }}</p>
                                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">Siap layanan uji</p>
                                </div>
                            </div>

                            <div class="space-y-2.5 pt-2">
                                <p class="tu-eyebrow !text-[10px] text-gray-400 dark:text-gray-500">Pintasan Administrasi</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    @if (Route::has('admin.users.index'))
                                        <a href="{{ route('admin.users.index') }}"
                                           dusk="btn-profil-admin-users"
                                           class="flex items-center justify-between px-3.5 py-2.5 rounded-[3px] border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950/60 text-xs font-semibold text-gray-900 dark:text-gray-100 hover:border-racing-red dark:hover:border-red-500 hover:text-racing-red dark:hover:text-red-400 transition-colors">
                                            <span>Manajemen Pengguna</span>
                                            <span aria-hidden="true">&rarr;</span>
                                        </a>
                                    @endif
                                    @if (Route::has('admin.audit-trail.index'))
                                        <a href="{{ route('admin.audit-trail.index') }}"
                                           dusk="btn-profil-admin-audit-trail"
                                           class="flex items-center justify-between px-3.5 py-2.5 rounded-[3px] border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950/60 text-xs font-semibold text-gray-900 dark:text-gray-100 hover:border-racing-red dark:hover:border-red-500 hover:text-racing-red dark:hover:text-red-400 transition-colors">
                                            <span>Audit Trail</span>
                                            <span aria-hidden="true">&rarr;</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </section>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const prodiByFakultas = @json($fakultasProdiMap);
    const oldProdi = @json(old('prodi_id', $user->prodi_id ?? ''));

    document.addEventListener('DOMContentLoaded', function () {
        updateProdiOptions();
    });

    function updateProdiOptions() {
        const fakSelect = document.getElementById('fakultas_id');
        const prodiSelect = document.getElementById('prodi_id');
        if (!prodiSelect) return;

        const selectedFak = fakSelect ? fakSelect.value : '';

        prodiSelect.innerHTML = '<option value="">-- Pilih Program Studi --</option>';

        if (selectedFak && prodiByFakultas[selectedFak]) {
            prodiByFakultas[selectedFak].forEach(function (prodi) {
                const opt = document.createElement('option');
                opt.value = prodi;
                opt.textContent = prodi;
                if (prodi === oldProdi) {
                    opt.selected = true;
                }
                prodiSelect.appendChild(opt);
            });
        }
    }

    function triggerFileInput() {
        const input = document.getElementById('foto_identitas_input');
        if (input) input.click();
    }

    function handleFileSelect(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        const maxBytes = 2 * 1024 * 1024;
        if (file.size > maxBytes) {
            alert('Ukuran berkas melebihi batas 2 MB. Silakan pilih berkas yang lebih kecil.');
            clearFileInput();
            return;
        }
        const fileNameEl = document.getElementById('new-file-name');
        const previewEl = document.getElementById('new-file-preview');
        if (fileNameEl) fileNameEl.textContent = file.name;
        if (previewEl) previewEl.classList.remove('hidden');

        const dropzone = document.getElementById('dropzone');
        if (dropzone) dropzone.classList.add('hidden');
    }

    function previewAvatarFile(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        const maxBytes = 2 * 1024 * 1024;
        if (file.size > maxBytes) {
            alert('Ukuran foto profil melebihi batas 2 MB.');
            input.value = '';
            return;
        }
        const img = document.getElementById('avatar-preview-img');
        const initials = document.getElementById('avatar-preview-initials');
        if (img) {
            img.src = URL.createObjectURL(file);
            img.classList.remove('hidden');
        }
        if (initials) {
            initials.classList.add('hidden');
        }
    }

    function clearFileInput() {
        const input = document.getElementById('foto_identitas_input');
        if (input) input.value = '';
        const previewEl = document.getElementById('new-file-preview');
        if (previewEl) previewEl.classList.add('hidden');
        const dropzone = document.getElementById('dropzone');
        if (dropzone) dropzone.classList.remove('hidden');
    }
</script>
@endpush
