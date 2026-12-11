
@extends('layouts.app')

@section('content')
<div class="relative overflow-hidden" id="audit-trail-root">
    <x-bg-pattern uid="admin-audit-pat" />

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-10">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-6">
            <div>
                <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-gray-950 leading-[1.05]">
                    Audit Trail Sistem
                </h1>
                <p class="mt-4 max-w-2xl text-sm sm:text-base leading-relaxed text-gray-600">
                    Telusuri rekam jejak perubahan status pengujian dan aktivitas operasional laboratorium berdasarkan nomor resi tiket.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @if (Route::has('admin.dashboard'))
                    <a href="{{ route('admin.dashboard') }}" class="tu-btn tu-btn--ghost tu-btn--sm">
                        <span>&larr; Dashboard</span>
                    </a>
                @endif
            </div>
        </div>

        <!-- Metric strip -->
        <section aria-label="Ringkasan log audit trail">
            <div class="grid grid-cols-2 lg:grid-cols-4 border-y border-gray-200 bg-white/70">

                <div class="tu-metric px-5 sm:px-7 py-7 border-r border-b lg:border-b-0 border-gray-200 [--c:#111827]">
                    <span class="tu-tick"></span>
                    <p class="mt-5 text-xs sm:text-sm font-semibold text-gray-600">Total Log Tercatat</p>
                    <p class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight text-gray-950 tabular-nums" dusk="metric-total-logs">
                        {{ number_format($metrics['total_logs']) }}
                    </p>
                </div>

                <div class="tu-metric px-5 sm:px-7 py-7 border-b lg:border-b-0 lg:border-r border-gray-200 [--c:#F26A2D]">
                    <span class="tu-tick"></span>
                    <p class="mt-5 text-xs sm:text-sm font-semibold text-tiger-flame">Tiket Terpantau</p>
                    <p class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight text-gray-950 tabular-nums">
                        {{ number_format($metrics['tiket_tercatat']) }}
                    </p>
                </div>

                <div class="tu-metric px-5 sm:px-7 py-7 border-r border-gray-200 [--c:#34d399]">
                    <span class="tu-tick"></span>
                    <p class="mt-5 text-xs sm:text-sm font-semibold text-emerald-800">Aktivitas Hari Ini</p>
                    <p class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight text-gray-950 tabular-nums">
                        {{ number_format($metrics['hari_ini']) }}
                    </p>
                </div>

                <div class="tu-metric px-5 sm:px-7 py-7 [--c:#F7D488]">
                    <span class="tu-tick"></span>
                    <p class="mt-5 text-xs sm:text-sm font-semibold text-amber-800">Hasil Tampil</p>
                    <p class="mt-1 text-4xl sm:text-5xl font-extrabold tracking-tight text-gray-950 tabular-nums" dusk="metric-filtered-logs">
                        {{ number_format($metrics['hasil_filter']) }}
                    </p>
                </div>

            </div>
        </section>

        <!-- Audit Trail Table & Search Card -->
        <section class="bg-white border border-gray-200" aria-labelledby="audit-heading">

            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 border-b border-gray-200 px-5 sm:px-7 py-5">

                <div>
                    <h2 id="audit-heading" class="text-base font-bold tracking-tight text-gray-950">
                        Riwayat Perubahan Status
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500">
                        Menampilkan kronologi transisi status tiket oleh pemohon maupun petugas laboratorium.
                    </p>
                </div>

                <!-- Form Filter Audit Trail -->
                <form
                    method="GET"
                    action="{{ route('admin.audit-trail.index') }}"
                    dusk="audit-search-form"
                    class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-2.5 w-full lg:max-w-4xl"
                >

                    <!-- Pencarian Nomor Resi -->
                    <div>
                        <label for="audit-search-resi" class="sr-only">Cari nomor resi</label>
                        <input
                            id="audit-search-resi"
                            name="q"
                            dusk="search-audit-resi"
                            type="search"
                            value="{{ $search }}"
                            class="tu-input !py-2 !text-sm"
                            placeholder="Cari nomor resi..."
                            autocomplete="off"
                        >
                    </div>

                    <!-- Filter Status -->
                    <div>
                        <label for="audit-status-filter" class="sr-only">Filter Status Baru</label>
                        <select
                            id="audit-status-filter"
                            name="status"
                            dusk="filter-audit-status"
                            class="tu-input !py-2 !text-sm"
                        >
                            <option value="">Semua Status Baru</option>

                            @foreach ($statusOptions as $opt)
                                <option value="{{ $opt }}" {{ $statusFilter === $opt ? 'selected' : '' }}>
                                    {{ $opt }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Filter Tanggal Mulai -->
                    <div>
                        <label for="audit-start-date" class="sr-only">Tanggal Mulai</label>
                        <input
                            id="audit-start-date"
                            name="start_date"
                            dusk="filter-audit-start-date"
                            type="date"
                            value="{{ $startDate }}"
                            class="tu-input !py-2 !text-sm"
                            title="Tanggal mulai"
                        >
                    </div>

                    <!-- Filter Tanggal Akhir -->
                    <div>
                        <label for="audit-end-date" class="sr-only">Tanggal Akhir</label>
                        <input
                            id="audit-end-date"
                            name="end_date"
                            dusk="filter-audit-end-date"
                            type="date"
                            value="{{ $endDate }}"
                            class="tu-input !py-2 !text-sm"
                            title="Tanggal akhir"
                        >
                    </div>

                    <!-- Filter Aktor/User -->
                    <div>
                        <label for="audit-user-filter" class="sr-only">Filter Aktor</label>
                        <select
                            id="audit-user-filter"
                            name="user_id"
                            dusk="filter-audit-user"
                            class="tu-input !py-2 !text-sm"
                        >
                            <option value="">Semua Aktor</option>

                            @foreach ($actorOptions as $actor)
                                <option value="{{ $actor->id }}" {{ (string) $userId === (string) $actor->id ? 'selected' : '' }}>
                                    {{ $actor->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Filter Aksi -->
                    <div>
                        <label for="audit-action-filter" class="sr-only">Filter Aksi</label>
                        <select
                            id="audit-action-filter"
                            name="aksi"
                            dusk="filter-audit-action"
                            class="tu-input !py-2 !text-sm"
                        >
                            <option value="">Semua Aksi</option>

                            @foreach ($actionOptions as $action)
                                <option value="{{ $action }}" {{ $actionFilter === $action ? 'selected' : '' }}>
                                    {{ $action }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Tombol Filter dan Reset -->
                    <div class="flex items-center gap-2 sm:col-span-2 xl:col-span-3">

                        <button type="submit" dusk="btn-search-audit" class="tu-btn tu-btn--sm">
                            <span>Filter</span>
                        </button>

                        @if (
                            $search !== '' ||
                            $statusFilter !== '' ||
                            $startDate !== '' ||
                            $endDate !== '' ||
                            $userId !== '' ||
                            $actionFilter !== ''
                        )
                            <a
                                href="{{ route('admin.audit-trail.index') }}"
                                dusk="btn-reset-audit"
                                class="tu-btn tu-btn--sm tu-btn--ghost"
                            >
                                <span>Reset</span>
                            </a>
                        @endif

                    </div>
                </form>
            </div>

            <!-- Tabel Audit Trail -->
            <div class="overflow-x-auto">
                <table dusk="audit-trail-table" class="w-full text-left text-sm">

                    <thead>
                        <tr class="border-b border-gray-100 tu-eyebrow !text-[10px] text-gray-400">
                            <th scope="col" class="px-5 sm:px-7 py-3 font-medium">ID Tiket</th>
                            <th scope="col" class="px-3 py-3 font-medium">Waktu</th>
                            <th scope="col" class="px-3 py-3 font-medium">User</th>
                            <th scope="col" class="px-3 py-3 font-medium">Status Lama</th>
                            <th scope="col" class="px-3 py-3 font-medium">Status Baru</th>
                            <th scope="col" class="hidden lg:table-cell px-5 sm:px-7 py-3 font-medium">Keterangan</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">

                        @forelse ($logs as $log)

                            @php
                                $nomorTiket = $log->tiketPengujian ? $log->tiketPengujian->nomor_tiket : null;
                                $statusLama = $log->resolvedStatusLama();
                                $statusBaru = $log->resolvedStatusBaru();
                            @endphp

                            <tr class="lu-row no-anim" dusk="audit-row-{{ $log->id }}">

                                <td class="px-5 sm:px-7 py-4 align-top whitespace-nowrap">
                                    @if ($nomorTiket && Route::has('pengajuan.show'))
                                        <a href="{{ route('pengajuan.show', $nomorTiket) }}" class="tu-mono text-sm font-bold text-racing-red hover:underline block">
                                            {{ $nomorTiket }}
                                        </a>
                                    @else
                                        <span class="tu-mono text-sm font-bold text-gray-900 block">
                                            {{ $nomorTiket ?? '-' }}
                                        </span>
                                    @endif

                                    <span class="text-[11px] text-gray-500 mt-0.5 block">
                                        {{ $log->actionLabel() }}
                                    </span>
                                </td>

                                <td class="px-3 py-4 align-top whitespace-nowrap">
                                    <span class="tu-mono text-xs text-gray-700 block">
                                        {{ $log->created_at ? $log->created_at->format('d M Y, H:i:s') : '-' }}
                                    </span>
                                    <span class="tu-mono text-[11px] text-gray-400 mt-0.5 block">
                                        {{ $log->kode_audit }}
                                    </span>
                                </td>

                                <td class="px-3 py-4 align-top">
                                    <span class="font-semibold text-gray-950 block">
                                        {{ $log->nama_aktor }}
                                    </span>

                                    @if ($log->user)
                                        <span class="text-xs text-gray-500 block mt-0.5">
                                            {{ $log->user->roleLabel() }} &middot; {{ $log->user->email }}
                                        </span>
                                    @endif
                                </td>

                                <td class="px-3 py-4 align-top whitespace-nowrap">
                                    @if ($statusLama)
                                        <span class="tu-chip {{ \App\Models\AuditTrail::statusChipClass($statusLama) }}">
                                            {{ $statusLama }}
                                        </span>
                                    @else
                                        <span class="tu-chip {{ \App\Models\AuditTrail::statusChipClass(null) }}">
                                            &mdash;
                                        </span>
                                    @endif
                                </td>

                                <td class="px-3 py-4 align-top whitespace-nowrap">
                                    <span class="tu-chip {{ \App\Models\AuditTrail::statusChipClass($statusBaru) }}">
                                        {{ $statusBaru }}
                                    </span>
                                </td>

                                <td class="hidden lg:table-cell px-5 sm:px-7 py-4 align-top max-w-xs">
                                    <p class="text-xs leading-relaxed text-gray-600">
                                        {{ $log->keterangan }}
                                    </p>
                                </td>

                            </tr>

                        @empty

                            <tr dusk="audit-empty-state">
                                <td colspan="6" class="px-5 sm:px-7 py-12 text-center">
                                    <p class="text-sm font-semibold text-gray-900">
                                        Belum ada riwayat log perubahan status yang cocok.
                                    </p>

                                    <p class="mt-1 text-xs text-gray-500">
                                        @if (
                                            $search !== '' ||
                                            $statusFilter !== '' ||
                                            $startDate !== '' ||
                                            $endDate !== '' ||
                                            $userId !== '' ||
                                            $actionFilter !== ''
                                        )
                                            Tidak ditemukan catatan audit yang sesuai dengan filter yang dipilih.
                                            Coba kriteria lain atau tekan Reset.
                                        @else
                                            Aktivitas pengajuan sampel, penerimaan laboran, dan pembaruan LHU akan tercatat otomatis di sini.
                                        @endif
                                    </p>
                                </td>
                            </tr>

                        @endforelse

                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if ($logs->hasPages())
                <div class="border-t border-gray-200 px-5 sm:px-7 py-4">
                    {{ $logs->links() }}
                </div>
            @endif

        </section>
    </div>
</div>
@endsection
