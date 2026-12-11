@extends('layouts.app')

@section('content')
@php
    $defaultNama = old('nama_pemohon', $tiket->nama_pemohon);
    $defaultNim = old('nim_nip', $tiket->nim_nip);
    $defaultFakultas = old('fakultas', $tiket->fakultas);
    $defaultProdi = old('prodi', $tiket->prodi);
    $defaultMesinId = old('mesin_lab_id', $tiket->mesin_lab_id);
    $defaultJenisSampel = old('jenis_sampel', $tiket->jenis_sampel ?: 'fisik');
    $defaultTautanCloud = old('tautan_file_cloud', $tiket->tautan_file_cloud);
    $defaultNamaSampel = old('nama_sampel', $tiket->nama_sampel);
    $defaultTanggalUji = old('tanggal_uji', $tiket->tanggal_uji ? $tiket->tanggal_uji->toDateString() : date('Y-m-d'));
    $defaultDeskripsi = old('deskripsi_sampel', $tiket->deskripsi_sampel);
    $defaultTujuan = old('tujuan_pengujian', $tiket->tujuan_pengujian);
    $prodiList = ($defaultFakultas && isset($fakultasProdiMap[$defaultFakultas]))
        ? $fakultasProdiMap[$defaultFakultas]
        : [];
    $terpakaiMap = $terpakaiPerMesinTanggal ?? [];
    $slotAsal = $originalSlot ?? [
        'mesin_id' => $tiket->mesin_lab_id ? (int) $tiket->mesin_lab_id : null,
        'instrumen' => (string) $tiket->instrumen,
        'tanggal' => $tiket->tanggal_uji ? $tiket->tanggal_uji->toDateString() : null,
    ];
@endphp

