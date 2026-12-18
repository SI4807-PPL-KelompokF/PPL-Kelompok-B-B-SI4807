@extends('layouts.app')

@section('content')
<div class="relative overflow-hidden" id="laboran-suspend-root">
    <x-bg-pattern uid="laboran-suspend-pat" />
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-10">
        <!-- Header -->
        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
            <div class="tu-reveal max-w-2xl">
                <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-gray-950 dark:text-white leading-[1.05]">
                    Kelola Sanksi &amp; Suspend
                </h1>
                <p class="mt-4 text-sm sm:text-base leading-relaxed text-gray-600 dark:text-gray-300">
                    Catat pelanggaran aturan laboratorium (seperti <span class="font-semibold text-gray-950 dark:text-white">no-show / ghosting 3x24 jam</span>) dan tangguhkan sementara akses pengajuan Pemohon.
                </p>
            </div>
            <div class="tu-reveal [--d:100ms] flex flex-wrap items-center gap-3">
                @if (Route::has('laboran.antrean.index'))
                    <a href="{{ route('laboran.antrean.index') }}" class="tu-btn tu-btn--sm tu-btn--ghost">
                        <span>Antrean Fisik</span>
                        <span class="arr" aria-hidden="true">&rarr;</span>
                    </a>
                @endif
            </div>
        </div>

        @if (session('status') || session('success'))
            <div class="tu-alert" dusk="suspend-status-alert" role="alert">
                {{ session('status') ?? session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="tu-alert tu-alert--danger" dusk="suspend-error-banner" role="alert">
                <ul class="list-disc pl-4 space-y-0.5 text-xs">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $totalPemohon = $totalAktif + $totalDitangguhkan;
        @endphp

        <!-- Metric strip -->
        <section aria-label="Ringkasan status akun pemohon">
            <div class="grid grid-cols-1 sm:grid-cols-3 border-y border-gray-200 dark:border-gray-800 bg-white/70 dark:bg-gray-900/70">
                <div dusk="metric-total" class="tu-metric tu-reveal px-5 sm:px-7 py-7 border-b sm:border-b-0 sm:border-r border-gray-200 dark:border-gray-800 [--c:#111827] dark:[--c:#f9fafb]">
                    <span class="tu-tick"></span>
                    <p class="mt-5 text-xs sm:text-sm font-semibold text-gray-600 dark:text-gray-300">Total Pemohon</p>
                    <p class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight text-gray-950 dark:text-white tabular-nums" data-count="{{ $totalPemohon }}">{{ $totalPemohon }}</p>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Seluruh akun pemohon terdaftar</p>
                </div>
                <div dusk="metric-aktif" class="tu-metric tu-reveal px-5 sm:px-7 py-7 border-b sm:border-b-0 sm:border-r border-gray-200 dark:border-gray-800 [--c:#34d399] [--d:80ms]">
                    <span class="tu-tick"></span>
                    <p class="mt-5 text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-300">Pemohon Aktif</p>
                    <p class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight text-gray-950 dark:text-white tabular-nums" data-count="{{ $totalAktif }}">{{ $totalAktif }}</p>
                    <p class="mt-2 text-xs text-emerald-700 dark:text-emerald-400">Memiliki akses pengajuan normal</p>
                </div>
                <div dusk="metric-ditangguhkan" class="tu-metric tu-reveal px-5 sm:px-7 py-7 [--c:#ED1E28] [--d:160ms]">
                    <span class="tu-tick"></span>
                    <p class="mt-5 text-xs sm:text-sm font-semibold text-racing-red dark:text-red-400">Akun Ditangguhkan</p>
                    <p class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight text-gray-950 dark:text-white tabular-nums" data-count="{{ $totalDitangguhkan }}">{{ $totalDitangguhkan }}</p>
                    <p class="mt-2 text-xs text-red-600 dark:text-red-300">Akses pengajuan diblokir sementara</p>
                </div>
            </div>
        </section>

        <!-- Daftar Pemohon & Status Akses -->
        <section class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 tu-reveal" aria-labelledby="suspend-heading">
            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 border-b border-gray-200 dark:border-gray-800 px-5 sm:px-7 pt-5">
                <div class="pb-1 lg:pb-4">
                    <h2 id="suspend-heading" class="text-base font-bold tracking-tight text-gray-950 dark:text-white">Daftar Akun Pemohon &amp; Status Akses</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kelola penangguhan (suspend) dan pencabutan sanksi akun Pemohon.</p>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between lg:justify-end gap-4 lg:gap-6">
                    <div class="flex overflow-x-auto no-scrollbar" role="tablist" aria-label="Filter status pemohon">
                        <a href="{{ route('laboran.suspend.index', ['status' => 'semua', 'search' => $search]) }}"
                           role="tab"
                           aria-selected="{{ $statusFilter === 'semua' ? 'true' : 'false' }}"
                           dusk="tab-semua"
                           class="tu-tab">
                            Semua <span class="tu-mono text-xs text-gray-400 dark:text-gray-500">({{ $totalPemohon }})</span>
                        </a>
                        <a href="{{ route('laboran.suspend.index', ['status' => 'aktif', 'search' => $search]) }}"
                           role="tab"
                           aria-selected="{{ $statusFilter === 'aktif' ? 'true' : 'false' }}"
                           dusk="tab-aktif"
                           class="tu-tab">
                            Aktif <span class="tu-mono text-xs text-gray-400 dark:text-gray-500">({{ $totalAktif }})</span>
                        </a>
                        <a href="{{ route('laboran.suspend.index', ['status' => 'ditangguhkan', 'search' => $search]) }}"
                           role="tab"
                           aria-selected="{{ $statusFilter === 'ditangguhkan' ? 'true' : 'false' }}"
                           dusk="tab-ditangguhkan"
                           class="tu-tab">
                            Ditangguhkan <span class="tu-mono text-xs text-gray-400 dark:text-gray-500">({{ $totalDitangguhkan }})</span>
                        </a>
                    </div>

                    <form method="GET" action="{{ route('laboran.suspend.index') }}" class="relative pb-3 sm:w-64 flex items-center gap-2">
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                        <div class="relative flex-1">
                            <svg class="pointer-events-none absolute left-3 top-[11px] h-4 w-4 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/>
                            </svg>
                            <label for="suspend-search" class="sr-only">Cari pemohon</label>
                            <input id="suspend-search" name="search" value="{{ $search }}" dusk="input-search" type="search" class="tu-input !py-2 !pl-9 !text-sm" placeholder="Cari nama, NIM, email" autocomplete="off">
                        </div>
                        @if ($search || $statusFilter !== 'semua')
                            <a href="{{ route('laboran.suspend.index') }}" class="text-xs font-semibold text-gray-500 dark:text-gray-400 hover:text-racing-red dark:hover:text-red-400 shrink-0 transition-colors">
                                Reset
                            </a>
                        @endif
                    </form>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm" dusk="table-suspend">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-800 tu-eyebrow !text-[10px] text-gray-400 dark:text-gray-500">
                            <th scope="col" class="px-5 sm:px-7 py-3 font-medium w-12">No</th>
                            <th scope="col" class="px-3 py-3 font-medium">Pemohon &amp; Nomor Induk</th>
                            <th scope="col" class="hidden md:table-cell px-3 py-3 font-medium">Fakultas &amp; Prodi</th>
                            <th scope="col" class="px-3 py-3 font-medium">Status Akun</th>
                            <th scope="col" class="px-3 py-3 font-medium">Alasan Pelanggaran / Suspend</th>
                            <th scope="col" class="px-5 sm:px-7 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($pemohonList as $p)
                            <tr class="lu-row no-anim hover:bg-gray-50/60 dark:hover:bg-gray-800/40 transition-colors" dusk="row-pemohon-{{ $p->id }}">
                                <td class="px-5 sm:px-7 py-4 align-top whitespace-nowrap">
                                    <span class="tu-mono text-xs text-gray-500 dark:text-gray-400">{{ $pemohonList->firstItem() + $loop->index }}</span>
                                </td>
                                <td class="px-3 py-4 align-top">
                                    <p class="font-semibold text-gray-950 dark:text-white">{{ $p->nama_lengkap ?: $p->name }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                        @if ($p->nomor_induk)
                                            <span class="tu-mono font-medium text-gray-700 dark:text-gray-300">{{ $p->nomor_induk }}</span>
                                        @else
                                            <span class="italic text-gray-400 dark:text-gray-500">NIM belum diisi</span>
                                        @endif
                                        &middot; {{ $p->email }}
                                    </p>
                                    <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-0.5 md:hidden">
                                        {{ $p->fakultas->nama_fakultas ?? $p->fakultas_id ?? '-' }} &middot; {{ $p->prodi->nama_prodi ?? $p->prodi_id ?? '-' }}
                                    </p>
                                </td>
                                <td class="hidden md:table-cell px-3 py-4 align-top">
                                    <p class="font-medium text-gray-900 dark:text-gray-100 text-xs">{{ $p->fakultas->nama_fakultas ?? $p->fakultas_id ?? '-' }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $p->prodi->nama_prodi ?? $p->prodi_id ?? '-' }}</p>
                                </td>
                                <td class="px-3 py-4 align-top whitespace-nowrap" dusk="status-badge-{{ $p->id }}">
                                    @if ($p->is_suspended)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-red-100 dark:bg-red-950/60 text-red-800 dark:text-red-300 border border-red-200 dark:border-red-800/60">
                                            Ditangguhkan
                                        </span>
                                    @else
                                        <span class="tu-chip tu-chip--mint">Aktif</span>
                                    @endif
                                </td>
                                <td class="px-3 py-4 align-top">
                                    @if ($p->is_suspended && !empty($p->alasan_suspend))
                                        <p class="text-xs text-gray-800 dark:text-gray-200 leading-relaxed max-w-xs border-l-2 border-racing-red pl-2.5 py-0.5">
                                            {{ $p->alasan_suspend }}
                                        </p>
                                    @else
                                        <span class="text-xs text-gray-400 dark:text-gray-500">&ndash;</span>
                                    @endif
                                </td>
                                <td class="px-5 sm:px-7 py-4 align-top text-right whitespace-nowrap">
                                    @if ($p->is_suspended)
                                        <form method="POST" action="{{ route('laboran.suspend.unsuspend', $p->id) }}" class="inline"
                                              onsubmit="return confirm('Apakah Anda yakin ingin mencabut penangguhan akun {{ addslashes($p->nama_lengkap ?: $p->name) }}?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" dusk="btn-unsuspend-{{ $p->id }}"
                                                    class="px-2.5 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white rounded-[3px] text-xs font-semibold transition-colors inline-flex items-center gap-1.5">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                </svg>
                                                <span>Cabut Suspend</span>
                                            </button>
                                        </form>
                                    @else
                                        <button type="button"
                                                dusk="btn-suspend-{{ $p->id }}"
                                                onclick="openSuspendModal('{{ $p->id }}', '{{ addslashes($p->nama_lengkap ?: $p->name) }}', '{{ addslashes($p->nomor_induk ?: '-') }}')"
                                                class="tu-btn tu-btn--sm tu-btn--ghost !py-1.5 !px-3 text-xs text-racing-red dark:text-red-400 hover:border-racing-red hover:text-white">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                            </svg>
                                            <span>Tangguhkan (Suspend)</span>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400 text-sm">
                                    Tidak ada data akun pemohon yang sesuai dengan filter atau kata kunci pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-5 sm:px-7 py-4 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Menampilkan <span class="tu-mono font-medium text-gray-700 dark:text-gray-200">{{ $pemohonList->firstItem() ?? 0 }}&ndash;{{ $pemohonList->lastItem() ?? 0 }}</span> dari <span class="tu-mono font-medium text-gray-700 dark:text-gray-200">{{ $pemohonList->total() }}</span> pemohon
                </p>
                @if ($pemohonList->hasPages())
                    <div>
                        {{ $pemohonList->links() }}
                    </div>
                @endif
            </div>
        </section>
    </div>
</div>

{{-- Modal Dialog — Tangguhkan (Suspend) Akun Pemohon --}}
<div id="modal-tangguhkan" dusk="modal-tangguhkan" class="fixed inset-0 z-50 hidden bg-black/60 dark:bg-black/75 backdrop-blur-sm flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modal-title" onclick="if (event.target === this) closeSuspendModal()">
    <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg max-w-md w-full overflow-hidden shadow-2xl" onclick="event.stopPropagation()">
        <div class="flex items-start justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800">
            <div>
                <h3 id="modal-title" class="text-base font-bold text-gray-950 dark:text-white">Tangguhkan (Suspend) Akun Pemohon</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Akses pengajuan akan dinonaktifkan sementara.</p>
            </div>
            <button type="button" dusk="btn-tutup-modal-suspend" onclick="closeSuspendModal()" class="tu-icon-btn !w-8 !h-8" aria-label="Tutup modal">&times;</button>
        </div>

        <form id="form-suspend" method="POST" action="">
            @csrf
            <div class="p-6 space-y-4">
                <div class="rounded-[3px] border border-red-200 dark:border-red-900/60 bg-red-50/60 dark:bg-red-950/30 px-3.5 py-2.5">
                    <p class="tu-eyebrow !text-[10px] text-racing-red dark:text-red-400">Pemohon Terpilih</p>
                    <p id="modal-pemohon-info" class="text-sm font-bold text-gray-950 dark:text-white mt-0.5">Nama Pemohon &middot; NIM</p>
                </div>

                <div>
                    <label for="kategori_pelanggaran" class="tu-label">Kategori Pelanggaran</label>
                    <select id="kategori_pelanggaran" name="kategori_pelanggaran" dusk="select-kategori-pelanggaran" class="tu-input">
                        <option value="No-Show / Ghosting (Melewati batas 3x24 jam)">No-Show / Ghosting (Melewati batas 3x24 jam)</option>
                        <option value="Sampel Berbahaya / Melanggar SOP">Sampel Berbahaya / Melanggar SOP</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">Pilih kategori pelanggaran yang sesuai dengan berita acara lab.</p>
                </div>

                <div>
                    <label for="alasan_suspend" class="tu-label">Catatan Alasan Penangguhan <span class="text-racing-red dark:text-red-400">*</span></label>
                    <textarea id="alasan_suspend" name="alasan_suspend" rows="3" required minlength="5" dusk="input-alasan-suspend"
                              placeholder="Tuliskan detail pelanggaran yang dilakukan pemohon..." class="tu-input"></textarea>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">Minimal 5 karakter; ditampilkan pada banner peringatan akun Pemohon.</p>
                </div>
            </div>

            <div class="px-6 py-4 bg-gray-50 dark:bg-gray-950/60 border-t border-gray-200 dark:border-gray-800 flex justify-end gap-2.5">
                <button type="button" dusk="btn-batal-suspend" onclick="closeSuspendModal()" class="tu-btn tu-btn--ghost tu-btn--sm">Batal</button>
                <button type="submit" dusk="btn-konfirmasi-suspend" class="tu-btn tu-btn--sm">Konfirmasi Suspend</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openSuspendModal(userId, nama, nim) {
        var form = document.getElementById('form-suspend');
        var info = document.getElementById('modal-pemohon-info');
        var modal = document.getElementById('modal-tangguhkan');
        var textarea = document.getElementById('alasan_suspend');

        form.action = "{{ url('/laboran/suspend') }}/" + userId;
        info.textContent = nama + ' · ' + nim;
        textarea.value = '';

        modal.classList.remove('hidden');
        setTimeout(function () { textarea.focus(); }, 50);
    }

    function closeSuspendModal() {
        var modal = document.getElementById('modal-tangguhkan');
        modal.classList.add('hidden');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeSuspendModal();
        }
    });
</script>
@endsection
