@extends('layouts.app')

@section('content')
@php
    $exportQuery = array_filter([
        'start_date' => $filters['start_date'] ?? '',
        'end_date' => $filters['end_date'] ?? '',
        'status' => $filters['status'] ?? '',
    ], fn ($val) => $val !== '');
@endphp

<div class="relative overflow-hidden" id="admin-laporan-root" dusk="admin-laporan-page">
    <x-bg-pattern uid="admin-laporan-pat" />

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-8">
        <!-- Header & Aksi Ekspor -->
        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
            <div>
                <span class="tu-eyebrow text-racing-red">Rekapitulasi Periodik Administrator</span>
                <h1 class="mt-2 text-3xl sm:text-5xl font-extrabold tracking-tight text-gray-950 leading-[1.05]">
                    Laporan Riwayat Pengujian
                </h1>
                <p class="mt-3 max-w-2xl text-sm sm:text-base leading-relaxed text-gray-600">
                    Saring riwayat pengajuan pengujian laboratorium berdasarkan rentang tanggal pengajuan dan status, lalu ekspor ke format Excel (.xlsx) atau PDF.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('admin.laporan.export-excel', $exportQuery) }}"
                   dusk="btn-export-excel"
                   class="tu-btn tu-btn--sm">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 16V4m0 12l-4-4m4 4l4-4M4 20h16"/>
                    </svg>
                    <span>Export Excel</span>
                </a>
                <a href="{{ route('admin.laporan.export-pdf', $exportQuery) }}"
                   dusk="btn-export-pdf"
                   class="tu-btn tu-btn--ghost tu-btn--sm">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                    <span>Export PDF</span>
                </a>
            </div>
        </div>

        <!-- Validasi Error -->
        @if ($errors->any())
            <div dusk="laporan-validation-errors" role="alert" class="tu-alert tu-alert--danger p-4 sm:p-5">
                <div class="pl-2">
                    <p class="text-sm font-bold text-gray-950">Parameter filter tidak valid</p>
                    <ul class="mt-1.5 list-disc list-inside text-xs sm:text-sm text-gray-700 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <!-- Panel Filter -->
        <section class="bg-white border border-gray-200 p-5 sm:p-7" aria-labelledby="filter-laporan-heading">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-5 border-b border-gray-200">
                <div>
                    <h2 id="filter-laporan-heading" class="text-base font-bold tracking-tight text-gray-950">
                        Filter Laporan Pengujian
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500">
                        Biarkan filter kosong untuk menampilkan seluruh riwayat pengujian. Tanggal akhir bersifat inklusif.
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="tu-chip tu-chip--cream">
                        <span>Total Hasil:</span>
                        <strong dusk="laporan-total-count" class="tabular-nums">{{ number_format($totalFiltered) }}</strong>
                    </span>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.laporan.index') }}" dusk="laporan-filter-form" class="mt-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
                <div class="lg:col-span-3">
                    <label for="filter-start-date" class="block text-xs font-semibold text-gray-700 mb-1.5">
                        Tanggal Mulai
                    </label>
                    <input
                        id="filter-start-date"
                        name="start_date"
                        dusk="filter-start-date"
                        type="date"
                        value="{{ old('start_date', $filters['start_date'] ?? '') }}"
                        class="tu-input !py-2 !text-sm {{ $errors->has('start_date') ? 'is-invalid' : '' }}"
                    >
                </div>

                <div class="lg:col-span-3">
                    <label for="filter-end-date" class="block text-xs font-semibold text-gray-700 mb-1.5">
                        Tanggal Akhir
                    </label>
                    <input
                        id="filter-end-date"
                        name="end_date"
                        dusk="filter-end-date"
                        type="date"
                        value="{{ old('end_date', $filters['end_date'] ?? '') }}"
                        class="tu-input !py-2 !text-sm {{ $errors->has('end_date') ? 'is-invalid' : '' }}"
                    >
                </div>

                <div class="lg:col-span-3">
                    <label for="filter-status" class="block text-xs font-semibold text-gray-700 mb-1.5">
                        Status Pengujian
                    </label>
                    <select
                        id="filter-status"
                        name="status"
                        dusk="filter-status"
                        class="tu-input !py-2 !text-sm {{ $errors->has('status') ? 'is-invalid' : '' }}"
                    >
                        <option value="">Semua Status</option>
                        @foreach ($statusOptions as $opt)
                            <option value="{{ $opt }}" {{ old('status', $filters['status'] ?? '') === $opt ? 'selected' : '' }}>
                                {{ $opt }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 lg:col-span-3 flex flex-wrap items-center gap-2.5">
                    <button type="submit" dusk="btn-apply-filter" class="tu-btn tu-btn--sm flex-1 sm:flex-none justify-center">
                        <span>Terapkan Filter</span>
                    </button>
                    <a href="{{ route('admin.laporan.index') }}" dusk="btn-reset-filter" class="tu-btn tu-btn--ghost tu-btn--sm flex-1 sm:flex-none justify-center">
                        <span>Reset Filter</span>
                    </a>
                </div>
            </form>

            <!-- Indikator Filter Aktif -->
            @if ($hasActiveFilters)
                <div dusk="active-filters-indicator" class="mt-5 pt-4 border-t border-gray-100 flex flex-wrap items-center gap-2 text-xs">
                    <span class="font-semibold text-gray-600">Filter aktif:</span>
                    @if (!empty($filters['start_date']))
                        <span class="tu-chip tu-chip--jasmine">
                            Mulai: {{ \Carbon\Carbon::createFromFormat('Y-m-d', $filters['start_date'])->format('d M Y') }}
                        </span>
                    @endif
                    @if (!empty($filters['end_date']))
                        <span class="tu-chip tu-chip--jasmine">
                            Akhir: {{ \Carbon\Carbon::createFromFormat('Y-m-d', $filters['end_date'])->format('d M Y') }}
                        </span>
                    @endif
                    @if (!empty($filters['status']))
                        <span class="tu-chip tu-chip--mint">
                            Status: {{ $filters['status'] }}
                        </span>
                    @endif
                </div>
            @endif
        </section>

        <!-- Tabel Preview Hasil Filter -->
        <section class="bg-white border border-gray-200" aria-labelledby="preview-laporan-heading">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-gray-200 px-5 sm:px-7 py-5">
                <div>
                    <h2 id="preview-laporan-heading" class="text-base font-bold tracking-tight text-gray-950">
                        Preview Data Riwayat Pengujian
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500">
                        Data yang tampil di tabel ini identik dengan sumber data ekspor Excel dan PDF.
                    </p>
                </div>
                <span class="tu-mono text-xs text-gray-500 tabular-nums">
                    Menampilkan {{ $tikets->count() }} dari {{ number_format($totalFiltered) }} tiket
                </span>
            </div>

            <div class="overflow-x-auto">
                <table dusk="laporan-preview-table" class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 tu-eyebrow !text-[10px] text-gray-400">
                            <th scope="col" class="px-5 sm:px-7 py-3 font-medium">Nomor Tiket</th>
                            <th scope="col" class="px-3 py-3 font-medium">Nama Pemohon</th>
                            <th scope="col" class="px-3 py-3 font-medium">Nama Sampel</th>
                            <th scope="col" class="px-3 py-3 font-medium">Instrumen</th>
                            <th scope="col" class="px-3 py-3 font-medium">Status</th>
                            <th scope="col" class="px-5 sm:px-7 py-3 font-medium">Tanggal Pengajuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($tikets as $tiket)
                            @php
                                $submittedAt = $tiket->submitted_at ?? $tiket->created_at;
                                $namaPemohon = $tiket->nama_pemohon ?: ($tiket->pemohon ? $tiket->pemohon->displayName() : '-');
                                $nimNip = $tiket->nim_nip ?: ($tiket->pemohon ? $tiket->pemohon->nim_nip : null);
                                $fakultas = $tiket->fakultas ?: ($tiket->pemohon ? $tiket->pemohon->fakultas : null);
                                $instrumen = $tiket->instrumen ?: ($tiket->mesinLab ? $tiket->mesinLab->nama_mesin : '-');
                            @endphp
                            <tr class="lu-row no-anim" dusk="laporan-row-{{ $tiket->nomor_tiket }}">
                                <td class="px-5 sm:px-7 py-4 align-top whitespace-nowrap">
                                    @if (Route::has('pengajuan.show'))
                                        <a href="{{ route('pengajuan.show', $tiket->nomor_tiket) }}" class="tu-mono text-sm font-bold text-racing-red hover:underline block">
                                            {{ $tiket->nomor_tiket }}
                                        </a>
                                    @else
                                        <span class="tu-mono text-sm font-bold text-gray-950 block">{{ $tiket->nomor_tiket }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-4 align-top">
                                    <span class="font-semibold text-gray-950 block">{{ $namaPemohon }}</span>
                                    @if ($nimNip || $fakultas)
                                        <span class="text-xs text-gray-500 block mt-0.5">
                                            {{ $nimNip ?? '-' }}@if ($fakultas) &middot; {{ $fakultas }}@endif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-4 align-top text-gray-800">
                                    {{ $tiket->nama_sampel ?: '-' }}
                                </td>
                                <td class="px-3 py-4 align-top text-gray-700">
                                    {{ $instrumen }}
                                </td>
                                <td class="px-3 py-4 align-top whitespace-nowrap">
                                    <span class="tu-chip {{ \App\Models\AuditTrail::statusChipClass($tiket->status) }}">
                                        {{ $tiket->status }}
                                    </span>
                                </td>
                                <td class="px-5 sm:px-7 py-4 align-top whitespace-nowrap">
                                    <span class="tu-mono text-xs text-gray-700 block">
                                        {{ $submittedAt ? $submittedAt->format('d M Y, H:i') : '-' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr dusk="laporan-empty-state">
                                <td colspan="6" class="px-5 sm:px-7 py-12 text-center">
                                    <p class="text-sm font-semibold text-gray-950">
                                        Tidak ada data riwayat pengujian yang sesuai dengan filter.
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        Coba ubah rentang tanggal atau pilih status lain, atau tekan Reset Filter untuk melihat seluruh riwayat.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($tikets->hasPages())
                <div class="border-t border-gray-200 px-5 sm:px-7 py-4">
                    {{ $tikets->links() }}
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