<div class="relative overflow-hidden bg-gray-50 dark:bg-gray-950 min-h-screen py-8 sm:py-12">
    <x-bg-pattern uid="pengajuan-edit-pat" />

    <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <!-- Breadcrumb & Header -->
        <div class="tu-reveal space-y-3">
            <nav class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition-colors hover:text-racing-red">Dashboard</a>
                <span aria-hidden="true">&rarr;</span>
                <a href="{{ route('pengajuan.show', $tiket->nomor_tiket) }}" class="transition-colors hover:text-racing-red tu-mono font-medium">{{ $tiket->nomor_tiket }}</a>
                <span aria-hidden="true">&rarr;</span>
                <span class="font-semibold text-gray-900 dark:text-white">Edit Pengajuan</span>
            </nav>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-gray-950 dark:text-white">
                            Edit Pengajuan Uji Lab
                        </h1>
                        <span class="tu-chip tu-chip--cream text-xs tu-mono">{{ $tiket->nomor_tiket }}</span>
                    </div>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300 max-w-2xl">
                        Perbarui spesifikasi spesimen, instrumen, atau tanggal pengujian selama tiket masih berstatus Menunggu Verifikasi.
                    </p>
                </div>
                <a href="{{ route('pengajuan.show', $tiket->nomor_tiket) }}" dusk="btn-kembali-detail" class="tu-btn tu-btn--ghost tu-btn--sm self-start sm:self-auto">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>Kembali ke Detail Tiket</span>
                </a>
            </div>
        </div>

        <!-- Panel Ringkasan Snapshot Tiket Saat Ini -->
        <section dusk="panel-ringkasan-tiket-aktif"
                 aria-label="Ringkasan data tiket saat ini"
                 class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-5 tu-reveal">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3.5 mb-3.5 border-b border-gray-100 dark:border-gray-800">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-tiger-flame shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span class="text-xs font-bold uppercase tracking-wide text-gray-900 dark:text-white">Data Tercatat Saat Ini</span>
                </div>
                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-800 dark:text-emerald-300 bg-frosted-mint/70 dark:bg-emerald-950/50 border border-emerald-300/80 dark:border-emerald-800/70 px-2.5 py-0.5 rounded-full self-start sm:self-auto">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Nomor Resi &amp; Barcode Tetap Terjaga</span>
                </span>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                <div>
                    <dt class="font-semibold text-gray-500 dark:text-gray-400">Sampel &amp; Bentuk Uji</dt>
                    <dd class="mt-0.5 font-bold text-gray-900 dark:text-gray-100 truncate" title="{{ $tiket->nama_sampel }}">
                        {{ $tiket->nama_sampel }}
                        <span class="font-normal text-gray-500 dark:text-gray-400">({{ $tiket->jenis_sampel === 'digital' ? 'Digital' : 'Fisik' }})</span>
                    </dd>
                </div>
                <div>
                    <dt class="font-semibold text-gray-500 dark:text-gray-400">Instrumen Terdaftar</dt>
                    <dd class="mt-0.5 font-bold text-gray-900 dark:text-gray-100 truncate" title="{{ $tiket->instrumen }}">
                        {{ $tiket->instrumen }}
                    </dd>
                </div>
                <div>
                    <dt class="font-semibold text-gray-500 dark:text-gray-400">Jadwal Slot Aktif</dt>
                    <dd class="mt-0.5 font-bold text-gray-900 dark:text-gray-100 tabular-nums tu-mono">
                        {{ $tiket->tanggal_uji ? $tiket->tanggal_uji->translatedFormat('d M Y') : '-' }}
                    </dd>
                </div>
            </dl>
        </section>

        @if ($errors->any())
            <div class="tu-alert tu-alert--danger" role="alert" dusk="alert-error-edit-pengajuan">
                <div class="flex items-center gap-2 font-bold mb-1">
                    <svg class="w-5 h-5 text-racing-red shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                    </svg>
                    <span>Terdapat beberapa isian yang perlu diperbaiki:</span>
                </div>
                <ul class="list-disc list-inside space-y-1 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('pengajuan.update', $tiket->nomor_tiket) }}" method="POST" id="formEditPengajuanUji" class="space-y-8" novalidate>
            @csrf
            @method('PUT')

            <!-- Section 1: Identitas Akademik Pemohon -->
            <section class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-6 sm:p-8 space-y-6 tu-reveal">
                <div class="flex items-center gap-3 border-b border-gray-100 dark:border-gray-800 pb-4">
                    <span class="inline-grid place-items-center w-7 h-7 rounded-full bg-racing-red text-white text-xs font-bold tabular-nums">1</span>
                    <h2 class="text-base sm:text-lg font-bold text-gray-950 dark:text-white">Identitas Akademik Pemohon</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="nama_pemohon" class="tu-label">Nama Lengkap Pemohon <span class="text-racing-red">*</span></label>
                        <input type="text" id="nama_pemohon" name="nama_pemohon" dusk="input-nama-pemohon"
                               value="{{ $defaultNama }}" required
                               class="tu-input @error('nama_pemohon') is-invalid @enderror"
                               placeholder="Masukkan nama lengkap sesuai KTM / kartu pegawai">
                        @error('nama_pemohon')
                            <p class="tu-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="nim_nip" class="tu-label">Nomor Induk (NIM / NIP / NIDN) <span class="text-racing-red">*</span></label>
                        <input type="text" id="nim_nip" name="nim_nip" dusk="input-nim-nip"
                               value="{{ $defaultNim }}" required
                               class="tu-input @error('nim_nip') is-invalid @enderror"
                               placeholder="Contoh: 102022400284">
                        @error('nim_nip')
                            <p class="tu-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="fakultas" class="tu-label">Fakultas Asal <span class="text-racing-red">*</span></label>
                        <select id="fakultas" name="fakultas" dusk="select-fakultas" required
                                class="tu-input @error('fakultas') is-invalid @enderror" onchange="updateProdiOptions()">
                            <option value="">-- Pilih Fakultas --</option>
                            @foreach ($fakultasProdiMap as $fak => $prodis)
                                <option value="{{ $fak }}" {{ $defaultFakultas === $fak ? 'selected' : '' }}>
                                    {{ $fak }}
                                </option>
                            @endforeach
                        </select>
                        @error('fakultas')
                            <p class="tu-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="prodi" class="tu-label">Program Studi <span class="text-racing-red">*</span></label>
                        <select id="prodi" name="prodi" dusk="select-prodi" required
                                class="tu-input @error('prodi') is-invalid @enderror">
                            <option value="">-- Pilih Program Studi --</option>
                            @foreach ($prodiList as $pName)
                                <option value="{{ $pName }}" {{ $defaultProdi === $pName ? 'selected' : '' }}>
                                    {{ $pName }}
                                </option>
                            @endforeach
                        </select>
                        @error('prodi')
                            <p class="tu-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <!-- Section 2: Pemilihan Instrumen & Parameter Laboratorium -->
            <section class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-6 sm:p-8 space-y-6 tu-reveal [--d:80ms]">
                <div class="flex items-center gap-3 border-b border-gray-100 dark:border-gray-800 pb-4">
                    <span class="inline-grid place-items-center w-7 h-7 rounded-full bg-racing-red text-white text-xs font-bold tabular-nums">2</span>
                    <h2 class="text-base sm:text-lg font-bold text-gray-950 dark:text-white">Pemilihan Instrumen &amp; Fasilitas Lab</h2>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="mesin_lab_id" class="tu-label">Instrumen Laboratorium yang Dituju <span class="text-racing-red">*</span></label>
                        <select id="mesin_lab_id" name="mesin_lab_id" dusk="select-mesin-lab" required
                                class="tu-input @error('mesin_lab_id') is-invalid @enderror" onchange="onMesinSelected()">
                            <option value="">-- Pilih Instrumen / Fasilitas Uji --</option>
                            @foreach ($mesinList as $mesin)
                                @php
                                    $isSameInitialSlot = (((int) ($slotAsal['mesin_id'] ?? 0) === (int) $mesin->id) || (($slotAsal['instrumen'] ?? '') === $mesin->nama_mesin))
                                        && (($slotAsal['tanggal'] ?? '') === $defaultTanggalUji);
                                    $rawSisa = $mesin->sisaKuotaHarian($defaultTanggalUji);
                                    $effectiveSisa = $isSameInitialSlot
                                        ? min((int) $mesin->kuota_harian, $rawSisa + 1)
                                        : $rawSisa;
                                @endphp
                                <option value="{{ $mesin->id }}"
                                        data-nama="{{ $mesin->nama_mesin }}"
                                        data-status="{{ $mesin->status_mesin }}"
                                        data-kuota="{{ $mesin->kuota_harian }}"
                                        data-sisa="{{ $effectiveSisa }}"
                                        data-sla="{{ $mesin->estimasi_sla_hari }}"
                                        data-lab="{{ $mesin->laboratorium }}"
                                        data-kategori="{{ $mesin->kategori_layanan }}"
                                        data-sop="{{ e($mesin->sop_penyiapan) }}"
                                        {{ (string) $defaultMesinId === (string) $mesin->id ? 'selected' : '' }}>
                                    {{ $mesin->nama_mesin }} &middot; {{ $mesin->laboratorium }} ({{ $mesin->status_mesin }})
                                </option>
                            @endforeach
                        </select>
                        @error('mesin_lab_id')
                            <p class="tu-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Live Parameter Panel (SLA, Kuota Dinamis per Tanggal, SOP) -->
                    <div id="panelParameterMesin" class="bg-gray-50 dark:bg-gray-950/60 border border-gray-200 dark:border-gray-800 rounded-md p-5 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-3.5 rounded-md">
                                <p class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Status Instrumen</p>
                                <p id="dispStatusMesin" class="mt-1 font-bold text-sm text-emerald-700 dark:text-emerald-300 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 inline-block"></span>
                                    <span>Aktif Siap Pakai</span>
                                </p>
                            </div>
                            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-3.5 rounded-md">
                                <p class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Estimasi SLA Pengerjaan</p>
                                <p id="dispSlaMesin" class="mt-1 font-bold text-sm text-gray-900 dark:text-white tabular-nums">
                                    2 Hari Kerja
                                </p>
                            </div>
                            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-3.5 rounded-md">
                                <p class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Ketersediaan Slot Tanggal Uji</p>
                                <p id="dispKuotaMesin" dusk="disp-kuota-mesin-edit" class="mt-1 font-bold text-sm text-tiger-flame tabular-nums">
                                    5 / 6 Slot Tersedia
                                </p>
                                <p id="dispSlotNote" dusk="badge-slot-aktif-sendiri" class="hidden text-[11px] font-medium text-emerald-700 dark:text-emerald-300 mt-0.5">
                                    Termasuk slot aktif tiket ini
                                </p>
                            </div>
                        </div>

                        <!-- Banner Peringatan Instan Maintenance / Kuota Penuh -->
                        <div id="bannerPeringatanKuota" dusk="banner-peringatan-kuota-mesin" role="status"
                             class="hidden rounded-md border border-red-300 dark:border-red-800/80 bg-red-50 dark:bg-red-950/40 px-4 py-3 text-xs text-red-800 dark:text-red-200">
                            <div class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-racing-red dark:text-red-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <p id="textPeringatanKuota" class="font-medium leading-relaxed"></p>
                            </div>
                        </div>

                        <!-- Panel SOP Penyiapan Sampel -->
                        <div class="tu-sop-panel rounded-md p-4">
                            <div class="tu-sop-title flex items-center gap-2 font-bold text-xs uppercase tracking-wide mb-2">
                                <svg class="w-4 h-4 text-amber-700 dark:text-amber-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Panduan Standar Operasional Prosedur (SOP) Penyiapan Sampel</span>
                            </div>
                            <div id="dispSopPenyiapan" class="tu-sop-body text-xs sm:text-[13px] whitespace-pre-line leading-relaxed font-sans">
                                Silakan pilih mesin laboratorium untuk membaca petunjuk penyiapan sampel.
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Section 3: Spesifikasi Sampel & Rincian Pengujian -->
            <section class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-6 sm:p-8 space-y-6 tu-reveal [--d:160ms]">
                <div class="flex items-center gap-3 border-b border-gray-100 dark:border-gray-800 pb-4">
                    <span class="inline-grid place-items-center w-7 h-7 rounded-full bg-racing-red text-white text-xs font-bold tabular-nums">3</span>
                    <h2 class="text-base sm:text-lg font-bold text-gray-950 dark:text-white">Spesifikasi Sampel &amp; Tujuan Uji</h2>
                </div>

                <div class="space-y-6">
                    <div>
                        <label class="tu-label">Bentuk Sampel Pengujian <span class="text-racing-red">*</span></label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-2">
                            <label class="tu-choice-card relative flex items-start gap-3.5 p-4 sm:p-5 rounded-lg cursor-pointer">
                                <input type="radio" name="jenis_sampel" value="fisik" dusk="radio-sampel-fisik"
                                       class="tu-radio mt-0.5 shrink-0"
                                       {{ $defaultJenisSampel === 'fisik' ? 'checked' : '' }}
                                       onchange="toggleJenisSampel()">
                                <div class="space-y-1.5">
                                    <p class="text-sm font-bold text-gray-950 dark:text-white">Spesimen Fisik</p>
                                    <p class="tu-choice-desc text-xs leading-relaxed">
                                        Sampel material, cairan, kristal, komponen elektronika, atau beton yang diserahkan langsung ke meja Laboran.
                                    </p>
                                    <p class="text-[11px] font-semibold text-amber-800 dark:text-amber-300 pt-0.5">
                                        Wajib cetak &amp; tempel resi barcode pada wadah sampel.
                                    </p>
                                </div>
                            </label>

                            <label class="tu-choice-card relative flex items-start gap-3.5 p-4 sm:p-5 rounded-lg cursor-pointer">
                                <input type="radio" name="jenis_sampel" value="digital" dusk="radio-sampel-digital"
                                       class="tu-radio mt-0.5 shrink-0"
                                       {{ $defaultJenisSampel === 'digital' ? 'checked' : '' }}
                                       onchange="toggleJenisSampel()">
                                <div class="space-y-1.5">
                                    <p class="text-sm font-bold text-gray-950 dark:text-white">Berkas / Dataset Digital</p>
                                    <p class="tu-choice-desc text-xs leading-relaxed">
                                        Data komputasi simulasi, file CAD/FEA, mesh 3D, atau dataset riset yang diunggah ke cloud storage.
                                    </p>
                                    <p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 pt-0.5">
                                        E-Ticket digital tanpa penyerahan fisik.
                                    </p>
                                </div>
                            </label>
                        </div>
                        @error('jenis_sampel')
                            <p class="tu-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div id="wrapTautanCloud" class="{{ $defaultJenisSampel === 'digital' ? '' : 'hidden' }} transition-all duration-300">
                        <label for="tautan_file_cloud" class="tu-label">Tautan Berkas Cloud (Google Drive / OneDrive Kampus) <span class="text-racing-red">*</span></label>
                        <input type="url" id="tautan_file_cloud" name="tautan_file_cloud" dusk="input-tautan-cloud"
                               value="{{ $defaultTautanCloud }}"
                               class="tu-input @error('tautan_file_cloud') is-invalid @enderror"
                               placeholder="https://drive.google.com/drive/folders/...">
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">
                            Pastikan akses izin tautan telah diset terbuka (Viewer / Editor) agar tim Laboran dapat mengunduh berkas pengujian.
                        </p>
                        @error('tautan_file_cloud')
                            <p class="tu-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="nama_sampel" class="tu-label">Nama / Label Spesimen <span class="text-racing-red">*</span></label>
                            <input type="text" id="nama_sampel" name="nama_sampel" dusk="input-nama-sampel"
                                   value="{{ $defaultNamaSampel }}" required
                                   class="tu-input @error('nama_sampel') is-invalid @enderror"
                                   placeholder="Contoh: Nanopartikel TiO2 Doping Fe 5%">
                            @error('nama_sampel')
                                <p class="tu-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="tanggal_uji" class="tu-label">Tanggal Rencana Uji <span class="text-racing-red">*</span></label>
                            <input type="date" id="tanggal_uji" name="tanggal_uji" dusk="input-tanggal-uji"
                                   value="{{ $defaultTanggalUji }}" min="{{ date('Y-m-d') }}" required
                                   onchange="onMesinSelected()"
                                   class="tu-input @error('tanggal_uji') is-invalid @enderror">
                            @error('tanggal_uji')
                                <p class="tu-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="deskripsi_sampel" class="tu-label">Deskripsi Karakteristik Sampel <span class="text-racing-red">*</span></label>
                        <textarea id="deskripsi_sampel" name="deskripsi_sampel" rows="3" dusk="input-deskripsi-sampel" required
                                  class="tu-input @error('deskripsi_sampel') is-invalid @enderror"
                                  placeholder="Jelaskan kondisi fisik sampel, perkiraan konsentrasi, pelarut yang digunakan, atau penanganan khusus bila ada.">{{ $defaultDeskripsi }}</textarea>
                        @error('deskripsi_sampel')
                            <p class="tu-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tujuan_pengujian" class="tu-label">Tujuan Pengujian Riset <span class="text-racing-red">*</span></label>
                        <textarea id="tujuan_pengujian" name="tujuan_pengujian" rows="2" dusk="input-tujuan-pengujian" required
                                  class="tu-input @error('tujuan_pengujian') is-invalid @enderror"
                                  placeholder="Contoh: Analisis spektrum absorbansi optik untuk riset Tugas Akhir / Publikasi Jurnal.">{{ $defaultTujuan }}</textarea>
                        @error('tujuan_pengujian')
                            <p class="tu-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <!-- Section 4: Konfirmasi Simpan Perubahan -->
            <section class="tu-confirm-panel rounded-lg p-6 sm:p-8 space-y-5 tu-reveal [--d:240ms]">
                <div class="pt-1 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="text-xs text-gray-500 dark:text-gray-400">
                        <span class="font-bold text-gray-900 dark:text-white">Catatan Audit:</span> Rincian kolom yang diubah tercatat otomatis di Audit Trail dan memperbarui berkas Resi E-Ticket PDF.
                    </div>

                    <div class="flex items-center gap-3">
                        <a href="{{ route('pengajuan.show', $tiket->nomor_tiket) }}" dusk="btn-batal-edit" class="tu-btn tu-btn--ghost tu-btn--sm">
                            <span>Batal</span>
                        </a>
                        <button type="submit" id="btnSimpanPerubahan" dusk="btn-simpan-perubahan" class="tu-btn">
                            <span>Simpan Perubahan Pengajuan</span>
                            <span class="arr" aria-hidden="true">&rarr;</span>
                        </button>
                    </div>
                </div>
            </section>
        </form>
    </div>
