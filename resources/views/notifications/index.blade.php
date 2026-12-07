@extends('layouts.app')

@section('content')
<div class="relative overflow-hidden" id="notifications-page-root">
    <x-bg-pattern uid="notif-pat" />
    <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-8">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-5">
            <div>
                <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-gray-950 leading-[1.05]">
                    Pusat Notifikasi
                </h1>
                <p class="mt-3 text-sm sm:text-base leading-relaxed text-gray-600">
                    Pantau seluruh pembaruan validasi KTM, progres sampel, penerbitan LHU, dan diskusi tiket Anda.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button type="submit" dusk="page-mark-all-read" class="tu-btn tu-btn--sm">
                            <span>Tandai semua sudah dibaca</span>
                        </button>
                    </form>
                @endif
                <a href="{{ Auth::user()->homeRoute() }}" class="tu-btn tu-btn--ghost tu-btn--sm">
                    <span>&larr; Kembali</span>
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="tu-alert" dusk="notif-status-alert" role="alert">
                {{ session('status') }}
            </div>
        @endif

        <!-- Filter & List Card -->
        <section class="bg-white border border-gray-200 rounded-xl overflow-hidden" aria-labelledby="notif-list-heading">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-gray-200 px-5 sm:px-7 pt-4">
                <div>
                    <h2 id="notif-list-heading" class="text-base font-bold tracking-tight text-gray-950">
                        Daftar Aktivitas
                    </h2>
                </div>
                <div class="flex items-center gap-1" role="tablist" aria-label="Filter status baca notifikasi">
                    <a href="{{ route('notifications.index') }}"
                       class="tu-tab {{ $filter === 'all' ? 'is-active text-racing-red border-b-2 border-racing-red' : '' }}"
                       aria-selected="{{ $filter === 'all' ? 'true' : 'false' }}">
                        Semua
                    </a>
                    <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
                       dusk="tab-notif-unread"
                       class="tu-tab {{ $filter === 'unread' ? 'is-active text-racing-red border-b-2 border-racing-red' : '' }}"
                       aria-selected="{{ $filter === 'unread' ? 'true' : 'false' }}">
                        Belum Dibaca
                        <span class="tu-mono text-xs text-gray-500">({{ $unreadCount }})</span>
                    </a>
                </div>
            </div>

            @if ($notifications->isNotEmpty())
                <div class="divide-y divide-gray-100" dusk="notif-page-list">
                    @foreach ($notifications as $notif)
                        @php
                            $data = is_array($notif->data) ? $notif->data : [];
                            $tone = $data['tone'] ?? 'info';
                            $dotTone = in_array($tone, ['success', 'danger', 'warning', 'info'], true) ? $tone : 'info';
                            $isUnread = $notif->read_at === null;
                        @endphp
                        <form method="POST" action="{{ route('notifications.read', $notif->id) }}">
                            @csrf
                            <button type="submit"
                                    dusk="page-notif-item-{{ $notif->id }}"
                                    class="tu-notif-item {{ $isUnread ? 'tu-notif-item--unread' : '' }} px-5 sm:px-7 py-4">
                                <span class="tu-notif-dot tu-notif-dot--{{ $dotTone }}" aria-hidden="true"></span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-sm font-bold text-gray-950">
                                            {{ $data['title'] ?? 'Pembaruan Sistem' }}
                                        </span>
                                        <span class="tu-mono text-[11px] text-gray-400">
                                            {{ $notif->created_at ? $notif->created_at->format('d M Y, H:i') : '-' }}
                                        </span>
                                    </span>
                                    <span class="mt-1 block text-xs sm:text-sm leading-relaxed text-gray-600">
                                        {{ $data['message'] ?? '' }}
                                    </span>
                                    <span class="mt-2 inline-flex items-center gap-2 text-[11px] font-semibold {{ $isUnread ? 'text-racing-red' : 'text-gray-500' }}">
                                        <span>{{ $isUnread ? 'Belum dibaca · Buka detail' : 'Sudah dibaca · Buka detail' }}</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </span>
                                </span>
                            </button>
                        </form>
                    @endforeach
                </div>
            @else
                <div dusk="notif-page-empty" class="px-6 py-14 text-center">
                    <p class="text-sm font-semibold text-gray-950">
                        {{ $filter === 'unread' ? 'Tidak ada notifikasi yang belum dibaca.' : 'Belum ada riwayat notifikasi.' }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                        Pembaruan status KTM, penerimaan sampel, hasil uji LHU, dan pesan diskusi akan otomatis tampil di sini.
                    </p>
                </div>
            @endif

            @if ($notifications->hasPages())
                <div class="border-t border-gray-200 px-5 sm:px-7 py-4">
                    {{ $notifications->links() }}
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
