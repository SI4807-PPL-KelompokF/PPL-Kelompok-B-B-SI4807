<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-gray-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ED1E28">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-telyuji.png') }}">

    <title>{{ config('app.name', 'Telyuji') }} - Sistem Pengujian Laboratorium</title>

    <!-- Scripts -->
    <script src="{{ asset(mix('js/app.js')) }}" defer></script>

    <!-- Foundry Typeface: General Sans (Indian Type Foundry) -->
    <link rel="preconnect" href="https://api.fontshare.com">
    <link rel="preconnect" href="https://cdn.fontshare.com" crossorigin>
    <link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">

    <!-- Styles -->
    <link href="{{ asset(mix('css/app.css')) }}" rel="stylesheet">
    @stack('styles')

    <script>
        (function () {
            var doc = document.documentElement;
            doc.classList.add('js');
            try {
                if (localStorage.getItem('tu-theme') === 'dark') {
                    doc.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
</head>
<body class="h-full flex flex-col font-sans text-gray-900 antialiased selection:bg-racing-red selection:text-white @yield('body_class')">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:bg-white focus:px-3 focus:py-2 focus:text-sm focus:font-semibold focus:text-racing-red">Lewati ke konten utama</a>
    <div id="tu-progress" class="fixed top-0 inset-x-0 z-50 h-0.5 bg-racing-red origin-left scale-x-0" aria-hidden="true"></div>

    <div id="app" class="min-h-full flex flex-col">
        <header id="tu-header" class="tu-header sticky top-0 z-40">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16 items-center gap-4">
                    <!-- Brand / Logo -->
                    <a href="{{ url('/') }}" class="tu-brand flex items-center gap-3 rounded-md shrink-0" aria-label="Telyuji - Beranda">
                        <x-brand-logo />
                    </a>

                    <!-- Section & Role Navigation (Desktop) -->
                    <nav class="hidden md:flex items-center gap-5 lg:gap-7 text-sm font-medium text-gray-600" aria-label="Navigasi utama">
                        @guest
                            <a href="{{ url('/') }}#alur" class="tu-link">Alur</a>
                            <a href="{{ url('/') }}#katalog-lab" class="tu-link">Katalog</a>
                            <a href="{{ url('/') }}#faq" class="tu-link">FAQ</a>
                        @else
                            @if (Auth::user()->isAdmin())
                                @if (Route::has('admin.dashboard'))
                                    <a href="{{ route('admin.dashboard') }}" dusk="nav-admin-dashboard"
                                       class="tu-link font-semibold text-gray-900 {{ request()->routeIs('admin.dashboard', 'home') ? 'is-active' : '' }}">
                                        Dasbor Analitik
                                    </a>
                                @endif
                                @if (Route::has('admin.users.index'))
                                    <a href="{{ route('admin.users.index') }}" dusk="nav-admin-users"
                                       class="tu-link font-semibold text-gray-900 {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">
                                        Manajemen Pengguna
                                    </a>
                                @endif
                                @if (Route::has('admin.master.fakultas-prodi.index'))
                                    <a href="{{ route('admin.master.fakultas-prodi.index') }}" dusk="nav-admin-master-fakultas"
                                       class="tu-link font-semibold text-gray-900 {{ request()->routeIs('admin.master.*', 'admin.fakultas.*', 'admin.prodi.*') ? 'is-active' : '' }}">
                                        Master Fakultas &amp; Prodi
                                    </a>
                                @endif
                                @if (Route::has('admin.mesin.index'))
                                    <a href="{{ route('admin.mesin.index') }}" dusk="nav-admin-mesin"
                                       class="tu-link font-semibold text-gray-900 {{ request()->routeIs('admin.mesin.*') ? 'is-active' : '' }}">
                                        Katalog Mesin
                                    </a>
                                @endif
                                @if (Route::has('admin.audit-trail.index'))
                                    <a href="{{ route('admin.audit-trail.index') }}" dusk="nav-admin-audit-trail"
                                       class="tu-link font-semibold text-gray-900 {{ request()->routeIs('admin.audit-trail.*') ? 'is-active' : '' }}">
                                        Audit Trail
                                    </a>
                                @endif
                                @if (Route::has('admin.laporan.index'))
                                    <a href="{{ route('admin.laporan.index') }}" dusk="nav-admin-laporan"
                                       class="tu-link font-semibold text-gray-900 {{ request()->routeIs('admin.laporan.*') ? 'is-active' : '' }}">
                                        Laporan Pengujian
                                    </a>
                                @endif
                            @elseif (Auth::user()->isLaboran())
                                @if (Route::has('laboran.antrean.index'))
                                    <a href="{{ route('laboran.antrean.index') }}" dusk="nav-laboran-antrean"
                                       class="tu-link font-semibold text-gray-900 {{ request()->routeIs('laboran.antrean.*') ? 'is-active' : '' }}">
                                        Antrean Fisik
                                    </a>
                                @endif
                                @if (Route::has('laboran.pengujian.index'))
                                    <a href="{{ route('laboran.pengujian.index') }}" dusk="nav-laboran-pbi13"
                                       class="tu-link font-semibold text-gray-900 {{ request()->routeIs('laboran.pengujian.*', 'home') ? 'is-active' : '' }}">
                                        Hasil Uji
                                    </a>
                                @endif
                                @if (Route::has('laboran.validasi.ktm.index'))
                                    <a href="{{ route('laboran.validasi.ktm.index') }}" dusk="nav-laboran-validasi-ktm"
                                       class="tu-link font-semibold text-gray-900 {{ request()->routeIs('laboran.validasi.ktm.*') ? 'is-active' : '' }}">
                                        Validasi KTM
                                    </a>
                                @endif
                                @if (Route::has('laboran.suspend.index'))
                                    <a href="{{ route('laboran.suspend.index') }}" dusk="nav-laboran-suspend"
                                       class="tu-link font-semibold text-gray-900 {{ request()->routeIs('laboran.suspend.*') ? 'is-active' : '' }}">
                                        Kelola Suspend
                                    </a>
                                @endif
                                @if (Route::has('laboran.sop.index'))
                                    <a href="{{ route('laboran.sop.index') }}" dusk="nav-laboran-sop"
                                       class="tu-link font-semibold text-gray-900 {{ request()->routeIs('laboran.sop.*') ? 'is-active' : '' }}">
                                        Kelola SOP
                                    </a>
                                @endif
                            @else
                                <a href="{{ route('home') }}" dusk="nav-pemohon-dashboard"
                                   class="tu-link font-semibold text-gray-900 {{ request()->routeIs('home') ? 'is-active' : '' }}">
                                    Dashboard
                                </a>
                                @if (Route::has('profil.show'))
                                    <a href="{{ route('profil.show') }}" dusk="nav-pemohon-profil"
                                       class="tu-link font-semibold text-gray-900 {{ request()->routeIs('profil.*') ? 'is-active' : '' }}">
                                        Profil &amp; KTM
                                    </a>
                                @endif
                                @if (Route::has('pengajuan.create'))
                                    <a href="{{ route('pengajuan.create') }}" dusk="nav-buat-pengajuan"
                                       class="tu-link font-semibold text-racing-red {{ request()->routeIs('pengajuan.create') ? 'is-active' : '' }}">
                                        + Buat Pengajuan
                                    </a>
                                @endif
                            @endif
                        @endguest
                    </nav>

                    <!-- Auth links + Theme toggle + Mobile menu button -->
                    <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                        <button type="button" id="themeToggleBtn" dusk="theme-toggle" aria-label="Ganti mode gelap atau terang" title="Mode Gelap / Terang" class="tu-theme-btn">
                            <svg class="tu-theme-icon tu-theme-icon--sun w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="4" stroke-width="2" />
                                <path stroke-linecap="round" stroke-width="2" d="M12 3v2m0 14v2M5.64 5.64l1.41 1.41m9.9 9.9l1.41 1.41M3 12h2m14 0h2M5.64 18.36l1.41-1.41m9.9-9.9l1.41-1.41" />
                            </svg>
                            <svg class="tu-theme-icon tu-theme-icon--moon w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                            </svg>
                        </button>

                        @guest
                            @if (Route::has('login'))
                                <a href="{{ route('login') }}" class="tu-link text-sm font-medium text-gray-700">
                                    {{ __('Login') }}
                                </a>
                            @endif

                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="tu-btn tu-btn--sm">
                                    <span>{{ __('Daftar') }}</span>
                                </a>
                            @endif
                        @else
                            <div class="flex items-center gap-2 sm:gap-3">
                                @if (Route::has('profil.show'))
                                    <a href="{{ route('profil.show') }}"
                                       dusk="nav-user-profile"
                                       title="Profil Saya"
                                       class="hidden sm:inline-flex items-center gap-2 rounded-lg px-2 py-1 border transition-colors {{ request()->routeIs('profil.*') ? 'border-racing-red bg-red-50/70 dark:bg-red-950/30 dark:border-red-800/60' : 'border-transparent hover:bg-gray-100 hover:border-gray-200 dark:hover:bg-gray-800/70 dark:hover:border-gray-700' }}">
                                        <span class="hidden lg:inline text-sm font-medium text-gray-700 dark:text-gray-200 max-w-[160px] truncate">
                                            {{ Auth::user()->displayName() }}
                                        </span>
                                        <span dusk="header-role-badge" class="inline-flex tu-chip {{ Auth::user()->roleChipClass() }}">
                                            {{ Auth::user()->roleLabel() }}
                                        </span>
                                    </a>
                                @else
                                    <span class="hidden lg:inline text-sm font-medium text-gray-700 max-w-[160px] truncate">
                                        {{ Auth::user()->displayName() }}
                                    </span>
                                    <span dusk="header-role-badge" class="hidden sm:inline-flex tu-chip {{ Auth::user()->roleChipClass() }}">
                                        {{ Auth::user()->roleLabel() }}
                                    </span>
                                @endif
                                @if (Route::has('password.change.edit'))
                                    <a href="{{ route('password.change.edit') }}"
                                       dusk="nav-change-password"
                                       title="Ubah Kata Sandi"
                                       aria-label="Ubah Kata Sandi"
                                       class="hidden sm:inline-flex h-8 w-8 items-center justify-center rounded-lg border transition-colors {{ request()->routeIs('password.change.*') ? 'border-racing-red bg-red-50 text-racing-red' : 'border-gray-200 text-gray-600 hover:bg-gray-100 hover:text-gray-950' }}">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                            <rect x="4" y="11" width="16" height="10" rx="2"/>
                                            <path d="M8 11V7a4 4 0 0 1 8 0v4" stroke-linecap="round"/>
                                        </svg>
                                    </a>
                                @endif
                                @if (Route::has('notifications.index'))
                                    @php
                                        $unreadNotifTotal = (int) ($navUnreadNotificationCount ?? 0);
                                        $recentNotifList = $navRecentNotifications ?? collect();
                                        $unreadBadgeLabel = $unreadNotifTotal > 99 ? '99+' : (string) $unreadNotifTotal;
                                    @endphp
                                    <div class="relative" id="notifRoot" dusk="notif-root">
                                        <button type="button"
                                                id="notifBellBtn"
                                                dusk="notif-bell-btn"
                                                aria-expanded="false"
                                                aria-controls="notifDropdown"
                                                aria-label="Pusat Notifikasi"
                                                title="Notifikasi"
                                                class="tu-notif-btn">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                            </svg>
                                            @if ($unreadNotifTotal > 0)
                                                <span dusk="notif-unread-badge" class="tu-notif-badge">{{ $unreadBadgeLabel }}</span>
                                            @endif
                                        </button>

                                        <div id="notifDropdown" dusk="notif-dropdown" class="tu-notif-dropdown hidden" role="region" aria-label="Notifikasi Terbaru">
                                            <div class="tu-notif-head">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-xs font-bold text-gray-950">Notifikasi</span>
                                                    @if ($unreadNotifTotal > 0)
                                                        <span class="tu-mono text-[11px] font-semibold text-racing-red">{{ $unreadNotifTotal }} belum dibaca</span>
                                                    @endif
                                                </div>
                                                @if ($unreadNotifTotal > 0 && Route::has('notifications.read-all'))
                                                    <form method="POST" action="{{ route('notifications.read-all') }}">
                                                        @csrf
                                                        <button type="submit" dusk="notif-mark-all-read" class="text-[11px] font-semibold text-racing-red hover:underline">
                                                            Tandai semua sudah dibaca
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>

                                            @if ($recentNotifList->isNotEmpty())
                                                <div class="max-h-80 overflow-y-auto divide-y divide-gray-100">
                                                    @foreach ($recentNotifList as $notif)
                                                        @php
                                                            $data = is_array($notif->data) ? $notif->data : [];
                                                            $tone = $data['tone'] ?? 'info';
                                                            $dotTone = in_array($tone, ['success', 'danger', 'warning', 'info'], true) ? $tone : 'info';
                                                        @endphp
                                                        <form method="POST" action="{{ route('notifications.read', $notif->id) }}">
                                                            @csrf
                                                            <button type="submit"
                                                                    dusk="notif-item-{{ $notif->id }}"
                                                                    class="tu-notif-item {{ $notif->read_at === null ? 'tu-notif-item--unread' : '' }}">
                                                                <span class="tu-notif-dot tu-notif-dot--{{ $dotTone }}" aria-hidden="true"></span>
                                                                <span class="min-w-0 flex-1">
                                                                    <span class="block text-xs font-bold text-gray-950 leading-snug">{{ $data['title'] ?? 'Pembaruan Aktivitas' }}</span>
                                                                    <span class="mt-0.5 block text-[11px] leading-relaxed text-gray-600">{{ $data['message'] ?? '' }}</span>
                                                                    <span class="tu-mono mt-1 block text-[10px] text-gray-400">
                                                                        {{ $notif->created_at ? $notif->created_at->diffForHumans() : 'Baru saja' }}
                                                                        @if ($notif->read_at === null)
                                                                            &middot; Belum dibaca
                                                                        @endif
                                                                    </span>
                                                                </span>
                                                            </button>
                                                        </form>
                                                    @endforeach
                                                </div>
                                            @else
                                                <div dusk="notif-empty" class="px-4 py-7 text-center">
                                                    <p class="text-xs font-semibold text-gray-900">Belum ada notifikasi</p>
                                                    <p class="mt-1 text-[11px] text-gray-500">Kabar validasi KTM, progres sampel, dan hasil uji akan muncul di sini.</p>
                                                </div>
                                            @endif

                                            <div class="tu-notif-foot">
                                                <a href="{{ route('notifications.index') }}" dusk="notif-view-all" class="tu-link text-xs font-semibold text-gray-900">
                                                    Lihat semua notifikasi &rarr;
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                                <a href="{{ route('logout') }}"
                                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
                                   class="hidden sm:inline-flex tu-btn tu-btn--sm tu-btn--ghost">
                                    {{ __('Logout') }}
                                </a>
                                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
                                    @csrf
                                </form>
                            </div>
                        @endguest

                        <button type="button" id="mobileMenuBtn" aria-expanded="false" aria-controls="mobileMenu" aria-label="Buka menu navigasi"
                            class="md:hidden inline-grid place-items-center w-9 h-9 rounded-[3px] border border-gray-300 bg-white text-gray-700 transition-colors hover:border-tiger-flame hover:text-tiger-flame">
                            <svg id="mobileMenuIconOpen" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                            <svg id="mobileMenuIconClose" class="w-4 h-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile navigation drawer -->
            <nav id="mobileMenu" class="md:hidden hidden border-t border-gray-200 bg-white" aria-label="Navigasi mobile">
                <div class="max-w-7xl mx-auto px-4 py-3 flex flex-col divide-y divide-gray-100 text-sm font-medium text-gray-700">
                    @guest
                        <a href="{{ url('/') }}#alur" data-mobile-link class="py-2.5 flex items-center justify-between transition-colors hover:text-tiger-flame">
                            <span>Alur Pengujian</span>
                            <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="{{ url('/') }}#katalog-lab" data-mobile-link class="py-2.5 flex items-center justify-between transition-colors hover:text-tiger-flame">
                            <span>Katalog Laboratorium</span>
                            <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="{{ url('/') }}#faq" data-mobile-link class="py-2.5 flex items-center justify-between transition-colors hover:text-tiger-flame">
                            <span>Pertanyaan Umum (FAQ)</span>
                            <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                        </a>
                    @else
                        @if (Auth::user()->isAdmin())
                            @if (Route::has('admin.dashboard'))
                                <a href="{{ route('admin.dashboard') }}" data-mobile-link dusk="mobile-nav-admin-dashboard" class="py-2.5 flex items-center justify-between font-semibold text-gray-900 transition-colors hover:text-tiger-flame">
                                    <span>Dasbor Analitik Admin</span>
                                    <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                                </a>
                            @endif
                            @if (Route::has('admin.users.index'))
                                <a href="{{ route('admin.users.index') }}" data-mobile-link class="py-2.5 flex items-center justify-between font-semibold text-gray-900 transition-colors hover:text-tiger-flame">
                                    <span>Manajemen Pengguna</span>
                                    <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                                </a>
                            @endif
                            @if (Route::has('admin.master.fakultas-prodi.index'))
                                <a href="{{ route('admin.master.fakultas-prodi.index') }}" data-mobile-link class="py-2.5 flex items-center justify-between font-semibold text-gray-900 transition-colors hover:text-tiger-flame">
                                    <span>Master Fakultas &amp; Prodi</span>
                                    <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                                </a>
                            @endif
                            @if (Route::has('admin.mesin.index'))
                                <a href="{{ route('admin.mesin.index') }}" data-mobile-link class="py-2.5 flex items-center justify-between font-semibold text-gray-900 transition-colors hover:text-tiger-flame">
                                    <span>Katalog Mesin Lab</span>
                                    <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                                </a>
                            @endif
                            @if (Route::has('admin.audit-trail.index'))
                                <a href="{{ route('admin.audit-trail.index') }}" dusk="mobile-nav-admin-audit-trail" data-mobile-link class="py-2.5 flex items-center justify-between font-semibold text-gray-900 transition-colors hover:text-tiger-flame">
                                    <span>Audit Trail Sistem</span>
                                    <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                                </a>
                            @endif
                            @if (Route::has('admin.laporan.index'))
                                <a href="{{ route('admin.laporan.index') }}" dusk="mobile-nav-admin-laporan" data-mobile-link class="py-2.5 flex items-center justify-between font-semibold text-gray-900 transition-colors hover:text-tiger-flame">
                                    <span>Laporan Pengujian</span>
                                    <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                                </a>
                            @endif
                        @elseif (Auth::user()->isLaboran())
                            @if (Route::has('laboran.antrean.index'))
                                <a href="{{ route('laboran.antrean.index') }}" data-mobile-link class="py-2.5 flex items-center justify-between font-semibold text-gray-900 transition-colors hover:text-tiger-flame">
                                    <span>Antrean Fisik &amp; Digital</span>
                                    <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                                </a>
                            @endif
                            @if (Route::has('laboran.pengujian.index'))
                                <a href="{{ route('laboran.pengujian.index') }}" data-mobile-link class="py-2.5 flex items-center justify-between font-semibold text-gray-900 transition-colors hover:text-tiger-flame">
                                    <span>Unggah &amp; Revisi Hasil Uji</span>
                                    <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                                </a>
                            @endif
                            @if (Route::has('laboran.validasi.ktm.index'))
                                <a href="{{ route('laboran.validasi.ktm.index') }}" data-mobile-link class="py-2.5 flex items-center justify-between font-semibold text-gray-900 transition-colors hover:text-tiger-flame">
                                    <span>Validasi KTM</span>
                                    <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                                </a>
                            @endif
                            @if (Route::has('laboran.suspend.index'))
                                <a href="{{ route('laboran.suspend.index') }}" data-mobile-link class="py-2.5 flex items-center justify-between font-semibold text-gray-900 transition-colors hover:text-tiger-flame">
                                    <span>Kelola Suspend</span>
                                    <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                                </a>
                            @endif
                            @if (Route::has('laboran.sop.index'))
                                <a href="{{ route('laboran.sop.index') }}" data-mobile-link class="py-2.5 flex items-center justify-between font-semibold text-gray-900 transition-colors hover:text-tiger-flame">
                                    <span>Kelola SOP Sampel</span>
                                    <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                                </a>
                            @endif
                        @else
                            <a href="{{ route('home') }}" data-mobile-link class="py-2.5 flex items-center justify-between font-semibold text-gray-900 transition-colors hover:text-tiger-flame">
                                <span>Dashboard Pengujian</span>
                                <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                            </a>
                            @if (Route::has('profil.show'))
                                <a href="{{ route('profil.show') }}" data-mobile-link class="py-2.5 flex items-center justify-between font-semibold text-gray-900 transition-colors hover:text-tiger-flame">
                                    <span>Profil &amp; Validasi KTM</span>
                                    <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                                </a>
                            @endif
                            @if (Route::has('pengajuan.create'))
                                <a href="{{ route('pengajuan.create') }}" data-mobile-link class="py-2.5 flex items-center justify-between font-semibold text-racing-red transition-colors hover:text-tiger-flame">
                                    <span>+ Buat Pengajuan Uji Baru</span>
                                    <span class="text-xs text-racing-red" aria-hidden="true">&rarr;</span>
                                </a>
                            @endif
                        @endif
                        @if ((Auth::user()->isAdmin() || Auth::user()->isLaboran()) && Route::has('profil.show'))
                            <a href="{{ route('profil.show') }}" dusk="mobile-nav-profil" data-mobile-link class="py-2.5 flex items-center justify-between font-semibold {{ request()->routeIs('profil.*') ? 'text-racing-red' : 'text-gray-900' }} transition-colors hover:text-tiger-flame">
                                <span>Profil Saya</span>
                                <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                            </a>
                        @endif
                        @if (Route::has('notifications.index'))
                            <a href="{{ route('notifications.index') }}" dusk="mobile-nav-notifications" data-mobile-link class="py-2.5 flex items-center justify-between font-semibold {{ request()->routeIs('notifications.*') ? 'text-racing-red' : 'text-gray-900' }} transition-colors hover:text-tiger-flame">
                                <span>Notifikasi ({{ (int) ($navUnreadNotificationCount ?? 0) }})</span>
                                <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                            </a>
                        @endif
                        @if (Route::has('password.change.edit'))
                            <a href="{{ route('password.change.edit') }}" dusk="mobile-nav-change-password" data-mobile-link class="py-2.5 flex items-center justify-between font-semibold {{ request()->routeIs('password.change.*') ? 'text-racing-red' : 'text-gray-900' }} transition-colors hover:text-tiger-flame">
                                <span>Ubah Kata Sandi</span>
                                <span class="text-xs text-gray-400" aria-hidden="true">&rarr;</span>
                            </a>
                        @endif
                        <a href="{{ route('logout') }}"
                           dusk="mobile-nav-logout"
                           data-mobile-link
                           onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
                           class="py-2.5 flex items-center justify-between font-semibold text-racing-red transition-colors hover:text-tiger-flame">
                            <span>{{ __('Logout') }}</span>
                            <span class="text-xs text-racing-red" aria-hidden="true">&rarr;</span>
                        </a>
                    @endguest
                </div>
            </nav>
        </header>

        <main id="main" class="flex-1 w-full">
            @yield('content')
        </main>

        <footer class="site-footer relative overflow-hidden bg-white border-t border-gray-200 mt-auto">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-6 relative z-10">
                <div class="grid gap-10 md:grid-cols-12">
                    <div class="md:col-span-6">
                        <div class="mb-4">
                            <x-brand-logo size="sm" />
                        </div>
                        <p class="text-xs font-semibold text-gray-500">Sistem Informasi Pengujian Laboratorium</p>
                        <p class="mt-3 max-w-md text-lg font-semibold tracking-tight text-gray-950 leading-snug">
                            Dari pengajuan sampel sampai LHU resmi, satu alur yang tercatat dan bisa dilacak.
                        </p>
                    </div>
                    <nav class="md:col-span-3 text-sm space-y-2.5" aria-label="Pintasan">
                        <p class="text-xs font-semibold text-gray-400 mb-4">Jelajahi</p>
                        <a href="{{ url('/') }}#alur" class="tu-link block w-fit text-gray-700">Alur pengujian</a>
                        <a href="{{ url('/') }}#katalog-lab" class="tu-link block w-fit text-gray-700">Katalog instrumen</a>
                        <a href="{{ url('/') }}#faq" class="tu-link block w-fit text-gray-700">Pertanyaan umum</a>
                    </nav>
                    <nav class="md:col-span-3 text-sm space-y-2.5" aria-label="Akun">
                        <p class="text-xs font-semibold text-gray-400 mb-4">Ruang Kerja</p>
                        @guest
                            @if (Route::has('login'))
                                <a href="{{ route('login') }}" class="tu-link block w-fit text-gray-700">Masuk</a>
                            @endif
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="tu-link block w-fit text-gray-700">Daftar pemohon</a>
                            @endif
                        @else
                            @if (Auth::user()->isAdmin())
                                @if (Route::has('admin.dashboard'))
                                    <a href="{{ route('admin.dashboard') }}" class="tu-link block w-fit text-gray-700">Dasbor Analitik</a>
                                @endif
                                @if (Route::has('admin.users.index'))
                                    <a href="{{ route('admin.users.index') }}" class="tu-link block w-fit text-gray-700">Manajemen Pengguna</a>
                                @endif
                                @if (Route::has('admin.master.fakultas-prodi.index'))
                                    <a href="{{ route('admin.master.fakultas-prodi.index') }}" class="tu-link block w-fit text-gray-700">Master Fakultas &amp; Prodi</a>
                                @endif
                                @if (Route::has('admin.mesin.index'))
                                    <a href="{{ route('admin.mesin.index') }}" class="tu-link block w-fit text-gray-700">Katalog Mesin Lab</a>
                                @endif
                                @if (Route::has('admin.audit-trail.index'))
                                    <a href="{{ route('admin.audit-trail.index') }}" class="tu-link block w-fit text-gray-700">Audit Trail Sistem</a>
                                @endif
                                @if (Route::has('admin.laporan.index'))
                                    <a href="{{ route('admin.laporan.index') }}" class="tu-link block w-fit text-gray-700">Laporan Pengujian</a>
                                @endif
                            @elseif (Auth::user()->isLaboran())
                                @if (Route::has('laboran.antrean.index'))
                                    <a href="{{ route('laboran.antrean.index') }}" class="tu-link block w-fit text-gray-700">Antrean Fisik &amp; Digital</a>
                                @endif
                                @if (Route::has('laboran.pengujian.index'))
                                    <a href="{{ route('laboran.pengujian.index') }}" class="tu-link block w-fit text-gray-700">Unggah &amp; Revisi Hasil Uji</a>
                                @endif
                                @if (Route::has('laboran.validasi.ktm.index'))
                                    <a href="{{ route('laboran.validasi.ktm.index') }}" class="tu-link block w-fit text-gray-700">Validasi KTM</a>
                                @endif
                                @if (Route::has('laboran.sop.index'))
                                    <a href="{{ route('laboran.sop.index') }}" class="tu-link block w-fit text-gray-700">Kelola SOP Sampel</a>
                                @endif
                            @else
                                <a href="{{ route('home') }}" class="tu-link block w-fit text-gray-700">Dashboard Pengujian</a>
                                @if (Route::has('pengajuan.create'))
                                    <a href="{{ route('pengajuan.create') }}" class="tu-link block w-fit text-gray-700">Buat Pengajuan Baru</a>
                                @endif
                                @if (Route::has('profil.show'))
                                    <a href="{{ route('profil.show') }}" class="tu-link block w-fit text-gray-700">Profil &amp; Validasi KTM</a>
                                @endif
                            @endif
                            @if ((Auth::user()->isAdmin() || Auth::user()->isLaboran()) && Route::has('profil.show'))
                                <a href="{{ route('profil.show') }}" dusk="footer-nav-profil" class="tu-link block w-fit text-gray-700">Profil Saya</a>
                            @endif
                            @if (Route::has('notifications.index'))
                                <a href="{{ route('notifications.index') }}" class="tu-link block w-fit text-gray-700">Pusat Notifikasi</a>
                            @endif
                            @if (Route::has('password.change.edit'))
                                <a href="{{ route('password.change.edit') }}" class="tu-link block w-fit text-gray-700">Ubah Kata Sandi</a>
                            @endif
                        @endguest
                    </nav>
                </div>

                <p class="tu-wordmark mt-12 -mb-3 text-[24vw] sm:text-[19vw] lg:text-[15rem]" aria-hidden="true">Telyuji</p>
            </div>
            <div class="relative z-10 border-t border-gray-200 bg-white">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-gray-500">
                    <p>&copy; {{ date('Y') }} Telyuji &middot; Sistem Informasi Pengujian Laboratorium Telkom University.</p>
                    <p class="font-medium text-gray-600">Teliti dan Teruji</p>
                </div>
            </div>
        </footer>
    </div>

    <script>
        (function () {
            var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // Header state + scroll progress
            var header = document.getElementById('tu-header');
            var bar = document.getElementById('tu-progress');
            function onScroll() {
                var y = window.scrollY || 0;
                var max = document.documentElement.scrollHeight - window.innerHeight;
                if (header) header.setAttribute('data-scrolled', y > 8 ? 'true' : 'false');
                if (bar) bar.style.transform = 'scaleX(' + (max > 0 ? Math.min(y / max, 1) : 0) + ')';
            }
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();

            // Mobile navigation menu toggle
            var mobileBtn = document.getElementById('mobileMenuBtn');
            var mobileMenu = document.getElementById('mobileMenu');
            var iconOpen = document.getElementById('mobileMenuIconOpen');
            var iconClose = document.getElementById('mobileMenuIconClose');
            function setMobileMenu(open) {
                if (!mobileBtn || !mobileMenu) return;
                mobileMenu.classList.toggle('hidden', !open);
                mobileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (iconOpen) iconOpen.classList.toggle('hidden', open);
                if (iconClose) iconClose.classList.toggle('hidden', !open);
            }
            if (mobileBtn && mobileMenu) {
                mobileBtn.addEventListener('click', function () {
                    setMobileMenu(mobileMenu.classList.contains('hidden'));
                });
                [].forEach.call(mobileMenu.querySelectorAll('[data-mobile-link]'), function (link) {
                    link.addEventListener('click', function () { setMobileMenu(false); });
                });
            }

            // Notification bell dropdown toggle
            var notifRoot = document.getElementById('notifRoot');
            var notifBtn = document.getElementById('notifBellBtn');
            var notifDropdown = document.getElementById('notifDropdown');
            function setNotifOpen(open) {
                if (!notifBtn || !notifDropdown) return;
                notifDropdown.classList.toggle('hidden', !open);
                notifBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
            if (notifBtn && notifDropdown && notifRoot) {
                notifBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    setNotifOpen(notifDropdown.classList.contains('hidden'));
                });
                document.addEventListener('click', function (e) {
                    if (!notifRoot.contains(e.target)) {
                        setNotifOpen(false);
                    }
                });
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        setNotifOpen(false);
                    }
                });
            }

            // Dark mode toggle (persisted in localStorage)
            var themeBtn = document.getElementById('themeToggleBtn');
            function syncThemeBtn() {
                if (!themeBtn) return;
                var isDark = document.documentElement.classList.contains('dark');
                themeBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            }
            if (themeBtn) {
                syncThemeBtn();
                themeBtn.addEventListener('click', function () {
                    var isDark = document.documentElement.classList.toggle('dark');
                    try {
                        localStorage.setItem('tu-theme', isDark ? 'dark' : 'light');
                    } catch (e) {}
                    syncThemeBtn();
                    window.dispatchEvent(new CustomEvent('tu:themechange', { detail: { dark: isDark } }));
                });
            }

            // Reveal on scroll
            var reveals = [].slice.call(document.querySelectorAll('.tu-reveal'));
            if ('IntersectionObserver' in window) {
                var io = new IntersectionObserver(function (entries) {
                    entries.forEach(function (e) {
                        if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
                    });
                }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
                reveals.forEach(function (el) { io.observe(el); });
            } else {
                reveals.forEach(function (el) { el.classList.add('is-in'); });
            }

            // Count-up numbers: <span data-count="14" data-prefix="" data-suffix="+">
            var counters = [].slice.call(document.querySelectorAll('[data-count]'));
            function paint(el, v) {
                el.textContent = (el.getAttribute('data-prefix') || '') + Math.round(v) + (el.getAttribute('data-suffix') || '');
            }
            function runCounter(el) {
                var to = parseFloat(el.getAttribute('data-count')) || 0;
                if (reduce || to === 0) { paint(el, to); return; }
                var t0 = null, dur = 1400;
                function tick(t) {
                    if (t0 === null) t0 = t;
                    var p = Math.min((t - t0) / dur, 1);
                    paint(el, to * (1 - Math.pow(1 - p, 4)));
                    if (p < 1) requestAnimationFrame(tick);
                }
                requestAnimationFrame(tick);
            }
            if ('IntersectionObserver' in window) {
                var co = new IntersectionObserver(function (entries) {
                    entries.forEach(function (e) {
                        if (e.isIntersecting) { runCounter(e.target); co.unobserve(e.target); }
                    });
                }, { threshold: 0.6 });
                counters.forEach(function (el) { paint(el, 0); co.observe(el); });
            } else {
                counters.forEach(function (el) { runCounter(el); });
            }

            // Show / hide password
            [].forEach.call(document.querySelectorAll('[data-toggle-password]'), function (btn) {
                btn.addEventListener('click', function () {
                    var input = document.getElementById(btn.getAttribute('data-toggle-password'));
                    if (!input) return;
                    var show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    btn.textContent = show ? 'Sembunyi' : 'Lihat';
                    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                });
            });

            // Live password security requirements indicator
            [].forEach.call(document.querySelectorAll('[data-password-rules]'), function (list) {
                var input = document.getElementById(list.getAttribute('data-password-rules'));
                if (!input) return;
                function check() {
                    var val = input.value || '';
                    var checks = {
                        length: val.length >= 8,
                        case: /[a-z]/.test(val) && /[A-Z]/.test(val),
                        symbol: /[^a-zA-Z0-9]/.test(val)
                    };
                    [].forEach.call(list.querySelectorAll('[data-rule]'), function (li) {
                        var ok = !!checks[li.getAttribute('data-rule')];
                        li.classList.toggle('text-emerald-700', ok);
                        li.classList.toggle('font-medium', ok);
                        li.classList.toggle('text-gray-500', !ok);
                    });
                }
                input.addEventListener('input', check);
                check();
            });

            // Live password confirmation match indicator
            [].forEach.call(document.querySelectorAll('[data-password-match]'), function (hint) {
                var passInput = document.getElementById(hint.getAttribute('data-password-match'));
                var confInput = document.getElementById(hint.getAttribute('data-password-confirm'));
                var textEl = hint.querySelector('[data-match-text]');
                if (!passInput || !confInput || !textEl) return;
                function checkMatch() {
                    var confVal = confInput.value || '';
                    if (!confVal) {
                        hint.classList.add('hidden');
                        hint.classList.remove('flex');
                        confInput.classList.remove('is-invalid');
                        return;
                    }
                    var matched = confVal === (passInput.value || '');
                    hint.classList.remove('hidden');
                    hint.classList.add('flex');
                    hint.classList.toggle('text-emerald-700', matched);
                    hint.classList.toggle('text-racing-red', !matched);
                    confInput.classList.toggle('is-invalid', !matched);
                    textEl.textContent = matched ? 'Konfirmasi kata sandi cocok' : 'Konfirmasi kata sandi belum cocok';
                }
                passInput.addEventListener('input', checkMatch);
                confInput.addEventListener('input', checkMatch);
                checkMatch();
            });

            // Subtle ambient parallax on peripheral background calibration layers
            var patLayers = [].slice.call(document.querySelectorAll('[data-pat-parallax]'));
            if (!reduce && patLayers.length > 0) {
                var patTicking = false;
                window.addEventListener('mousemove', function (e) {
                    if (patTicking) return;
                    patTicking = true;
                    requestAnimationFrame(function () {
                        var nx = (e.clientX / Math.max(window.innerWidth, 1)) - 0.5;
                        var ny = (e.clientY / Math.max(window.innerHeight, 1)) - 0.5;
                        patLayers.forEach(function (layer) {
                            var amp = parseFloat(layer.getAttribute('data-pat-parallax')) || 8;
                            layer.style.transform = 'translate3d(' + (nx * amp).toFixed(1) + 'px,' + (ny * amp).toFixed(1) + 'px,0)';
                        });
                        patTicking = false;
                    });
                }, { passive: true });
            }
        })();
    </script>

    {{-- Slot untuk script tambahan halaman (misal: Chart.js di dashboard admin, Quill di editor SOP) --}}
    @stack('scripts')
</body>
</html>