</div>

<script>
    const prodiByFakultas = @json($fakultasProdiMap);
    const oldProdi = @json($defaultProdi);
    const terpakaiPerMesinTanggal = @json($terpakaiMap);
    const originalSlot = @json($slotAsal);

    function sanitizeSopHtml(rawHtml) {
        const allowed = { P: true, BR: true, STRONG: true, B: true, EM: true, I: true, U: true, UL: true, OL: true, LI: true };
        const parser = new DOMParser();
        const doc = parser.parseFromString(rawHtml, 'text/html');

        function cleanNode(node) {
            if (node.nodeType === Node.TEXT_NODE) {
                return document.createTextNode(node.textContent || '');
            }
            if (node.nodeType !== Node.ELEMENT_NODE) {
                return document.createDocumentFragment();
            }
            const tag = node.tagName.toUpperCase();
            if (!allowed[tag]) {
                const frag = document.createDocumentFragment();
                Array.from(node.childNodes).forEach(function (child) {
                    frag.appendChild(cleanNode(child));
                });
                return frag;
            }
            const el = document.createElement(tag.toLowerCase());
            Array.from(node.childNodes).forEach(function (child) {
                el.appendChild(cleanNode(child));
            });
            return el;
        }

        const container = document.createDocumentFragment();
        Array.from(doc.body.childNodes).forEach(function (child) {
            container.appendChild(cleanNode(child));
        });
        return container;
    }

    function renderSopPenyiapan(sopText) {
        const el = document.getElementById('dispSopPenyiapan');
        if (!el) return;

        const raw = (sopText || '').trim();
        if (!raw) {
            el.classList.add('whitespace-pre-line');
            el.classList.remove('tu-sop-content');
            el.textContent = 'Tidak ada panduan spesifik untuk instrumen ini.';
            return;
        }

        if (/<(p|ol|ul|li|br|strong|b|em|i|u)\b/i.test(raw)) {
            el.classList.remove('whitespace-pre-line');
            el.classList.add('tu-sop-content');
            el.innerHTML = '';
            el.appendChild(sanitizeSopHtml(raw));
        } else {
            el.classList.add('whitespace-pre-line');
            el.classList.remove('tu-sop-content');
            el.textContent = raw;
        }
    }

    function updateProdiOptions() {
        const fakSelect = document.getElementById('fakultas');
        const prodiSelect = document.getElementById('prodi');
        const selectedFak = fakSelect.value;
        const currentSelected = prodiSelect.value || oldProdi;

        prodiSelect.innerHTML = '<option value="">-- Pilih Program Studi --</option>';

        if (selectedFak && prodiByFakultas[selectedFak]) {
            prodiByFakultas[selectedFak].forEach(function (prodi) {
                const opt = document.createElement('option');
                opt.value = prodi;
                opt.textContent = prodi;
                if (prodi === currentSelected) {
                    opt.selected = true;
                }
                prodiSelect.appendChild(opt);
            });
        }
    }

    function computeDynamicRemainingQuota(mesinId, namaMesin, kuotaMax, tanggalIso, fallbackSisa) {
        if (!tanggalIso || !terpakaiPerMesinTanggal || typeof terpakaiPerMesinTanggal[mesinId] === 'undefined') {
            return {
                sisa: parseInt(fallbackSisa, 10) || 0,
                isSameSlot: false
            };
        }

        const usedByDate = terpakaiPerMesinTanggal[mesinId] || {};
        const usedCount = parseInt(usedByDate[tanggalIso] || 0, 10);
        const sameMachine = (originalSlot && originalSlot.mesin_id && parseInt(originalSlot.mesin_id, 10) === parseInt(mesinId, 10))
            || (originalSlot && originalSlot.instrumen && originalSlot.instrumen === namaMesin);
        const isSameSlot = Boolean(sameMachine && originalSlot.tanggal === tanggalIso);
        const effectiveUsed = isSameSlot ? Math.max(0, usedCount - 1) : usedCount;
        const sisa = Math.max(0, kuotaMax - effectiveUsed);

        return { sisa: sisa, isSameSlot: isSameSlot };
    }

    function onMesinSelected() {
        const select = document.getElementById('mesin_lab_id');
        const dateInput = document.getElementById('tanggal_uji');
        const opt = select ? select.options[select.selectedIndex] : null;
        if (!opt || !opt.value) return;

        const mesinId = opt.value;
        const namaMesin = opt.getAttribute('data-nama') || opt.textContent.trim();
        const status = opt.getAttribute('data-status') || 'Aktif';
        const sla = opt.getAttribute('data-sla') || '2';
        const kuota = parseInt(opt.getAttribute('data-kuota') || '5', 10);
        const fallbackSisa = opt.getAttribute('data-sisa') || '5';
        const sop = opt.getAttribute('data-sop') || '';
        const selectedDate = dateInput ? dateInput.value : '';

        const quotaInfo = computeDynamicRemainingQuota(mesinId, namaMesin, kuota, selectedDate, fallbackSisa);
        const sisa = quotaInfo.sisa;

        const statusEl = document.getElementById('dispStatusMesin');
        if (status === 'Aktif') {
            statusEl.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-500 inline-block"></span> <span>Aktif Siap Pakai</span>';
            statusEl.className = 'mt-1 font-bold text-sm text-emerald-700 dark:text-emerald-300 flex items-center gap-1.5';
        } else {
            statusEl.innerHTML = '<span class="w-2 h-2 rounded-full bg-red-500 inline-block"></span> <span>Dalam Pemeliharaan</span>';
            statusEl.className = 'mt-1 font-bold text-sm text-red-600 dark:text-red-300 flex items-center gap-1.5';
        }

        document.getElementById('dispSlaMesin').textContent = sla + ' Hari Kerja';

        const kuotaEl = document.getElementById('dispKuotaMesin');
        const slotNoteEl = document.getElementById('dispSlotNote');
        kuotaEl.textContent = sisa + ' / ' + kuota + ' Slot Tersedia';

        if (slotNoteEl) {
            if (quotaInfo.isSameSlot) {
                slotNoteEl.classList.remove('hidden');
            } else {
                slotNoteEl.classList.add('hidden');
            }
        }

        if (sisa <= 0) {
            kuotaEl.classList.remove('text-tiger-flame');
            kuotaEl.classList.add('text-red-600', 'dark:text-red-300');
        } else {
            kuotaEl.classList.remove('text-red-600', 'dark:text-red-300');
            kuotaEl.classList.add('text-tiger-flame');
        }

        const bannerWarn = document.getElementById('bannerPeringatanKuota');
        const textWarn = document.getElementById('textPeringatanKuota');
        if (bannerWarn && textWarn) {
            if (status !== 'Aktif') {
                textWarn.textContent = 'Instrumen ' + namaMesin + ' sedang dalam pemeliharaan (Maintenance). Silakan pilih instrumen aktif lainnya.';
                bannerWarn.classList.remove('hidden');
            } else if (sisa <= 0 && !quotaInfo.isSameSlot) {
                textWarn.textContent = 'Kuota harian ' + namaMesin + ' pada tanggal ' + selectedDate + ' telah penuh (0/' + kuota + ' slot). Silakan pilih tanggal uji lain.';
                bannerWarn.classList.remove('hidden');
            } else {
                bannerWarn.classList.add('hidden');
            }
        }

        renderSopPenyiapan(sop);
    }

    function toggleJenisSampel() {
        const checked = document.querySelector('input[name="jenis_sampel"]:checked');
        const isDigital = checked && checked.value === 'digital';
        const wrap = document.getElementById('wrapTautanCloud');
        const inputCloud = document.getElementById('tautan_file_cloud');

        if (isDigital) {
            wrap.classList.remove('hidden');
            inputCloud.setAttribute('required', 'required');
        } else {
            wrap.classList.add('hidden');
            inputCloud.removeAttribute('required');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        updateProdiOptions();
        onMesinSelected();
        toggleJenisSampel();
    });
</script>
@endsection
