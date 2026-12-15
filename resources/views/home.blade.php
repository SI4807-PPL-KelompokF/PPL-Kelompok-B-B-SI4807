
@extends('layouts.app')

@section('content')
@php
    $currentUser = Auth::user();
    $isKtmValidated = $currentUser && $currentUser->isValidasiKtm();
    $isKtmRejected = $currentUser && $currentUser->isKtmDitolak();
    $ditolakCount = $metrics['ditolak'] ?? 0;

    $activeStatus = $activeStatus ?? 'semua';
    $search = $search ?? '';

    $tabs = [
        'semua' => 'Semua',
        'menunggu' => 'Menunggu',
        'antrean' => 'Antrean',
        'sedang_diuji' => 'Sedang Diuji',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];
@endphp

<div class="relative overflow-hidden">
    <x-bg-pattern uid="home-pat" />

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-10">

        <!-- Header -->
        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-8">
            <div class="tu-reveal">
                <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-gray-950 dark:text-white leading-[1.05]">
                    Dashboard Layanan Pengujian
                </h1>

                <p class="mt-4 max-w-xl text-sm sm:text-base leading-relaxed text-gray-600 dark:text-gray-400">
                    Selamat datang kembali,
                    <span class="font-semibold text-gray-950 dark:text-white">{{ $currentUser->displayName() }}</span>.
                    Kelola pengujian laboratorium Anda di sini.
                </p>
            </div>

            <div class="tu-reveal [--d:120ms] flex flex-wrap items-center gap-3">
                @if (Route::has('profil.show'))
                    <a href="{{ route('profil.show') }}" dusk="btn-profil-ktm" class="tu-btn tu-btn--ghost tu-btn--sm">
                        <span>Profil &amp; Validasi KTM</span>
                    </a>
                @endif

                <a href="{{ route('pengajuan.create') }}" dusk="btn-tambah-pengajuan-baru" class="tu-btn">
                    <span aria-hidden="true">+</span>
                    <span>Buat Pengajuan Sampel Baru</span>
                </a>
            </div>
        </div>

        @if (Auth::user()->is_suspended)
            <div class="rounded-xl border border-red-300 bg-red-50 p-4 sm:p-5 flex items-start gap-4 text-red-900 shadow-sm"
                 dusk="suspended-banner" role="alert">
                <div class="rounded-full bg-red-100 p-2 text-red-600 shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>

                <div class="flex-1">
                    <h3 class="text-base font-bold text-red-800">
                        Akun Anda Sedang Ditangguhkan (Suspended)
                    </h3>

                    <p class="mt-1 text-sm text-red-700 leading-relaxed">
                        Akses pembuatan pengajuan laboratorium dinonaktifkan sementara oleh Laboran dengan alasan:
                        <strong class="font-semibold text-red-900">
                            {{ Auth::user()->alasan_suspend ?: 'Pelanggaran tata tertib / SOP laboratorium.' }}
                        </strong>
                    </p>

                    <p class="mt-2 text-xs text-red-600">
                        Silakan hubungi staf Laboran atau bagian operasional laboratorium kampus untuk informasi lebih lanjut mengenai pemulihan akun.
                    </p>
                </div>
            </div>
        @endif

        @if ($errors->has('suspended'))
            <div class="rounded-xl border border-red-300 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-sm" role="alert">
                {{ $errors->first('suspended') }}
            </div>
        @endif

        @if (session('status'))
            <div class="tu-alert" role="alert">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="tu-alert tu-alert--danger" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        @if ($currentUser && !$isKtmValidated && Route::has('profil.show'))
            <div class="tu-alert {{ $isKtmRejected ? 'tu-alert--danger' : 'tu-alert--warning' }} flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
                 dusk="banner-status-ktm-home" role="status">
                <div>
                    @if ($isKtmRejected)
                        <p class="font-semibold">Validasi KTM Anda ditolak oleh Laboran.</p>
                        <p class="text-xs opacity-90 mt-0.5">
                            Silakan perbarui profil akademik dan unggah ulang foto KTM yang terbaca jelas.
                        </p>
                    @elseif (!$currentUser->isProfilLengkap() || empty($currentUser->foto_identitas))
                        <p class="font-semibold">Profil akademik &amp; identitas KTM Anda belum lengkap.</p>
                        <p class="text-xs opacity-90 mt-0.5">
                            Lengkapi NIM/NIP, Fakultas, Prodi, dan foto KTM agar data terisi otomatis saat pengajuan.
                        </p>
                    @else
                        <p class="font-semibold">Berkas KTM Anda sedang menunggu verifikasi Laboran.</p>
                        <p class="text-xs opacity-90 mt-0.5">
                            Anda dapat memantau status validasi identitas pada halaman Profil &amp; KTM.
                        </p>
                    @endif
                </div>

                <a href="{{ route('profil.show') }}" class="tu-btn tu-btn--sm shrink-0 self-start sm:self-center">
                    <span>Kelola Profil &amp; KTM</span>
                </a>
            </div>
        @endif

        <!-- Metric strip -->
        <section aria-label="Ringkasan pengajuan">
            <div class="grid grid-cols-2 lg:grid-cols-4 border-y border-gray-200 dark:border-gray-700 bg-white/70 dark:bg-gray-900/70">

                <div class="tu-metric tu-reveal px-5 sm:px-7 py-8 border-r border-b lg:border-b-0 border-gray-200 dark:border-gray-700 [--c:#111827]">
                    <span class="tu-tick"></span>
                    <p class="tu-eyebrow mt-5 text-gray-500 dark:text-gray-400">Total Pengajuan</p>

                    <p class="mt-2 text-5xl font-extrabold tracking-tight text-gray-950 dark:text-white tabular-nums">
                        <span data-count="{{ $metrics['total'] ?? 0 }}">{{ $metrics['total'] ?? 0 }}</span>
                    </p>

                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                        Seluruh riwayat sampel

                        @if ($ditolakCount > 0)
                            &middot;
                            <span class="font-semibold text-racing-red dark:text-red-400" dusk="metric-ditolak-count">
                                {{ $ditolakCount }} ditolak
                            </span>
                        @endif
                    </p>
                </div>

                <div class="tu-metric tu-reveal px-5 sm:px-7 py-8 border-b lg:border-b-0 lg:border-r border-gray-200 dark:border-gray-700 [--c:#F7D488] [--d:80ms]">
                    <span class="tu-tick"></span>
                    <p class="tu-eyebrow mt-5 text-amber-800 dark:text-amber-400">Menunggu &amp; Antrean</p>

                    <p class="mt-2 text-5xl font-extrabold tracking-tight text-gray-950 dark:text-white tabular-nums">
                        <span data-count="{{ $metrics['menunggu'] ?? 0 }}">{{ $metrics['menunggu'] ?? 0 }}</span>
                    </p>

                    <p class="mt-2 text-xs text-amber-700 dark:text-amber-400">
                        Verifikasi &amp; antrean laboran
                    </p>
                </div>

                <div class="tu-metric tu-reveal px-5 sm:px-7 py-8 border-r border-gray-200 dark:border-gray-700 [--c:#F26A2D] [--d:160ms]">
                    <span class="tu-tick"></span>
                    <p class="tu-eyebrow mt-5 text-tiger-flame">Sedang Diuji</p>

                    <p class="mt-2 text-5xl font-extrabold tracking-tight text-gray-950 dark:text-white tabular-nums">
                        <span data-count="{{ $metrics['sedang_diuji'] ?? 0 }}">{{ $metrics['sedang_diuji'] ?? 0 }}</span>
                    </p>

                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                        Proses instrumen lab
                    </p>
                </div>

                <div class="tu-metric tu-reveal px-5 sm:px-7 py-8 [--c:#34d399] [--d:240ms]">
                    <span class="tu-tick"></span>
                    <p class="tu-eyebrow mt-5 text-emerald-800 dark:text-emerald-400">Hasil Selesai</p>

                    <p class="mt-2 text-5xl font-extrabold tracking-tight text-gray-950 dark:text-white tabular-nums">
                        <span data-count="{{ $metrics['selesai'] ?? 0 }}">{{ $metrics['selesai'] ?? 0 }}</span>
                    </p>

                    <p class="mt-2 text-xs text-emerald-700 dark:text-emerald-400">
                        LHU siap diunduh
                    </p>
                </div>
            </div>
        </section>

        <!-- Samples table -->
        <section class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 tu-reveal"
                 aria-labelledby="sample-heading">

            <!-- Table Header, Search, and Filter -->
            <div class="border-b border-gray-200 dark:border-gray-700 px-5 sm:px-7 py-5 space-y-5">

                <div>
                    <h2 id="sample-heading" class="text-base font-bold tracking-tight text-gray-950 dark:text-white">
                        Daftar Pengujian Sampel
                    </h2>

                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Pantau dan cari riwayat pengajuan pengujian laboratorium Anda.
                    </p>
                </div>

                <!-- Search Form -->
                <form action="{{ route('home') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
                    <input type="hidden" name="status" value="{{ $activeStatus }}">

                    <div class="flex-1">
                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Cari nomor tiket, nama sampel, atau instrumen..."
                            dusk="input-search-tiket"
                            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-white placeholder-gray-400 px-4 py-2.5 text-sm focus:ring-2 focus:ring-red-500 focus:border-red-500"
                        >
                    </div>

                    <button
                        type="submit"
                        dusk="btn-search-tiket"
                        class="tu-btn tu-btn--sm justify-center"
                    >
                        Cari Pengajuan
                    </button>

                    @if ($search !== '')
                        <a
                            href="{{ route('home', ['status' => $activeStatus]) }}"
                            class="tu-btn tu-btn--ghost tu-btn--sm justify-center"
                        >
                            Reset
                        </a>
                    @endif
                </form>

                <!-- Status Filter Tabs -->
                <div class="flex gap-2 overflow-x-auto pb-1"
                     role="group"
                     aria-label="Filter status pengajuan">

                    @foreach ($tabs as $key => $label)
                        <a
                            href="{{ route('home', array_filter([
                                'status' => $key,
                                'q' => $search,
                            ], fn ($value) => $value !== null && $value !== '')) }}"
                            dusk="filter-status-{{ $key }}"
                            @if ($activeStatus === $key) aria-current="page" @endif
                            class="whitespace-nowrap rounded-lg border px-4 py-2 text-xs font-semibold transition
                                {{ $activeStatus === $key
                                    ? 'bg-red-700 border-red-700 text-white'
                                    : 'bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:border-red-500 hover:text-red-600 dark:hover:text-red-400' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Ticket Data -->
            @if (isset($tiketSaya) && $tiketSaya->isNotEmpty())

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm" dusk="pemohon-ticket-table">

                        <thead>
                            <tr class="border-b border-gray-100 dark:border-gray-700 tu-eyebrow !text-[10px] text-gray-400">
                                <th scope="col" class="px-5 sm:px-7 py-3 font-medium">
                                    ID Sampel &amp; Linimasa
                                </th>

                                <th scope="col" class="px-3 py-3 font-medium">
                                    Instrumen &amp; Sampel
                                </th>

                                <th scope="col" class="px-3 py-3 font-medium">
                                    Status Pengujian
                                </th>

                                <th scope="col" class="px-5 sm:px-7 py-3 text-right font-medium">
                                    Aksi Dokumen
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">

                            @foreach ($tiketSaya as $tiket)
                                <tr class="lu-row no-anim" dusk="row-tiket-{{ $tiket->nomor_tiket }}">

                                    <td class="px-5 sm:px-7 py-4 align-top whitespace-nowrap">
                                        <a
                                            href="{{ route('pengajuan.show', $tiket->nomor_tiket) }}"
                                            dusk="link-linimasa-{{ $tiket->nomor_tiket }}"
                                            class="tu-mono text-sm font-bold text-racing-red hover:underline block"
                                        >
                                            {{ $tiket->nomor_tiket }}
                                        </a>

                                        <a
                                            href="{{ route('pengajuan.show', $tiket->nomor_tiket) }}"
                                            class="inline-flex items-center gap-1 text-[11px] text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white mt-0.5"
                                        >
                                            <span>Visual Timeline</span>
                                            <span aria-hidden="true">&rarr;</span>
                                        </a>
                                    </td>

                                    <td class="px-3 py-4 align-top">
                                        <p class="font-semibold text-gray-950 dark:text-white">
                                            {{ $tiket->instrumen }}
                                        </p>

                                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                            {{ $tiket->nama_sampel }} &middot; {{ $tiket->laboratorium }}
                                        </p>

                                        @if ($tiket->relationLoaded('mesinLab') && $tiket->mesinLab)
                                            <p class="mt-0.5 text-xs text-gray-400 dark:text-gray-500">
                                                Mesin: {{ $tiket->mesinLab->nama_mesin }}
                                            </p>
                                        @endif
                                    </td>

                                    <td class="px-3 py-4 align-top">
                                        @if ($tiket->status === 'Selesai')
                                            <span class="tu-chip tu-chip--mint whitespace-nowrap">
                                                Selesai
                                            </span>

                                        @elseif ($tiket->status === 'Sedang Diuji')
                                            <span class="tu-chip lu-chip--flame whitespace-nowrap">
                                                Sedang Diuji
                                            </span>

                                        @elseif ($tiket->status === 'Dalam Antrean')
                                            <span class="tu-chip tu-chip--jasmine whitespace-nowrap">
                                                Dalam Antrean
                                            </span>

                                        @elseif ($tiket->status === 'Ditolak')
                                            <span class="tu-chip whitespace-nowrap bg-red-100 dark:bg-red-950/60 text-red-800 dark:text-red-300 border-red-200 dark:border-red-800/60">
                                                Ditolak
                                            </span>

                                            <div
                                                dusk="alasan-penolakan-{{ $tiket->nomor_tiket }}"
                                                class="mt-2.5 max-w-sm rounded-[3px] border border-red-200 dark:border-red-900/60 bg-red-50/60 dark:bg-red-950/30 px-3 py-2"
                                            >
                                                <div class="flex items-start gap-2">
                                                    <svg class="w-3.5 h-3.5 text-racing-red dark:text-red-400 shrink-0 mt-0.5"
                                                         fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                         aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                                    </svg>

                                                    <div class="min-w-0 flex-1 space-y-1">
                                                        <p class="tu-eyebrow !text-[10px] text-racing-red dark:text-red-400">
                                                            Alasan Penolakan
                                                        </p>

                                                        <p class="text-xs leading-relaxed text-red-950 dark:text-gray-200 break-words">
                                                            {{ $tiket->alasan_penolakan ?: 'Pengajuan tidak memenuhi ketentuan SOP laboratorium.' }}
                                                        </p>

                                                        @if ($tiket->rejected_at)
                                                            <p class="tu-mono text-[11px] text-red-700 dark:text-red-300">
                                                                Ditolak {{ $tiket->rejected_at->format('d M Y, H:i') }} WIB
                                                            </p>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>

                                        @elseif ($tiket->isDibatalkan())
                                            <span
                                                dusk="badge-status-dibatalkan-{{ $tiket->nomor_tiket }}"
                                                class="tu-chip whitespace-nowrap bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 border-gray-300 dark:border-gray-700"
                                            >
                                                Dibatalkan
                                            </span>

                                        @else
                                            <span class="tu-chip tu-chip--cream whitespace-nowrap">
                                                Menunggu Verifikasi
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-5 sm:px-7 py-3 align-top text-right whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-2">

                                            <a
                                                href="{{ route('pengajuan.resi.download', $tiket->nomor_tiket) }}"
                                                dusk="download-resi-{{ $tiket->nomor_tiket }}"
                                                title="Unduh Resi E-Ticket Barcode"
                                                class="tu-btn tu-btn--sm tu-btn--ghost !py-1 !px-2.5 text-xs"
                                            >
                                                <span>Resi PDF</span>
                                            </a>

                                            @if ($tiket->canDownloadHasil())
                                                <a
                                                    href="{{ route('pemohon.pengujian.download', $tiket->nomor_tiket) }}"
                                                    dusk="download-lhu-{{ $tiket->nomor_tiket }}"
                                                    class="tu-btn tu-btn--sm !py-1 !px-2.5 text-xs bg-emerald-600 hover:bg-emerald-700 text-white border-emerald-600"
                                                >
                                                    <span>Unduh LHU</span>
                                                </a>
                                            @else
                                                <button
                                                    type="button"
                                                    disabled
                                                    aria-disabled="true"
                                                    dusk="download-lhu-disabled-{{ $tiket->nomor_tiket }}"
                                                    title="Dokumen LHU hanya dapat diunduh setelah status pengajuan Selesai"
                                                    class="tu-btn tu-btn--sm tu-btn--ghost !py-1 !px-2.5 text-xs opacity-50 cursor-not-allowed"
                                                >
                                                    <span>Unduh LHU</span>
                                                </button>
                                            @endif

                                        </div>
                                    </td>
                                </tr>
                            @endforeach

                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                @if (method_exists($tiketSaya, 'links'))
                    <div class="border-t border-gray-200 dark:border-gray-700 px-5 sm:px-7 py-5">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Menampilkan
                                <span class="font-semibold text-gray-900 dark:text-white">{{ $tiketSaya->firstItem() ?? 0 }}</span>
                                sampai
                                <span class="font-semibold text-gray-900 dark:text-white">{{ $tiketSaya->lastItem() ?? 0 }}</span>
                                dari
                                <span class="font-semibold text-gray-900 dark:text-white">{{ $tiketSaya->total() }}</span>
                                pengajuan
                            </p>

                            <div class="pagination-wrapper">
                                {{ $tiketSaya->onEachSide(1)->links() }}
                            </div>
                        </div>
                    </div>
                @endif

            @else

                <!-- Empty State -->
                @if (($metrics['total'] ?? 0) > 0)
                    <div class="px-6 py-16 text-center">
                        <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                 aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                      d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>

                        <h3 class="mt-5 text-base font-bold text-gray-950 dark:text-white">
                            Tidak ada pengajuan yang cocok
                        </h3>

                        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                            Tidak ditemukan pengajuan berdasarkan status atau kata kunci pencarian tersebut.
                        </p>

                        <a
                            href="{{ route('home') }}"
                            class="tu-btn tu-btn--ghost tu-btn--sm mt-6"
                        >
                            Reset Filter dan Pencarian
                        </a>
                    </div>

                @else
                    <div class="relative">
                        <!-- Ghost table -->
                        <div class="hidden sm:grid grid-cols-12 gap-4 px-7 py-3 border-b border-gray-100 dark:border-gray-700 tu-eyebrow !text-[10px] text-gray-400"
                             aria-hidden="true">
                            <span class="col-span-3">ID Sampel</span>
                            <span class="col-span-4">Instrumen</span>
                            <span class="col-span-3">Status</span>
                            <span class="col-span-2 text-right">Estimasi</span>
                        </div>

                        <div class="px-5 sm:px-7" aria-hidden="true">
                            <div class="grid grid-cols-12 items-center gap-4 border-b border-gray-100 dark:border-gray-700 py-5 opacity-90">
                                <span class="tu-skel col-span-5 sm:col-span-3 h-3"></span>
                                <span class="tu-skel hidden sm:block col-span-4 h-3"></span>
                                <span class="tu-skel col-span-4 sm:col-span-3 h-5"></span>
                                <span class="tu-skel col-span-3 sm:col-span-2 h-3"></span>
                            </div>

                            <div class="grid grid-cols-12 items-center gap-4 border-b border-gray-100 dark:border-gray-700 py-5 opacity-60">
                                <span class="tu-skel col-span-5 sm:col-span-3 h-3"></span>
                                <span class="tu-skel hidden sm:block col-span-4 h-3"></span>
                                <span class="tu-skel col-span-4 sm:col-span-3 h-5"></span>
                                <span class="tu-skel col-span-3 sm:col-span-2 h-3"></span>
                            </div>

                            <div class="grid grid-cols-12 items-center gap-4 py-5 opacity-30">
                                <span class="tu-skel col-span-5 sm:col-span-3 h-3"></span>
                                <span class="tu-skel hidden sm:block col-span-4 h-3"></span>
                                <span class="tu-skel col-span-4 sm:col-span-3 h-5"></span>
                                <span class="tu-skel col-span-3 sm:col-span-2 h-3"></span>
                            </div>
                        </div>

                        <!-- Empty state -->
                        <div class="tu-empty-fade absolute inset-0 flex flex-col items-center justify-end px-6 pb-10 text-center">
                            <div class="relative grid h-14 w-14 place-items-center overflow-hidden border border-dashed border-gray-400 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-500 dark:text-gray-400">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                     aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                          d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                                </svg>

                                <span class="tu-scan-line absolute inset-x-0 h-px bg-racing-red"></span>
                            </div>

                            <p class="mt-5 text-sm font-semibold text-gray-950 dark:text-white">
                                Belum ada pengujian sampel aktif
                            </p>

                            <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-gray-500 dark:text-gray-400">
                                Klik tombol pengajuan sampel baru untuk memulai proses pengujian laboratorium Anda.
                            </p>

                            <a href="{{ url('/#alur') }}" class="tu-btn tu-btn--ghost tu-btn--sm mt-6">
                                <span>Pelajari Prosedur Pengujian &amp; Persyaratan Dokumen</span>
                                <span class="arr" aria-hidden="true">&rarr;</span>
                            </a>
                        </div>

                        <div class="h-72 sm:h-64" aria-hidden="true"></div>
                    </div>
                @endif
            @endif
        </section>
    </div>
</div>
@endsection
