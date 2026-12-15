@extends('layouts.app')

@section('content')
<div class="relative overflow-hidden bg-gray-50 min-h-screen py-8 sm:py-12">
    <x-bg-pattern uid="pengajuan-pat" />

    <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <!-- Breadcrumb & Header -->
        <div class="tu-reveal space-y-3">
            <nav class="flex items-center gap-2 text-xs text-gray-500" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition-colors hover:text-racing-red">Dashboard</a>
                <span>&rarr;</span>
                <span class="font-semibold text-gray-900">Formulir Pengajuan Uji Lab</span>
            </nav>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-gray-950">
                        Formulir Pengajuan Pengujian Sampel
                    </h1>
                    <p class="mt-1 text-sm sm:text-base text-gray-600">
                        Daftarkan spesimen fisik atau berkas data digital Anda ke laboratorium Telkom University.
                    </p>
                </div>
                <a href="{{ route('home') }}" class="tu-btn tu-btn--ghost tu-btn--sm self-start sm:self-auto">
                    <span>&larr; Kembali ke Dashboard</span>
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="border-l-4 border-racing-red bg-red-50 p-4 rounded-r-md text-sm text-red-800" role="alert" dusk="alert-error-pengajuan">
                <div class="flex items-center gap-2 font-bold mb-1">
                    <svg class="w-5 h-5 text-racing-red shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                    </svg>
                    <span>Terdapat beberapa isian yang perlu diperbaiki:</span>
                </div>
                <ul class="list-disc list-inside space-y-1 text-xs text-red-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($user && !$user->isValidasiKtm() && Route::has('profil.show'))
            <div class="tu-alert {{ $user->isKtmDitolak() ? 'tu-alert--danger' : 'tu-alert--warning' }} flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3" dusk="banner-ktm-pengajuan" role="status">
                <div>
                    @if ($user->isKtmDitolak())
                        <p class="font-semibold">Status KTM: Ditolak — mohon perbarui berkas identitas Anda.</p>
                        <p class="text-xs opacity-90 mt-0.5">Anda tetap dapat mengisi pengajuan, namun pastikan KTM terbaru segera diunggah di halaman Profil.</p>
                    @else
                        <p class="font-semibold">Status Profil &amp; KTM: Belum Tervalidasi.</p>
                        <p class="text-xs opacity-90 mt-0.5">Lengkapi profil akademik &amp; unggah KTM agar identitas Anda terisi otomatis dan cepat diverifikasi Laboran.</p>
                    @endif
                </div>
                <a href="{{ route('profil.show') }}" class="tu-btn tu-btn--sm tu-btn--ghost shrink-0 self-start sm:self-center">
                    <span>Lengkapi Profil &amp; KTM</span>
                </a>
            </div>
        @endif

        @php
            $defaultNama = old('nama_pemohon', $user ? $user->displayName() : '');
            $defaultNim = old('nim_nip', $user->nomor_induk ?? '');
            $defaultFakultas = old('fakultas', $user->fakultas_id ?? '');
            $defaultProdi = old('prodi', $user->prodi_id ?? '');
            $prodiList = ($defaultFakultas && isset($fakultasProdiMap[$defaultFakultas]))
                ? $fakultasProdiMap[$defaultFakultas]
                : [];
        @endphp

        <form action="{{ route('pengajuan.store') }}" method="POST" enctype="multipart/form-data" id="formPengajuanUji" class="space-y-8" novalidate>
            @csrf

            <!-- Section 1: Identitas Akademik Pemohon -->
            <section class="bg-white border border-gray-200 rounded-lg p-6 sm:p-8 space-y-6 shadow-sm tu-reveal">
                <div class="flex items-center gap-3 border-b border-gray-100 pb-4">
                    <span class="inline-grid place-items-center w-7 h-7 rounded-full bg-racing-red text-white text-xs font-bold">1</span>
                    <h2 class="text-base sm:text-lg font-bold text-gray-950">Identitas Akademik Pemohon</h2>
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
            <section class="bg-white border border-gray-200 rounded-lg p-6 sm:p-8 space-y-6 shadow-sm tu-reveal [--d:80ms]">
                <div class="flex items-center gap-3 border-b border-gray-100 pb-4">
                    <span class="inline-grid place-items-center w-7 h-7 rounded-full bg-racing-red text-white text-xs font-bold">2</span>
                    <h2 class="text-base sm:text-lg font-bold text-gray-950">Pemilihan Instrumen &amp; Fasilitas Lab</h2>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="mesin_lab_id" class="tu-label">Instrumen Laboratorium yang Dituju <span class="text-racing-red">*</span></label>
                        <select id="mesin_lab_id" name="mesin_lab_id" dusk="select-mesin-lab" required
                                class="tu-input @error('mesin_lab_id') is-invalid @enderror" onchange="onMesinSelected()">
                            <option value="">-- Pilih Instrumen / Fasilitas Uji --</option>
                            @foreach ($mesinList as $mesin)
                                <option value="{{ $mesin->id }}"
                                        data-status="{{ $mesin->status_mesin }}"
                                        data-kuota="{{ $mesin->kuota_harian }}"
                                        data-sisa="{{ $mesin->sisaKuotaHarian() }}"
                                        data-sla="{{ $mesin->estimasi_sla_hari }}"
                                        data-lab="{{ $mesin->laboratorium }}"
                                        data-kategori="{{ $mesin->kategori_layanan }}"
                                        data-sop="{{ e($mesin->sop_penyiapan) }}"
                                        {{ old('mesin_lab_id', $loop->first ? $mesin->id : '') == $mesin->id ? 'selected' : '' }}>
                                    {{ $mesin->nama_mesin }} &middot; {{ $mesin->laboratorium }} ({{ $mesin->status_mesin }})
                                </option>
                            @endforeach
                        </select>
                        @error('mesin_lab_id')
                            <p class="tu-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Live Parameter Panel (SLA, Kuota, SOP) -->
                    <div id="panelParameterMesin" class="bg-gray-50 border border-gray-200 rounded-md p-5 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="bg-white border border-gray-200 p-3.5 rounded-md">
                                <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Status Instrumen</p>
                                <p id="dispStatusMesin" class="mt-1 font-bold text-sm text-emerald-700 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 inline-block"></span>
                                    <span>Aktif Siap Pakai</span>
                                </p>
                            </div>
                            <div class="bg-white border border-gray-200 p-3.5 rounded-md">
                                <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Estimasi SLA Pengerjaan</p>
                                <p id="dispSlaMesin" class="mt-1 font-bold text-sm text-gray-900 tabular-nums">
                                    2 Hari Kerja
                                </p>
                            </div>
                            <div class="bg-white border border-gray-200 p-3.5 rounded-md">
                                <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Sisa Kuota Hari Ini</p>
                                <p id="dispKuotaMesin" class="mt-1 font-bold text-sm text-tiger-flame tabular-nums">
                                    5 / 6 Slot Tersedia
                                </p>
                            </div>
                        </div>

                        <!-- Panel SOP Penyiapan Sampel (PBI-06 / SC-06 Reader) -->
                        <div class="tu-sop-panel rounded-md p-4">
                            <div class="tu-sop-title flex items-center gap-2 font-bold text-xs uppercase tracking-wide mb-2">
                                <svg class="w-4 h-4 text-amber-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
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
            <section class="bg-white border border-gray-200 rounded-lg p-6 sm:p-8 space-y-6 shadow-sm tu-reveal [--d:160ms]">
                <div class="flex items-center gap-3 border-b border-gray-100 pb-4">
                    <span class="inline-grid place-items-center w-7 h-7 rounded-full bg-racing-red text-white text-xs font-bold">3</span>
                    <h2 class="text-base sm:text-lg font-bold text-gray-950">Spesifikasi Sampel &amp; Tujuan Uji</h2>
                </div>

                <div class="space-y-6">
                    <!-- Pilihan Bentuk Sampel (Fisik / Digital) -->
                    <div>
                        <label class="tu-label">Bentuk Sampel Pengujian <span class="text-racing-red">*</span></label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-2">
                            <label class="tu-choice-card relative flex items-start gap-3.5 p-4 sm:p-5 rounded-lg cursor-pointer">
                                <input type="radio" name="jenis_sampel" value="fisik" dusk="radio-sampel-fisik"
                                       class="tu-radio mt-0.5 shrink-0"
                                       {{ old('jenis_sampel', 'fisik') === 'fisik' ? 'checked' : '' }}
                                       onchange="toggleJenisSampel()">
                                <div class="space-y-1.5">
                                    <p class="text-sm font-bold text-gray-950">Spesimen Fisik</p>
                                    <p class="tu-choice-desc text-xs leading-relaxed">
                                        Sampel material, cairan, kristal, komponen elektronika, atau beton yang diserahkan langsung ke meja Laboran.
                                    </p>
                                    <p class="text-[11px] font-semibold text-amber-800 pt-0.5">
                                        Wajib cetak &amp; tempel resi barcode pada wadah sampel.
                                    </p>
                                </div>
                            </label>

                            <label class="tu-choice-card relative flex items-start gap-3.5 p-4 sm:p-5 rounded-lg cursor-pointer">
                                <input type="radio" name="jenis_sampel" value="digital" dusk="radio-sampel-digital"
                                       class="tu-radio mt-0.5 shrink-0"
                                       {{ old('jenis_sampel') === 'digital' ? 'checked' : '' }}
                                       onchange="toggleJenisSampel()">
                                <div class="space-y-1.5">
                                    <p class="text-sm font-bold text-gray-950">Berkas / Dataset Digital</p>
                                    <p class="tu-choice-desc text-xs leading-relaxed">
                                        Data komputasi simulasi, file CAD/FEA, mesh 3D, atau dataset riset yang diunggah ke cloud storage.
                                    </p>
                                    <p class="text-[11px] font-semibold text-emerald-700 pt-0.5">
                                        E-Ticket digital tanpa penyerahan fisik.
                                    </p>
                                </div>
                            </label>
                        </div>
                        @error('jenis_sampel')
                            <p class="tu-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Tautan Cloud (Hanya muncul jika Digital) -->
                    <div id="wrapTautanCloud" class="hidden transition-all duration-300">
                        <label for="tautan_file_cloud" class="tu-label">Tautan Berkas Cloud (Google Drive / OneDrive Kampus) <span class="text-racing-red">*</span></label>
                        <input type="url" id="tautan_file_cloud" name="tautan_file_cloud" dusk="input-tautan-cloud"
                               value="{{ old('tautan_file_cloud') }}"
                               class="tu-input @error('tautan_file_cloud') is-invalid @enderror"
                               placeholder="https://drive.google.com/drive/folders/...">
                        <p class="text-[11px] text-gray-500 mt-1">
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
                                   value="{{ old('nama_sampel') }}" required
                                   class="tu-input @error('nama_sampel') is-invalid @enderror"
                                   placeholder="Contoh: Nanopartikel TiO2 Doping Fe 5%">
                            @error('nama_sampel')
                                <p class="tu-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="tanggal_uji" class="tu-label">Tanggal Rencana Uji <span class="text-racing-red">*</span></label>
                            <input type="date" id="tanggal_uji" name="tanggal_uji" dusk="input-tanggal-uji"
                                   value="{{ old('tanggal_uji', date('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required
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
                                  placeholder="Jelaskan kondisi fisik sampel, perkiraan konsentrasi, pelarut yang digunakan, atau penanganan khusus bila ada.">{{ old('deskripsi_sampel') }}</textarea>
                        @error('deskripsi_sampel')
                            <p class="tu-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tujuan_pengujian" class="tu-label">Tujuan Pengujian Riset <span class="text-racing-red">*</span></label>
                        <textarea id="tujuan_pengujian" name="tujuan_pengujian" rows="2" dusk="input-tujuan-pengujian" required
                                  class="tu-input @error('tujuan_pengujian') is-invalid @enderror"
                                  placeholder="Contoh: Analisis spektrum absorbansi optik untuk riset Tugas Akhir / Publikasi Jurnal.">{{ old('tujuan_pengujian') }}</textarea>
                        @error('tujuan_pengujian')
                            <p class="tu-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-4 border-t border-gray-200 dark:border-gray-700" dusk="field-surat-pengantar">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <label for="surat_pengantar" class="tu-label mb-0">
                                Surat Pengantar Riset
                                <span class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300 border border-gray-200 dark:border-gray-700">
                                    Opsional
                                </span>
                            </label>
                            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">PDF &middot; Maks. 2 MB</span>
                        </div>
                        <div class="rounded-lg border border-dashed border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-4">
                            <input type="file"
                                   id="surat_pengantar"
                                   name="surat_pengantar"
                                   accept="application/pdf,.pdf"
                                   dusk="input-surat-pengantar"
                                   class="block w-full text-sm text-gray-700 dark:text-gray-200 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-racing-red file:text-white hover:file:bg-tiger-flame cursor-pointer @error('surat_pengantar') border-racing-red @enderror">
                            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                Unggah surat pengantar riset dalam format PDF (maksimal 2 MB). Dokumen disimpan secara privat dan hanya dapat diakses oleh Anda dan Laboran.
                            </p>
                            <p id="surat_pengantar_info" class="hidden mt-2 text-xs font-medium text-gray-700 dark:text-gray-300" dusk="info-surat-pengantar"></p>
                        </div>
                        @error('surat_pengantar')
                            <p class="tu-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <!-- Section 4: Konfirmasi Ketentuan & Submit -->
            <section class="tu-confirm-panel rounded-lg p-6 sm:p-8 space-y-5 shadow-sm tu-reveal [--d:240ms]">
                <div class="tu-confirm-box rounded-md p-4 flex items-start gap-3.5">
                    <input type="checkbox" id="persetujuan_sop" name="persetujuan_sop" required
                           class="tu-check mt-0.5 shrink-0" checked>
                    <label for="persetujuan_sop" class="tu-confirm-text text-xs sm:text-sm leading-relaxed cursor-pointer select-none">
                        Saya menyatakan bahwa data spesimen yang diajukan sudah sesuai dengan Standar Operasional Prosedur (SOP) Laboratorium Telkom University, bersedia menyerahkan sampel fisik maksimal dalam 3x24 jam sejak tiket diterbitkan, dan memahami bahwa layanan laboratorium kampus ini <strong class="font-bold text-gray-950">bebas biaya (gratis)</strong>.
                    </label>
                </div>

                <div class="pt-4 border-t border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="text-xs text-gray-500">
                        <span class="font-bold text-gray-900">Output:</span> Nomor Tiket + Resi E-Ticket PDF Ber-barcode resmi Telyuji.
                    </div>

                    <div class="flex items-center gap-3">
                        <a href="{{ route('home') }}" class="tu-btn tu-btn--ghost tu-btn--sm">
                            <span>Batal</span>
                        </a>
                        <button type="submit" id="btnSubmitPengajuan" dusk="btn-submit-pengajuan" class="tu-btn">
                            <span>Konfirmasi &amp; Terbitkan Resi Barcode</span>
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

    function onMesinSelected() {
        const select = document.getElementById('mesin_lab_id');
        const opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) return;

        const status = opt.getAttribute('data-status') || 'Aktif';
        const sla = opt.getAttribute('data-sla') || '2';
        const kuota = opt.getAttribute('data-kuota') || '5';
        const sisa = opt.getAttribute('data-sisa') || '5';
        const sop = opt.getAttribute('data-sop') || '';

        const statusEl = document.getElementById('dispStatusMesin');
        if (status === 'Aktif') {
            statusEl.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-500 inline-block"></span> <span>Aktif Siap Pakai</span>';
            statusEl.className = 'mt-1 font-bold text-sm text-emerald-700 flex items-center gap-1.5';
        } else {
            statusEl.innerHTML = '<span class="w-2 h-2 rounded-full bg-red-500 inline-block"></span> <span>Dalam Pemeliharaan</span>';
            statusEl.className = 'mt-1 font-bold text-sm text-red-600 flex items-center gap-1.5';
        }

        document.getElementById('dispSlaMesin').textContent = sla + ' Hari Kerja';

        const kuotaEl = document.getElementById('dispKuotaMesin');
        kuotaEl.textContent = sisa + ' / ' + kuota + ' Slot Tersedia';
        if (parseInt(sisa, 10) <= 0) {
            kuotaEl.classList.remove('text-tiger-flame');
            kuotaEl.classList.add('text-red-600');
        } else {
            kuotaEl.classList.remove('text-red-600');
            kuotaEl.classList.add('text-tiger-flame');
        }

        renderSopPenyiapan(sop);
    }

    function toggleJenisSampel() {
        const isDigital = document.querySelector('input[name="jenis_sampel"]:checked').value === 'digital';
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

    function updateSuratPengantarInfo() {
        const input = document.getElementById('surat_pengantar');
        const infoEl = document.getElementById('surat_pengantar_info');
        if (!input || !infoEl) return;

        if (!input.files || input.files.length === 0) {
            infoEl.textContent = '';
            infoEl.classList.add('hidden');
            return;
        }

        const file = input.files[0];
        const sizeKb = Math.max(1, Math.round(file.size / 1024));
        const isOverLimit = file.size > 2 * 1024 * 1024;
        const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');

        infoEl.classList.remove('hidden', 'text-red-600', 'dark:text-red-400', 'text-gray-700', 'dark:text-gray-300');
        if (!isPdf || isOverLimit) {
            infoEl.classList.add('text-red-600', 'dark:text-red-400');
            infoEl.textContent = !isPdf
                ? `File "${file.name}" bukan PDF. Pilih file berformat .pdf.`
                : `Ukuran file "${file.name}" (${sizeKb} KB) melebihi batas maksimal 2 MB.`;
        } else {
            infoEl.classList.add('text-gray-700', 'dark:text-gray-300');
            infoEl.textContent = `File siap diunggah: ${file.name} (${sizeKb} KB)`;
        }
    }

    // Inisialisasi awal saat halaman dimuat
    document.addEventListener('DOMContentLoaded', function () {
        updateProdiOptions();
        onMesinSelected();
        toggleJenisSampel();
        const suratInput = document.getElementById('surat_pengantar');
        if (suratInput) {
            suratInput.addEventListener('change', updateSuratPengantarInfo);
        }
    });
</script>
@endsection
