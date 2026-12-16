<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Portal Orang Tua - PKL.ID')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .parent-readable-content .text-xs { font-size: 0.875rem; line-height: 1.35rem; }
        .parent-readable-content [class~="text-[10px]"] { font-size: 0.75rem; line-height: 1rem; }
        .parent-readable-content [class~="text-[11px]"] { font-size: 0.8125rem; line-height: 1.25rem; }
    </style>
    <link rel="stylesheet" href="{{ asset('css/role-shell.css') }}?v={{ filemtime(public_path('css/role-shell.css')) }}">
</head>
 fitur-ui-siswa
<body class="bg-[#f4f7fb] text-slate-900 antialiased selection:bg-sky-500 selection:text-white">
    <div class="min-h-dvh overflow-x-hidden lg:flex lg:h-dvh lg:min-h-0 lg:overflow-hidden">
        
        <!-- SIDEBAR DESKTOP -->
        <aside class="hidden h-dvh w-64 shrink-0 flex-col justify-between border-r border-slate-800 bg-gradient-to-b from-[#0B172E] via-[#0F1E38] to-[#13294B] text-slate-300 shadow-xl lg:flex">

<body class="role-glass-shell bg-[#f4f7fb] text-slate-900 antialiased selection:bg-sky-500 selection:text-white">
    @include('layouts.partials.mobile-menu-backdrop')
    <div class="min-h-screen lg:flex lg:h-screen lg:overflow-hidden">
        
        <!-- SIDEBAR DESKTOP -->
        <aside id="mobile-navigation" data-mobile-menu class="fixed inset-y-0 left-0 z-50 flex h-screen w-72 shrink-0 -translate-x-full flex-col justify-between border-r border-slate-800 bg-gradient-to-b from-[#0B172E] via-[#0F1E38] to-[#13294B] text-slate-300 shadow-xl transition-transform duration-300 lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:w-64 lg:translate-x-0">
 main
            <div class="flex min-h-0 flex-1 flex-col gap-5 overflow-y-auto p-5">
                <!-- Brand Header -->
                @include('layouts.partials.brand', ['href' => route('orangtua.dashboard'), 'caption' => 'Portal Monitoring Vokasi'])

                <!-- Nav Menu -->
                <nav aria-label="Navigasi utama" class="space-y-1.5">
                    <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">Navigasi Utama</p>

                    <!-- 1. Beranda / Ringkasan -->
                    <a href="{{ route('orangtua.dashboard') }}"
                       @if (request()->routeIs('orangtua.dashboard')) aria-current="page" @endif
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-bold transition-all duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-300 {{ request()->routeIs('orangtua.dashboard') ? 'bg-sky-600 text-white shadow-lg shadow-sky-600/30 font-extrabold' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <i class="fa-solid fa-house w-4 text-center {{ request()->routeIs('orangtua.dashboard') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Home</span>
                    </a>

                    <!-- 2. Presensi & Kehadiran Ananda -->
                    <a href="{{ route('orangtua.kehadiran') }}"
                       @if (request()->routeIs('orangtua.kehadiran')) aria-current="page" @endif
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-bold transition-all duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-300 {{ request()->routeIs('orangtua.kehadiran') ? 'bg-sky-600 text-white shadow-lg shadow-sky-600/30 font-extrabold' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <i class="fa-regular fa-calendar-check w-4 text-center {{ request()->routeIs('orangtua.kehadiran') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Presensi</span>
                        @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['attendance'] ?? 0, 'menu' => 'attendance'])
                    </a>

                    <!-- 3. Logbook Aktivitas -->
                    <a href="{{ route('orangtua.logbook') }}"
                       @if (request()->routeIs('orangtua.logbook')) aria-current="page" @endif
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-bold transition-all duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-300 {{ request()->routeIs('orangtua.logbook') ? 'bg-sky-600 text-white shadow-lg shadow-sky-600/30 font-extrabold' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <i class="fa-solid fa-book-open w-4 text-center {{ request()->routeIs('orangtua.logbook') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Logbook</span>
                        @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['logbook'] ?? 0, 'menu' => 'logbook'])
                    </a>

                    <!-- 4. Evaluasi Nilai & Sertifikasi -->
                    <a href="{{ route('orangtua.penilaian') }}"
                       @if (request()->routeIs('orangtua.penilaian')) aria-current="page" @endif
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-bold transition-all duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-300 {{ request()->routeIs('orangtua.penilaian') ? 'bg-sky-600 text-white shadow-lg shadow-sky-600/30 font-extrabold' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <i class="fa-solid fa-award w-4 text-center {{ request()->routeIs('orangtua.penilaian') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Penilaian</span>
                        @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['assessment'] ?? 0, 'menu' => 'assessment'])
                    </a>
                    <a href="{{ route('sertifikat.index') }}"
                       @if (request()->routeIs('sertifikat.*')) aria-current="page" @endif
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-bold transition-all duration-150 {{ request()->routeIs('sertifikat.*') ? 'bg-sky-600 text-white shadow-lg shadow-sky-600/30 font-extrabold' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <i class="fa-solid fa-certificate w-4 text-center {{ request()->routeIs('sertifikat.*') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Sertifikat Digital</span>
                        @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['certificate'] ?? 0, 'menu' => 'certificate'])
                    </a>

                    <!-- 5. Informasi Mitra & Pembimbing -->
                    <a href="{{ route('orangtua.mitra') }}"
                       @if (request()->routeIs('orangtua.mitra')) aria-current="page" @endif
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-bold transition-all duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-300 {{ request()->routeIs('orangtua.mitra') ? 'bg-sky-600 text-white shadow-lg shadow-sky-600/30 font-extrabold' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <i class="fa-solid fa-building-user w-4 text-center {{ request()->routeIs('orangtua.mitra') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Mitra & Pembimbing</span>
                        @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['placement'] ?? 0, 'menu' => 'placement'])
                    </a>

                    <!-- 6. Pengaturan Akun Wali -->
                    <a href="{{ route('orangtua.pengaturan') }}"
                       @if (request()->routeIs('orangtua.pengaturan')) aria-current="page" @endif
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-bold transition-all duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-300 {{ request()->routeIs('orangtua.pengaturan') ? 'bg-sky-600 text-white shadow-lg shadow-sky-600/30 font-extrabold' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <i class="fa-solid fa-gear w-4 text-center {{ request()->routeIs('orangtua.pengaturan') ? 'text-white' : 'text-slate-400' }}"></i>
                        <span>Pengaturan</span>
                    </a>
                </nav>
            </div>

            <!-- Footer Sidebar Instansi -->
            <div class="shrink-0 space-y-3 border-t border-slate-800 bg-[#0B172E] p-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/10 text-white">
                        <i class="fa-solid fa-school text-xs text-sky-400"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        @if ($sekolahAktif)
                            <p class="truncate text-xs font-bold text-white">{{ $sekolahAktif->nama_sekolah }}</p>
                            <p class="text-[10px] text-slate-400">NPSN: {{ $sekolahAktif->npsn }}</p>
                        @endif
                    </div>
                </div>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl border border-rose-500/20 bg-rose-500/10 px-3 py-2.5 text-xs font-bold text-rose-300 transition hover:bg-rose-500/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-300">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        <span>Keluar Sistem</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- MAIN VIEWPORT WRAPPER -->
        <div class="flex min-h-dvh min-w-0 flex-1 flex-col lg:h-dvh lg:min-h-0">
            
            <!-- TOP NAVBAR -->
            <header class="sticky top-0 z-30 flex min-h-[70px] items-center justify-between gap-4 border-b border-slate-200 bg-white/95 px-4 py-3 shadow-sm backdrop-blur sm:px-6 lg:px-8">
                <button type="button" data-mobile-menu-toggle aria-controls="mobile-navigation" aria-expanded="false" aria-label="Buka menu navigasi" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:bg-slate-50 lg:hidden"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
                <!-- Mobile Brand -->
 fitur-ui-siswa
                <div class="flex shrink-0 items-center gap-2.5 lg:hidden">
                    <button type="button" data-mobile-sidebar-toggle="mobile-sidebar-orangtua" aria-controls="mobile-sidebar-orangtua" aria-expanded="false" aria-label="Buka menu orang tua" class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-700 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-sky-600">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                    <a href="{{ route('orangtua.dashboard') }}" class="flex items-center gap-2.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-sm">
                        <i class="fa-solid fa-graduation-cap text-xs"></i>
                    </div>
                    <span class="text-xs font-black text-[#0F1E38]">PKL.ID</span>
                    </a>
                </div>

                <a href="{{ route('orangtua.dashboard') }}" class="flex items-center lg:hidden">
                    <img src="{{ asset('images/pkl-id-icon.svg') }}" alt="" aria-hidden="true" class="h-10 w-10 rounded-xl shadow-sm">
                </a>
 main

                <!-- Current Context Tag -->
                <div class="hidden min-w-0 items-center gap-2 text-[11px] text-slate-500 sm:flex">
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 font-bold text-slate-700">
                        <i class="fa-solid fa-shield-halved text-sky-600"></i>
                        Portal Orang Tua / Wali
                    </span>
                </div>

                <!-- Right Profile / User -->
                <div class="ml-auto flex max-w-full flex-wrap items-center justify-end gap-3">
                    <form method="GET" action="{{ route('search') }}" class="order-last w-full md:order-none md:block md:w-64">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                        <input type="search" name="q" value="{{ request('q') }}" minlength="2" required placeholder="Cari siswa, mitra, atau logbook..." class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pl-9 pr-3 text-xs focus:border-sky-500 focus:bg-white focus:outline-none">
                    </form>
                    <a href="{{ route('notifications') }}" aria-label="Buka notifikasi, {{ $jumlahPemberitahuanBelumDibaca ?? 0 }} pemberitahuan belum dibaca" class="relative flex h-9 w-9 items-center justify-center rounded-xl bg-slate-50 text-slate-600 hover:bg-slate-100"><i class="fa-regular fa-bell"></i>@include('shared.partials.notification-count')</a>
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-tr from-[#0F1E38] to-[#1E3A6D] text-xs font-black text-white shadow-sm ring-2 ring-slate-100">
                        {{ collect(explode(' ', auth()->user()->name ?? 'Orang Tua'))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}
                    </div>
 fitur-ui-siswa
                    <div class="hidden max-w-40 min-w-0 text-left sm:block">
                        <p class="truncate text-xs font-extrabold leading-tight text-slate-900">{{ auth()->user()->name }}</p>

                    <div class="hidden text-left sm:block">
                        <p class="text-xs font-extrabold leading-tight text-slate-900">{{ auth()->user()->name }}</p>
 main
                        <p class="text-[10px] font-semibold text-sky-700">Orang tua / wali</p>
                    </div>
                </div>
            </header>

 fitur-ui-siswa
            @include('layouts.partials.mobile-sidebar', [
                'id' => 'mobile-sidebar-orangtua',
                'title' => 'Navigasi Utama',
                'homeRoute' => 'orangtua.dashboard',
                'breakpointVisibility' => 'lg:hidden',
                'footerTitle' => 'SMK Negeri 1 Batam',
                'footerCaption' => 'NPSN: 10403982 • Terakreditasi A',
                'items' => [
                    ['route' => 'orangtua.dashboard', 'label' => 'Beranda / Ringkasan', 'icon' => 'fa-house'],
                    ['route' => 'orangtua.kehadiran', 'label' => 'Presensi', 'icon' => 'fa-calendar-check', 'count' => $dashboardNavigationCounts['attendance'] ?? 0],
                    ['route' => 'orangtua.logbook', 'label' => 'Logbook', 'icon' => 'fa-book-open', 'count' => $dashboardNavigationCounts['logbook'] ?? 0],
                    ['route' => 'orangtua.penilaian', 'label' => 'Evaluasi & Nilai', 'icon' => 'fa-award', 'count' => $dashboardNavigationCounts['assessment'] ?? 0],
                    ['route' => 'sertifikat.index', 'active' => 'sertifikat.*', 'label' => 'Sertifikat Digital', 'icon' => 'fa-certificate', 'count' => $dashboardNavigationCounts['certificate'] ?? 0],
                    ['route' => 'orangtua.mitra', 'label' => 'Mitra & Pembimbing', 'icon' => 'fa-building-user', 'count' => $dashboardNavigationCounts['placement'] ?? 0],
                    ['route' => 'orangtua.pengaturan', 'label' => 'Pengaturan', 'icon' => 'fa-gear'],
                ],
            ])

            <!-- MOBILE HORIZONTAL SCROLL NAV -->
            <nav aria-label="Navigasi portal orang tua" class="hidden">
                <a href="{{ route('orangtua.dashboard') }}"
                   @if (request()->routeIs('orangtua.dashboard')) aria-current="page" @endif
                   class="whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-bold transition focus-visible:outline-2 focus-visible:outline-sky-700 {{ request()->routeIs('orangtua.dashboard') ? 'bg-[#0F1E38] text-white' : 'bg-slate-100 text-slate-600' }}">
                    Ringkasan
                </a>
                <a href="{{ route('orangtua.kehadiran') }}"
                   @if (request()->routeIs('orangtua.kehadiran')) aria-current="page" @endif
                   class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-bold transition focus-visible:outline-2 focus-visible:outline-sky-700 {{ request()->routeIs('orangtua.kehadiran') ? 'bg-[#0F1E38] text-white' : 'bg-slate-100 text-slate-600' }}">
                    Presensi
                    @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['attendance'] ?? 0, 'menu' => 'attendance'])
                </a>
                <a href="{{ route('orangtua.logbook') }}"
                   @if (request()->routeIs('orangtua.logbook')) aria-current="page" @endif
                   class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-bold transition focus-visible:outline-2 focus-visible:outline-sky-700 {{ request()->routeIs('orangtua.logbook') ? 'bg-[#0F1E38] text-white' : 'bg-slate-100 text-slate-600' }}">
                    Logbook
                    @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['logbook'] ?? 0, 'menu' => 'logbook'])
                </a>
                <a href="{{ route('orangtua.penilaian') }}"
                   @if (request()->routeIs('orangtua.penilaian')) aria-current="page" @endif
                   class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-bold transition focus-visible:outline-2 focus-visible:outline-sky-700 {{ request()->routeIs('orangtua.penilaian') ? 'bg-[#0F1E38] text-white' : 'bg-slate-100 text-slate-600' }}">
                    Evaluasi & Nilai
                    @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['assessment'] ?? 0, 'menu' => 'assessment'])
                </a>
                <a href="{{ route('sertifikat.index') }}"
                   @if (request()->routeIs('sertifikat.*')) aria-current="page" @endif
                   class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-bold transition {{ request()->routeIs('sertifikat.*') ? 'bg-[#0F1E38] text-white' : 'bg-slate-100 text-slate-600' }}">
                    Sertifikat
                    @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['certificate'] ?? 0, 'menu' => 'certificate'])
                </a>
                <a href="{{ route('orangtua.mitra') }}"
                   @if (request()->routeIs('orangtua.mitra')) aria-current="page" @endif
                   class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-bold transition focus-visible:outline-2 focus-visible:outline-sky-700 {{ request()->routeIs('orangtua.mitra') ? 'bg-[#0F1E38] text-white' : 'bg-slate-100 text-slate-600' }}">
                    Mitra & Pembimbing
                    @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['placement'] ?? 0, 'menu' => 'placement'])
                </a>
                <a href="{{ route('orangtua.pengaturan') }}"
                   @if (request()->routeIs('orangtua.pengaturan')) aria-current="page" @endif
                   class="whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-bold transition focus-visible:outline-2 focus-visible:outline-sky-700 {{ request()->routeIs('orangtua.pengaturan') ? 'bg-[#0F1E38] text-white' : 'bg-slate-100 text-slate-600' }}">
                    Pengaturan
                </a>
            </nav>
 main

            <!-- MAIN CONTENT AREA -->
            <main class="parent-readable-content flex-1 overflow-y-auto bg-gradient-to-br from-slate-50 via-slate-50 to-sky-50/60 p-4 sm:p-6 lg:p-8">
                @if (session('status'))
                    <div class="mb-6 flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800 shadow-sm">
                        <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @yield('content')
            </main>

        </div>
    </div>
    @vite('resources/js/app.js')
</body>
</html>
