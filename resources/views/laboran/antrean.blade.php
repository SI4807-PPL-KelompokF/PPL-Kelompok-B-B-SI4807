@extends('layouts.app')

@section('content')
<div class="relative overflow-hidden" id="laboran-antrean-root">
    <x-bg-pattern uid="laboran-antrean-pat" />
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-10">
        <!-- Header -->
        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
            <div class="tu-reveal max-w-2xl">
                <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-gray-950 dark:text-white leading-[1.05]">
                    Antrean Pengujian
                </h1>
                <p class="mt-4 text-sm sm:text-base leading-relaxed text-gray-600 dark:text-gray-300">
                    Validasi penerimaan sampel fisik maupun berkas digital pemohon, lalu mulai proses pengujian mesin agar tiket siap diunggah LHU-nya.
                </p>
            </div>
            <div class="tu-reveal [--d:100ms] flex flex-wrap items-center gap-3">
                <a href="{{ route('laboran.pengujian.index') }}" class="tu-btn tu-btn--sm">
                    <span>Unggah Hasil Uji ({{ $metrics['sedang_diuji'] }})</span>
                    <span class="arr" aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </div>

        @if (session('status') || session('success'))
            <div class="tu-alert" dusk="antrean-status-alert" role="alert">
                {{ session('status') ?? session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="tu-alert tu-alert--danger" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- Metric Strip -->
        <section aria-label="Ringkasan antrean pengujian">
            <div class="grid grid-cols-2 lg:grid-cols-4 border-y border-gray-200 dark:border-gray-800 bg-white/70 dark:bg-gray-900/70">
                <div class="tu-metric tu-reveal px-4 sm:px-7 py-7 border-r border-b lg:border-b-0 border-gray-200 dark:border-gray-800 [--c:#111827] dark:[--c:#f9fafb]">
                    <span class="tu-tick"></span>
                    <p class="mt-5 text-xs sm:text-sm font-semibold text-gray-600 dark:text-gray-300">Antrean Aktif</p>
                    <p class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight text-gray-950 dark:text-white tabular-nums">{{ $metrics['total'] }}</p>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                        Tugas Saya (PIC): <strong class="font-semibold text-gray-900 dark:text-white tabular-nums" dusk="metric-tugas-saya">{{ $metrics['tugas_saya'] ?? 0 }}</strong>
                    </p>
                </div>
                <div class="tu-metric tu-reveal px-4 sm:px-7 py-7 border-b lg:border-b-0 lg:border-r border-gray-200 dark:border-gray-800 [--c:#ED1E28] [--d:80ms]">
                    <span class="tu-tick"></span>
                    <p class="mt-5 text-xs sm:text-sm font-semibold text-racing-red dark:text-red-400">Menunggu Verifikasi</p>
                    <p class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight text-gray-950 dark:text-white tabular-nums">{{ $metrics['menunggu'] }}</p>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Belum diterima laboran</p>
                </div>
                <div class="tu-metric tu-reveal px-4 sm:px-7 py-7 border-r border-gray-200 dark:border-gray-800 [--c:#F7D488] [--d:160ms]">
                    <span class="tu-tick"></span>
                    <p class="mt-5 text-xs sm:text-sm font-semibold text-amber-800 dark:text-amber-300">Dalam Antrean</p>
                    <p class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight text-gray-950 dark:text-white tabular-nums">{{ $metrics['antrean'] }}</p>
                    <p class="mt-2 text-xs text-amber-700 dark:text-amber-300">Siap diproses ke mesin</p>
                </div>
                <div class="tu-metric tu-reveal px-4 sm:px-7 py-7 [--c:#F26A2D] [--d:240ms]">
                    <span class="tu-tick"></span>
                    <p class="mt-5 text-xs sm:text-sm font-semibold text-tiger-flame dark:text-orange-400">Proses Pengujian</p>
                    <p class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight text-gray-950 dark:text-white tabular-nums">{{ $metrics['sedang_diuji'] }}</p>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Aktif di Panel Hasil Uji</p>
                </div>
            </div>
        </section>

        <!-- Quick Scan Barcode (SPK-28) -->
        @php
            $scanTerm = $scan ?? '';
        @endphp
        <section class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-5 sm:p-6 space-y-4" aria-labelledby="quick-scan-heading" dusk="section-quick-scan">
            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
                <div class="space-y-1">
                    <p class="tu-eyebrow text-racing-red dark:text-red-400">Quick Scan Barcode Code128</p>
                    <h2 id="quick-scan-heading" class="text-base font-bold tracking-tight text-gray-950 dark:text-white">
                        Scan atau Cari Tiket Cepat
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Arahkan pemindai barcode USB pada kolom di bawah atau ketik nomor tiket lalu tekan Enter untuk membuka detail verifikasi maupun konfirmasi pengambilan sisa spesimen.
                    </p>
                </div>

                <form method="GET"
                      action="{{ route('laboran.antrean.index') }}"
                      id="form-quick-scan"
                      dusk="form-quick-scan"
                      class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto">
                    <div class="relative sm:w-80">
                        <label for="quick-scan-input" class="sr-only">Scan / Ketik Nomor Tiket</label>
                        <svg class="pointer-events-none absolute left-3 top-[11px] h-4 w-4 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7V5a2 2 0 012-2h2m10 0h2a2 2 0 012 2v2m0 10v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2M7 8v8m3-8v8m4-8v8m3-8v8" />
                        </svg>
                        <input id="quick-scan-input"
                               name="scan"
                               type="text"
                               value="{{ $scanTerm }}"
                               dusk="input-quick-scan"
                               autofocus
                               autocomplete="off"
                               placeholder="Scan / Ketik Nomor Tiket"
                               aria-label="Scan / Ketik Nomor Tiket"
                               class="tu-input !py-2 !pl-9 !text-sm tu-mono">
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" dusk="btn-quick-scan-submit" class="tu-btn tu-btn--sm whitespace-nowrap">
                            <span>Cari Tiket</span>
                            <span class="arr" aria-hidden="true">&rarr;</span>
                        </button>
                        @if ($scanTerm !== '')
                            <a href="{{ route('laboran.antrean.index') }}"
                               dusk="btn-quick-scan-reset"
                               class="tu-btn tu-btn--ghost tu-btn--sm whitespace-nowrap">
                                <span>Bersihkan</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($scanTerm !== '')
                <div class="pt-4 border-t border-gray-100 dark:border-gray-800" dusk="panel-hasil-scan">
                    @if (!empty($scannedTicket))
                        @php
                            $scanStatusChip = 'tu-chip--cream';
                            if ($scannedTicket->status === \App\Models\TiketPengujian::STATUS_SELESAI) {
                                $scanStatusChip = 'tu-chip--mint';
                            } elseif ($scannedTicket->status === \App\Models\TiketPengujian::STATUS_SEDANG_DIUJI) {
                                $scanStatusChip = 'lu-chip--flame';
                            } elseif ($scannedTicket->status === \App\Models\TiketPengujian::STATUS_DALAM_ANTREAN) {
                                $scanStatusChip = 'tu-chip--jasmine';
                            } elseif ($scannedTicket->status === \App\Models\TiketPengujian::STATUS_DITOLAK) {
                                $scanStatusChip = 'bg-red-100 dark:bg-red-950/60 text-red-800 dark:text-red-300 border-red-200 dark:border-red-800/60';
                            }
                        @endphp
                        <div dusk="scan-result-card"
                             class="rounded border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/50 p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="tu-mono text-sm font-extrabold text-gray-950 dark:text-white" dusk="scan-result-nomor">
                                        {{ $scannedTicket->nomor_tiket }}
                                    </span>
                                    <span class="tu-chip {{ $scanStatusChip }}" dusk="scan-result-status">
                                        {{ $scannedTicket->status }}
                                    </span>
                                    @if ($scannedTicket->jenis_sampel === 'fisik')
                                        <span class="tu-chip tu-chip--cream">Spesimen Fisik</span>
                                        @if ($scannedTicket->isSpecimenReturned())
                                            <span class="tu-chip tu-chip--mint" dusk="scan-result-specimen-status">Sisa Spesimen Sudah Diambil</span>
                                        @elseif ($scannedTicket->isCompleted())
                                            <span class="tu-chip tu-chip--jasmine" dusk="scan-result-specimen-status">Siap Konfirmasi Pengambilan</span>
                                        @endif
                                    @else
                                        <span class="tu-chip tu-chip--mint">Berkas Digital</span>
                                    @endif
                                </div>
                                <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                    {{ $scannedTicket->nama_sampel }} &middot; {{ $scannedTicket->instrumen }}
                                </p>
                                <p class="text-xs text-gray-600 dark:text-gray-300">
                                    Pemohon: <strong class="font-semibold">{{ $scannedTicket->nama_pemohon }}</strong> ({{ $scannedTicket->nim_nip }}) &middot; {{ $scannedTicket->laboratorium }}
                                </p>
                                @if ($scannedTicket->hasSuratPengantar())
                                    <div class="flex flex-wrap items-center gap-2 pt-1 text-xs" dusk="scan-surat-pengantar-{{ $scannedTicket->nomor_tiket }}">
                                        <span class="font-medium text-gray-700 dark:text-gray-300">
                                            Surat Pengantar: {{ $scannedTicket->surat_pengantar_nama ?: basename((string) $scannedTicket->surat_pengantar_path) }}
                                        </span>
                                        <a href="{{ route('pengajuan.surat-pengantar.preview', $scannedTicket->nomor_tiket) }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="font-semibold text-racing-red hover:underline">
                                            Pratinjau
                                        </a>
                                        <a href="{{ route('pengajuan.surat-pengantar.download', $scannedTicket->nomor_tiket) }}"
                                           class="font-semibold text-gray-700 dark:text-gray-200 hover:underline">
                                            Unduh
                                        </a>
                                    </div>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <a href="{{ route('pengajuan.show', $scannedTicket->nomor_tiket) }}"
                                   dusk="btn-scan-buka-tiket"
                                   class="tu-btn tu-btn--sm">
                                    <span>
                                        {{ $scannedTicket->canConfirmSpecimenReturn() ? 'Buka Tiket & Konfirmasi Pengambilan' : 'Buka Detail Tiket' }}
                                    </span>
                                    <span class="arr" aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        </div>
                    @elseif (isset($scanMatches) && $scanMatches->isNotEmpty())
                        <div class="space-y-2" dusk="scan-matches-list">
                            <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                Ditemukan {{ $scanMatches->count() }} tiket cocok untuk "<span class="tu-mono">{{ $scanTerm }}</span>":
                            </p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                @foreach ($scanMatches as $match)
                                    <div class="rounded border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950/60 px-3.5 py-2.5 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="tu-mono text-xs font-bold text-racing-red dark:text-red-400">{{ $match->nomor_tiket }}</p>
                                            <p class="text-xs text-gray-800 dark:text-gray-200 truncate">{{ $match->nama_sampel }} &middot; {{ $match->status }}</p>
                                        </div>
                                        <a href="{{ route('pengajuan.show', $match->nomor_tiket) }}"
                                           dusk="btn-scan-match-{{ $match->nomor_tiket }}"
                                           class="tu-btn tu-btn--ghost tu-btn--sm !py-1 !px-2.5 text-xs shrink-0">
                                            <span>Buka</span>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div dusk="scan-not-found"
                             class="rounded border border-red-200 dark:border-red-900/60 bg-red-50/60 dark:bg-red-950/30 px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold text-red-900 dark:text-red-300">
                                    Tiket dengan nomor atau token "{{ $scanTerm }}" tidak ditemukan.
                                </p>
                                <p class="text-[11px] text-red-700 dark:text-red-400 mt-0.5">
                                    Pastikan pemindai barcode Code128 membaca nomor tiket dengan utuh atau ketik ulang nomor tiket yang benar.
                                </p>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </section>

        <!-- Queue Table -->
        <section class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800" aria-labelledby="antrean-heading">
            @php
                $isTugasSaya = !empty($tugasSaya);
                $baseTabParams = array_filter([
                    'q' => $search !== '' ? $search : null,
                    'tugas_saya' => $isTugasSaya ? 1 : null,
                ], function ($value) {
                    return $value !== null;
                });
                $toggleTugasSayaParams = array_filter([
                    'status' => $statusFilter !== 'all' ? $statusFilter : null,
                    'q' => $search !== '' ? $search : null,
                    'tugas_saya' => $isTugasSaya ? null : 1,
                ], function ($value) {
                    return $value !== null;
                });
            @endphp

            <div class="flex flex-col xl:flex-row xl:items-end xl:justify-between gap-4 border-b border-gray-200 dark:border-gray-800 px-5 sm:px-7 pt-5">
                <div class="pb-1 xl:pb-3">
                    <h2 id="antrean-heading" class="text-base font-bold tracking-tight text-gray-950 dark:text-white">Daftar Tiket Masuk &amp; Antrean Lab</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Tahap 1: Terima sampel fisik / verifikasi digital &rarr; Tahap 2: Proses ke mesin uji.</p>
                </div>

                <div class="flex flex-col lg:flex-row lg:items-end lg:justify-end gap-3 lg:gap-5">
                    <div class="flex overflow-x-auto no-scrollbar" role="tablist" aria-label="Filter status antrean">
                        <a href="{{ route('laboran.antrean.index', array_merge(['status' => 'all'], $baseTabParams)) }}"
                           role="tab" aria-selected="{{ $statusFilter === 'all' ? 'true' : 'false' }}" class="tu-tab">
                            Semua <span class="tu-mono text-xs text-gray-400 dark:text-gray-500">{{ $metrics['total'] }}</span>
                        </a>
                        <a href="{{ route('laboran.antrean.index', array_merge(['status' => 'menunggu'], $baseTabParams)) }}"
                           role="tab" aria-selected="{{ $statusFilter === 'menunggu' ? 'true' : 'false' }}" class="tu-tab">
                            Menunggu Verifikasi <span class="tu-mono text-xs text-gray-400 dark:text-gray-500">{{ $metrics['menunggu'] }}</span>
                        </a>
                        <a href="{{ route('laboran.antrean.index', array_merge(['status' => 'antrean'], $baseTabParams)) }}"
                           role="tab" aria-selected="{{ $statusFilter === 'antrean' ? 'true' : 'false' }}" class="tu-tab">
                            Dalam Antrean <span class="tu-mono text-xs text-gray-400 dark:text-gray-500">{{ $metrics['antrean'] }}</span>
                        </a>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 pb-3">
                        <a href="{{ route('laboran.antrean.index', $toggleTugasSayaParams) }}"
                           dusk="filter-tugas-saya"
                           role="button"
                           aria-pressed="{{ $isTugasSaya ? 'true' : 'false' }}"
                           class="{{ $isTugasSaya ? 'tu-btn tu-btn--sm' : 'tu-btn tu-btn--ghost tu-btn--sm' }} whitespace-nowrap">
                            <span>Tugas Saya Saja</span>
                            <span class="tu-mono text-xs opacity-80">({{ $metrics['tugas_saya'] ?? 0 }})</span>
                        </a>

                        <form method="GET" action="{{ route('laboran.antrean.index') }}" class="relative sm:w-56">
                            <input type="hidden" name="status" value="{{ $statusFilter }}">
                            @if ($isTugasSaya)
                                <input type="hidden" name="tugas_saya" value="1">
                            @endif
                            <label for="antrean-search-input" class="sr-only">Cari tiket, sampel, mesin</label>
                            <svg class="pointer-events-none absolute left-3 top-[11px] h-4 w-4 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/>
                            </svg>
                            <input id="antrean-search-input" type="search" name="q" value="{{ $search }}" dusk="antrean-search-input" class="tu-input !py-2 !pl-9 !text-sm" placeholder="Cari tiket, sampel, mesin" autocomplete="off">
                        </form>

                        @if ($isTugasSaya || $search !== '' || $statusFilter !== 'all')
                            <a href="{{ route('laboran.antrean.index') }}"
                               dusk="reset-filter-antrean"
                               class="tu-btn tu-btn--ghost tu-btn--sm whitespace-nowrap">
                                <span>Reset</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            @if ($isTugasSaya)
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-red-200 dark:border-red-900/60 bg-red-50 dark:bg-red-950/30 px-5 sm:px-7 py-2.5 text-xs text-red-800 dark:text-red-300" dusk="banner-tugas-saya">
                    <p class="font-medium">
                        Filter aktif: hanya menampilkan tiket yang ditugaskan kepada Anda (<strong class="font-bold">{{ Auth::user()->displayName() }}</strong>).
                    </p>
                    <a href="{{ route('laboran.antrean.index', $toggleTugasSayaParams) }}" class="font-semibold text-racing-red dark:text-red-400 hover:underline">
                        Tampilkan Semua Antrean
                    </a>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm" dusk="table-antrean">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-800 tu-eyebrow !text-[10px] text-gray-400 dark:text-gray-500">
                            <th scope="col" class="px-5 sm:px-7 py-3 font-medium">Tiket &amp; Tanggal Uji</th>
                            <th scope="col" class="px-3 py-3 font-medium">Sampel &amp; Pemohon</th>
                            <th scope="col" class="px-3 py-3 font-medium">Instrumen &amp; Bentuk</th>
                            <th scope="col" class="px-3 py-3 font-medium">Status</th>
                            <th scope="col" class="px-3 py-3 font-medium">PIC Laboran</th>
                            <th scope="col" class="px-5 sm:px-7 py-3 font-medium text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($tiketList as $tiket)
                            <tr class="lu-row no-anim hover:bg-gray-50/60 dark:hover:bg-gray-800/40 transition-colors" dusk="row-antrean-{{ $tiket->nomor_tiket }}">
                                <td class="px-5 sm:px-7 py-4 align-top whitespace-nowrap">
                                    <a href="{{ route('pengajuan.show', $tiket->nomor_tiket) }}" class="tu-mono text-sm font-bold text-racing-red dark:text-red-400 hover:underline block">
                                        {{ $tiket->nomor_tiket }}
                                    </a>
                                    <p class="tu-mono text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                        {{ $tiket->tanggal_uji ? $tiket->tanggal_uji->format('d M Y') : '-' }}
                                    </p>
                                    <a href="{{ route('pengajuan.show', $tiket->nomor_tiket) }}#diskusi-heading"
                                       dusk="btn-diskusi-{{ $tiket->nomor_tiket }}"
                                       class="inline-flex items-center gap-1 text-[11px] font-semibold text-gray-600 dark:text-gray-400 hover:text-racing-red dark:hover:text-red-400 mt-1 transition-colors">
                                        <span>Diskusi Tiket</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </td>
                                <td class="px-3 py-4 align-top">
                                    <p class="font-semibold text-gray-950 dark:text-white">{{ $tiket->nama_sampel }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $tiket->nama_pemohon }} &middot; {{ $tiket->fakultas }}</p>
                                    @if ($tiket->jenis_sampel === 'digital' && $tiket->tautan_file_cloud)
                                        <a href="{{ $tiket->tautan_file_cloud }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1 text-xs font-semibold text-racing-red dark:text-red-400 hover:underline mt-1">
                                            <span>Buka Berkas Cloud</span>
                                            <span aria-hidden="true">&rarr;</span>
                                        </a>
                                    @endif
                                    @if ($tiket->hasSuratPengantar())
                                        <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs" dusk="antrean-surat-pengantar-{{ $tiket->nomor_tiket }}">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 font-medium border border-gray-200 dark:border-gray-700">
                                                Surat: {{ \Illuminate\Support\Str::limit($tiket->surat_pengantar_nama ?: basename((string) $tiket->surat_pengantar_path), 28) }}
                                            </span>
                                            <a href="{{ route('pengajuan.surat-pengantar.preview', $tiket->nomor_tiket) }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="font-semibold text-racing-red hover:underline">
                                                Pratinjau
                                            </a>
                                            <a href="{{ route('pengajuan.surat-pengantar.download', $tiket->nomor_tiket) }}"
                                               class="font-semibold text-gray-700 dark:text-gray-300 hover:underline">
                                                Unduh
                                            </a>
                                        </div>
                                    @else
                                        <p class="mt-1 text-[11px] text-gray-400 dark:text-gray-500">Tanpa surat pengantar</p>
                                    @endif
                                </td>
                                <td class="px-3 py-4 align-top">
                                    <p class="font-medium text-gray-900 dark:text-gray-100">{{ $tiket->instrumen }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $tiket->laboratorium }}</p>
                                    <div class="mt-1.5">
                                        @if ($tiket->jenis_sampel === 'digital')
                                            <span class="tu-chip tu-chip--mint">Berkas Digital</span>
                                        @else
                                            <span class="tu-chip tu-chip--cream">Spesimen Fisik</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-4 align-top whitespace-nowrap">
                                    @if ($tiket->status === \App\Models\TiketPengujian::STATUS_MENUNGGU)
                                        <span class="tu-chip tu-chip--cream">{{ $tiket->status }}</span>
                                    @elseif ($tiket->status === \App\Models\TiketPengujian::STATUS_DALAM_ANTREAN)
                                        <span class="tu-chip tu-chip--jasmine">{{ $tiket->status }}</span>
                                    @else
                                        <span class="tu-chip lu-chip--flame">{{ $tiket->status }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 align-top">
                                    @php
                                        $assignedPic = $tiket->laboranInCharge;
                                        $isAssignedToMe = $assignedPic && (int) $assignedPic->id === (int) Auth::id();
                                    @endphp
                                    <div class="space-y-2 min-w-[180px]">
                                        <div>
                                            @if ($assignedPic)
                                                <span dusk="pic-badge-{{ $tiket->nomor_tiket }}"
                                                      class="tu-chip {{ $isAssignedToMe ? 'tu-chip--mint' : 'tu-chip--cream' }}">
                                                    {{ $assignedPic->displayName() }}{{ $isAssignedToMe ? ' (Saya)' : '' }}
                                                </span>
                                            @else
                                                <span dusk="pic-badge-{{ $tiket->nomor_tiket }}" class="text-xs text-gray-500 dark:text-gray-400">
                                                    Belum ditugaskan
                                                </span>
                                            @endif
                                        </div>

                                        <form method="POST"
                                              action="{{ route('laboran.antrean.assign-pic', $tiket->nomor_tiket) }}"
                                              dusk="form-assign-pic-{{ $tiket->nomor_tiket }}"
                                              class="flex items-center gap-1.5">
                                            @csrf
                                            <input type="hidden" name="status" value="{{ $statusFilter }}">
                                            @if ($search !== '')
                                                <input type="hidden" name="q" value="{{ $search }}">
                                            @endif
                                            @if ($isTugasSaya)
                                                <input type="hidden" name="tugas_saya" value="1">
                                            @endif
                                            <label for="pic-{{ $tiket->nomor_tiket }}" class="sr-only">
                                                Pilih PIC Laboran untuk {{ $tiket->nomor_tiket }}
                                            </label>
                                            <select id="pic-{{ $tiket->nomor_tiket }}"
                                                    name="laboran_in_charge"
                                                    dusk="select-pic-{{ $tiket->nomor_tiket }}"
                                                    onchange="this.form.submit()"
                                                    class="tu-input !py-1.5 !px-2.5 !text-xs">
                                                <option value="">-- Belum Ditugaskan --</option>
                                                @foreach ($laboranList ?? collect() as $operator)
                                                    <option value="{{ $operator->id }}" {{ (int) $tiket->laboran_in_charge === (int) $operator->id ? 'selected' : '' }}>
                                                        {{ $operator->displayName() }}{{ (int) $operator->id === (int) Auth::id() ? ' (Saya)' : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <noscript>
                                                <button type="submit" class="tu-btn tu-btn--ghost tu-btn--sm !py-1 !px-2 !text-xs">Simpan</button>
                                            </noscript>
                                        </form>

                                        @if (!$isAssignedToMe)
                                            <form method="POST"
                                                  action="{{ route('laboran.antrean.assign-pic', $tiket->nomor_tiket) }}"
                                                  class="inline-block">
                                                @csrf
                                                <input type="hidden" name="status" value="{{ $statusFilter }}">
                                                @if ($search !== '')
                                                    <input type="hidden" name="q" value="{{ $search }}">
                                                @endif
                                                @if ($isTugasSaya)
                                                    <input type="hidden" name="tugas_saya" value="1">
                                                @endif
                                                <button type="submit"
                                                        dusk="btn-ambil-tugas-{{ $tiket->nomor_tiket }}"
                                                        class="tu-btn tu-btn--ghost tu-btn--sm !py-1 !px-2.5 !text-xs">
                                                    <span>Ambil Tugas</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 sm:px-7 py-3.5 align-top text-right whitespace-nowrap">
                                    @if ($tiket->status === \App\Models\TiketPengujian::STATUS_MENUNGGU)
                                        <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                            @if ($tiket->jenis_sampel === 'digital')
                                                <form method="POST" action="{{ route('laboran.antrean.verifikasi-digital', $tiket->nomor_tiket) }}" class="inline">
                                                    @csrf
                                                    <button type="submit" dusk="btn-verifikasi-digital-{{ $tiket->nomor_tiket }}" class="tu-btn tu-btn--sm">
                                                        <span>Verifikasi Berkas Digital</span>
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('laboran.antrean.terima-fisik', $tiket->nomor_tiket) }}" class="inline">
                                                    @csrf
                                                    <button type="submit" dusk="btn-terima-fisik-{{ $tiket->nomor_tiket }}" class="tu-btn tu-btn--sm">
                                                        <span>Terima Sampel</span>
                                                    </button>
                                                </form>
                                            @endif
                                            <button type="button"
                                                    dusk="btn-tolak-{{ $tiket->nomor_tiket }}"
                                                    data-reject-trigger
                                                    data-action="{{ route('laboran.antrean.tolak', $tiket->nomor_tiket) }}"
                                                    data-ticket="{{ $tiket->nomor_tiket }}"
                                                    data-sample="{{ $tiket->nama_sampel }}"
                                                    data-applicant="{{ $tiket->nama_pemohon }}"
                                                    data-instrument="{{ $tiket->instrumen }}"
                                                    class="tu-btn tu-btn--sm tu-btn--ghost !py-1.5 !px-3 text-xs text-racing-red dark:text-red-400 hover:border-racing-red hover:text-white">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                                </svg>
                                                <span>Tolak</span>
                                            </button>
                                        </div>
                                    @elseif ($tiket->status === \App\Models\TiketPengujian::STATUS_DALAM_ANTREAN)
                                        <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                            <form method="POST" action="{{ route('laboran.antrean.proses-mesin', $tiket->nomor_tiket) }}" class="inline">
                                                @csrf
                                                <button type="submit" dusk="btn-proses-mesin-{{ $tiket->nomor_tiket }}" class="tu-btn tu-btn--sm">
                                                    <span>Proses Mesin</span>
                                                    <span class="arr" aria-hidden="true">&rarr;</span>
                                                </button>
                                            </form>
                                            <button type="button"
                                                    dusk="btn-tolak-{{ $tiket->nomor_tiket }}"
                                                    data-reject-trigger
                                                    data-action="{{ route('laboran.antrean.tolak', $tiket->nomor_tiket) }}"
                                                    data-ticket="{{ $tiket->nomor_tiket }}"
                                                    data-sample="{{ $tiket->nama_sampel }}"
                                                    data-applicant="{{ $tiket->nama_pemohon }}"
                                                    data-instrument="{{ $tiket->instrumen }}"
                                                    class="tu-btn tu-btn--sm tu-btn--ghost !py-1.5 !px-3 text-xs text-racing-red dark:text-red-400 hover:border-racing-red hover:text-white">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                                </svg>
                                                <span>Tolak</span>
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-500 dark:text-gray-400">Tidak ada tindakan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                    @if ($isTugasSaya)
                                        <p class="font-medium text-gray-700 dark:text-gray-200">Belum ada tiket aktif yang ditugaskan kepada Anda.</p>
                                        <a href="{{ route('laboran.antrean.index', $toggleTugasSayaParams) }}" class="inline-block mt-2 text-xs font-semibold text-racing-red dark:text-red-400 hover:underline">
                                            Tampilkan Semua Antrean
                                        </a>
                                    @else
                                        Belum ada tiket dalam antrean.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

{{-- Modal Dialog — Penolakan Pengajuan Sampel (SPK-12) --}}
<div id="modal-tolak-sampel"
     dusk="modal-tolak-sampel"
     class="fixed inset-0 z-50 hidden bg-black/60 dark:bg-black/75 backdrop-blur-sm flex items-center justify-center p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modal-tolak-title">
    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg max-w-lg w-full overflow-hidden shadow-2xl"
         data-reject-dialog>
        <div class="flex items-start justify-between gap-4 px-6 py-4 border-b border-gray-200 dark:border-gray-800">
            <div>
                <h3 id="modal-tolak-title" class="text-base font-bold text-gray-950 dark:text-white">
                    Tolak Pengajuan Sampel
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Status tiket berubah menjadi Ditolak dan pemohon menerima notifikasi beserta alasannya.
                </p>
            </div>
            <button type="button"
                    dusk="btn-tutup-modal-tolak"
                    data-reject-close
                    class="tu-icon-btn !w-8 !h-8 shrink-0"
                    aria-label="Tutup modal penolakan">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="form-tolak-sampel" dusk="form-tolak-sampel" method="POST" action="">
            @csrf
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            @if ($search !== '')
                <input type="hidden" name="q" value="{{ $search }}">
            @endif
            @if ($isTugasSaya)
                <input type="hidden" name="tugas_saya" value="1">
            @endif
            <input type="hidden" id="rejected-ticket-ref" name="_rejected_ticket" value="{{ old('_rejected_ticket') }}">

            <div class="p-6 space-y-4">
                <div class="rounded-[3px] border border-red-200 dark:border-red-900/60 bg-red-50/60 dark:bg-red-950/30 px-3.5 py-2.5">
                    <p class="tu-eyebrow !text-[10px] text-racing-red dark:text-red-400">Tiket yang Akan Ditolak</p>
                    <p id="modal-tolak-tiket-info" class="text-sm font-bold text-gray-950 dark:text-white mt-0.5">
                        Nomor Tiket &middot; Nama Sampel
                    </p>
                    <p id="modal-tolak-pemohon-info" class="text-xs text-gray-600 dark:text-gray-300 mt-0.5">
                        Pemohon &middot; Instrumen
                    </p>
                </div>

                <div>
                    <p class="tu-label mb-1.5">Alasan Cepat (Opsional)</p>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button"
                                data-reject-preset="Wadah sampel rusak atau bocor saat diterima di meja laboratorium."
                                class="rounded border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950/60 px-2.5 py-1 text-[11px] font-medium text-gray-700 dark:text-gray-200 hover:border-racing-red hover:text-racing-red transition-colors">
                            Sampel rusak / bocor
                        </button>
                        <button type="button"
                                data-reject-preset="Tautan berkas sampel digital tidak dapat diakses atau masih terkunci privat."
                                class="rounded border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950/60 px-2.5 py-1 text-[11px] font-medium text-gray-700 dark:text-gray-200 hover:border-racing-red hover:text-racing-red transition-colors">
                            Tautan cloud terkunci
                        </button>
                        <button type="button"
                                data-reject-preset="Jenis atau volume sampel tidak sesuai dengan SOP instrumen laboratorium."
                                class="rounded border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-950/60 px-2.5 py-1 text-[11px] font-medium text-gray-700 dark:text-gray-200 hover:border-racing-red hover:text-racing-red transition-colors">
                            Tidak sesuai SOP
                        </button>
                    </div>
                </div>

                <div>
                    <label for="alasan_penolakan" class="tu-label">
                        Alasan Penolakan <span class="text-racing-red">*</span>
                    </label>
                    <textarea id="alasan_penolakan"
                              name="alasan_penolakan"
                              rows="4"
                              maxlength="1000"
                              required
                              dusk="input-alasan-penolakan"
                              placeholder="Tuliskan alasan penolakan secara spesifik agar pemohon dapat memahami kekurangan dan mengajukan ulang..."
                              class="tu-input @error('alasan_penolakan') is-invalid @enderror">{{ old('alasan_penolakan') }}</textarea>
                    <div class="mt-1.5 flex items-start justify-between gap-3">
                        <div class="text-xs">
                            @error('alasan_penolakan')
                                <p class="font-medium text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
                            @else
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                    Alasan ini akan tampil pada halaman pelacakan tiket pemohon dan catatan Audit Trail.
                                </p>
                            @enderror
                        </div>
                        <span id="alasan-char-count" class="tu-mono shrink-0 text-[11px] text-gray-400 dark:text-gray-500">0/1000</span>
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 bg-gray-50 dark:bg-gray-950/60 border-t border-gray-200 dark:border-gray-800 flex justify-end gap-2.5">
                <button type="button"
                        dusk="btn-batal-tolak"
                        data-reject-close
                        class="tu-btn tu-btn--ghost tu-btn--sm">
                    Batal
                </button>
                <button type="submit" dusk="btn-konfirmasi-tolak" class="tu-btn tu-btn--sm">
                    Konfirmasi Penolakan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        var modal = document.getElementById('modal-tolak-sampel');
        var form = document.getElementById('form-tolak-sampel');
        var tiketInfo = document.getElementById('modal-tolak-tiket-info');
        var pemohonInfo = document.getElementById('modal-tolak-pemohon-info');
        var ticketRef = document.getElementById('rejected-ticket-ref');
        var textarea = document.getElementById('alasan_penolakan');
        var charCount = document.getElementById('alasan-char-count');
        var lastTrigger = null;

        if (!modal || !form || !textarea) {
            return;
        }

        function syncCharCount() {
            if (charCount) {
                charCount.textContent = textarea.value.length + '/1000';
            }
        }

        function openRejectModal(trigger, preserveInput) {
            lastTrigger = trigger;
            form.action = trigger.getAttribute('data-action') || '';
            ticketRef.value = trigger.getAttribute('data-ticket') || '';
            tiketInfo.textContent = (trigger.getAttribute('data-ticket') || '-') + ' · ' + (trigger.getAttribute('data-sample') || '-');
            pemohonInfo.textContent = (trigger.getAttribute('data-applicant') || '-') + ' · ' + (trigger.getAttribute('data-instrument') || '-');

            if (!preserveInput) {
                textarea.value = '';
            }
            textarea.setCustomValidity('');
            syncCharCount();

            modal.classList.remove('hidden');
            setTimeout(function () {
                textarea.focus();
            }, 40);
        }

        function closeRejectModal() {
            modal.classList.add('hidden');
            if (lastTrigger && typeof lastTrigger.focus === 'function') {
                lastTrigger.focus();
            }
        }

        document.querySelectorAll('[data-reject-trigger]').forEach(function (button) {
            button.addEventListener('click', function () {
                openRejectModal(button, false);
            });
        });

        document.querySelectorAll('[data-reject-close]').forEach(function (button) {
            button.addEventListener('click', closeRejectModal);
        });

        document.querySelectorAll('[data-reject-preset]').forEach(function (button) {
            button.addEventListener('click', function () {
                textarea.value = button.getAttribute('data-reject-preset') || '';
                textarea.setCustomValidity('');
                syncCharCount();
                textarea.focus();
            });
        });

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeRejectModal();
            }
        });

        textarea.addEventListener('input', function () {
            textarea.setCustomValidity('');
            syncCharCount();
        });

        form.addEventListener('submit', function (event) {
            if (textarea.value.trim() === '') {
                event.preventDefault();
                textarea.setCustomValidity('Alasan penolakan wajib diisi.');
                textarea.reportValidity();
                textarea.focus();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeRejectModal();
            }
        });

        @if ($errors->has('alasan_penolakan') && old('_rejected_ticket'))
            var failedTrigger = document.querySelector('[data-reject-trigger][data-ticket="{{ addslashes(old('_rejected_ticket')) }}"]');
            if (failedTrigger) {
                openRejectModal(failedTrigger, true);
            }
        @endif

        var scanForm = document.getElementById('form-quick-scan');
        var scanInput = document.getElementById('quick-scan-input');

        if (scanForm && scanInput) {
            scanForm.addEventListener('submit', function (event) {
                var cleaned = scanInput.value.trim();
                scanInput.value = cleaned;
                if (cleaned === '') {
                    event.preventDefault();
                    scanInput.focus();
                }
            });

            scanInput.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    var cleaned = scanInput.value.trim();
                    scanInput.value = cleaned;
                    if (cleaned === '') {
                        event.preventDefault();
                        return;
                    }
                    event.preventDefault();
                    scanForm.submit();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === '/' && modal.classList.contains('hidden')) {
                    var tag = event.target && event.target.tagName ? event.target.tagName.toLowerCase() : '';
                    if (tag !== 'input' && tag !== 'textarea' && tag !== 'select') {
                        event.preventDefault();
                        scanInput.focus();
                        scanInput.select();
                    }
                }
            });
        }
    })();
</script>
@endsection
