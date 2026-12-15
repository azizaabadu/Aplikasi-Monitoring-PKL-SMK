<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Portal PKL.ID - Vokasi Nasional')</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome CDN (Icon Lengkap) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Google Fonts Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        @keyframes pkl-radar-wave {
            0% { opacity: .72; transform: scale(.55); }
            100% { opacity: 0; transform: scale(1.45); }
        }
        .radar-pulse-ring {
            animation: pkl-radar-wave 2.4s ease-out infinite;
            transform-origin: center;
        }
        .radar-pulse-ring-delayed { animation-delay: 1.2s; }
        @media (prefers-reduced-motion: reduce) {
            .radar-pulse-ring { animation: none; opacity: .35; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/role-shell.css') }}?v={{ filemtime(public_path('css/role-shell.css')) }}">
</head>
 fitur-ui-siswa
<body class="min-h-dvh overflow-x-hidden bg-slate-100 font-sans text-slate-900 antialiased lg:h-dvh lg:overflow-hidden">

  <div class="flex min-h-dvh flex-col overflow-x-hidden lg:h-dvh lg:min-h-0 lg:flex-row lg:overflow-hidden">

    <!-- SIDEBAR NAVIGASI KIRI (TETAP DIAM SAAT KONTEN DI-SCROLL) -->
    <aside class="hidden h-dvh w-64 shrink-0 flex-col justify-between border-r border-slate-800 bg-[#0F1E38] text-slate-300 lg:flex">
      <div class="flex min-h-0 flex-1 flex-col gap-6 overflow-y-auto p-6">

<body class="role-glass-shell h-dvh overflow-hidden bg-slate-100 font-sans text-slate-900 antialiased">
  @include('layouts.partials.mobile-menu-backdrop')

  <div class="flex h-dvh min-h-0 overflow-hidden">

    <!-- SIDEBAR NAVIGASI KIRI (TETAP DIAM SAAT KONTEN DI-SCROLL) -->
    <aside id="mobile-navigation" data-mobile-menu class="fixed inset-y-0 left-0 z-50 flex h-dvh w-72 shrink-0 -translate-x-full flex-col justify-between border-r border-slate-800 bg-[#0F1E38] text-slate-300 transition-transform duration-300 lg:sticky lg:top-0 lg:z-30 lg:h-dvh lg:w-64 lg:translate-x-0">
      <div class="min-h-0 flex-1 p-6 space-y-6 overflow-y-auto">
 main
        <!-- Logo Portal -->
        @include('layouts.partials.brand', ['href' => route('siswa.dashboard'), 'caption' => 'Portal Monitoring Vokasi'])

        <!-- Menu Navigasi -->
        <nav class="space-y-1.5 text-xs font-semibold">
          <div class="text-[10px] uppercase tracking-wider text-slate-500 font-bold px-3 pb-1">Navigasi Siswa</div>

          <a href="{{ route('siswa.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('siswa.dashboard') ? 'bg-sky-600 text-white shadow-lg' : 'hover:bg-white/5 text-slate-300' }}">
            <i class="fa-solid fa-house w-4 text-center"></i> Beranda / Dashboard
          </a>
          <a href="{{ route('siswa.checkin') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('siswa.checkin') ? 'bg-sky-600 text-white shadow-lg' : 'hover:bg-white/5 text-slate-300' }}">
            <i class="fa-solid fa-fingerprint w-4 text-center"></i> Presensi & Kehadiran
            @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['attendance'] ?? 0, 'menu' => 'attendance'])
          </a>
          <a href="{{ route('siswa.logbook') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('siswa.logbook') ? 'bg-sky-600 text-white shadow-lg' : 'hover:bg-white/5 text-slate-300' }}">
            <i class="fa-solid fa-book-open w-4 text-center"></i> Logbook PKL
            @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['logbook'] ?? 0, 'menu' => 'logbook'])
          </a>
          <a href="{{ route('siswa.penempatan') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('siswa.penempatan') ? 'bg-sky-600 text-white shadow-lg' : 'hover:bg-white/5 text-slate-300' }}">
            <i class="fa-solid fa-building w-4 text-center"></i> Penempatan PKL
            @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['placement'] ?? 0, 'menu' => 'placement'])
          </a>
          <a href="{{ route('siswa.penilaian') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('siswa.penilaian', 'sertifikat.index') ? 'bg-sky-600 text-white shadow-lg' : 'hover:bg-white/5 text-slate-300' }}">
            <i class="fa-solid fa-award w-4 text-center"></i> Penilaian & Sertifikat
            @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['assessment'] ?? 0, 'menu' => 'assessment'])
          </a>
          <a href="{{ route('siswa.laporan') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('siswa.laporan') ? 'bg-sky-600 text-white shadow-lg' : 'hover:bg-white/5 text-slate-300' }}">
            <i class="fa-solid fa-file-pdf w-4 text-center"></i> Laporan & Rekapitulasi
          </a>
          <a href="{{ route('siswa.pengaturan') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('siswa.pengaturan') ? 'bg-sky-600 text-white shadow-lg' : 'hover:bg-white/5 text-slate-300' }}">
            <i class="fa-solid fa-gear w-4 text-center"></i> Pengaturan
          </a>
        </nav>
      </div>

      <!-- Footer Sidebar (Info Sekolah & Tombol Keluar) -->
      <div class="p-6 space-y-4 border-t border-slate-800 bg-[#0A1527] shrink-0">
        <div class="text-xs">
          @if ($sekolahAktif)
            <div class="font-extrabold text-white">{{ $sekolahAktif->nama_sekolah }}</div>
            <div class="text-[10px] text-slate-400">NPSN: {{ $sekolahAktif->npsn }}</div>
          @endif
        </div>
        <form action="{{ route('logout') }}" method="POST">
          @csrf
          <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/20 font-bold text-xs transition flex items-center justify-center gap-2">
            <i class="fa-solid fa-right-from-bracket"></i> Keluar / Log Out
          </button>
        </form>
      </div>
    </aside>

    <!-- KONTEN UTAMA (TERMASUK HEADER DINAMIS) -->
 fitur-ui-siswa
    <div class="flex min-h-dvh min-w-0 flex-1 flex-col lg:h-dvh lg:min-h-0 lg:overflow-y-auto lg:overscroll-contain">

      <!-- HEADER UTAMA -->
      <header class="sticky top-0 z-30 flex shrink-0 items-center justify-between gap-2 border-b border-slate-200/80 bg-white px-3 py-2.5 shadow-sm sm:gap-4 sm:px-6 sm:py-3.5">

    <div class="flex h-dvh min-h-0 min-w-0 flex-1 flex-col overflow-hidden">

      <!-- HEADER UTAMA -->
      <header class="sticky top-0 bg-white/95 backdrop-blur border-b border-slate-200/80 shrink-0 z-30 px-3 sm:px-6 py-2.5 flex flex-wrap items-center justify-between gap-3 shadow-sm"> main
        @php($siswaProfile = auth()->user()?->siswa)

        <div class="flex min-w-0 items-center gap-2.5">
          <button type="button" data-mobile-menu-toggle aria-controls="mobile-navigation" aria-expanded="false" aria-label="Buka menu navigasi" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:bg-slate-50 lg:hidden">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
          </button>
          <a href="{{ route('siswa.dashboard') }}" class="flex flex-col items-center gap-0.5 lg:hidden">
            <img src="{{ asset('images/pkl-id-icon.svg') }}" alt="" aria-hidden="true" class="h-9 w-9 rounded-xl shadow-sm">
          </a>
        </div>

        <!-- 1. Kotak Pencarian Global -->
 fitur-ui-siswa
        <div class="flex shrink-0 items-center gap-2 lg:hidden">
          <button type="button" data-mobile-sidebar-toggle="mobile-sidebar-siswa" aria-controls="mobile-sidebar-siswa" aria-expanded="false" aria-label="Buka menu siswa" class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-700 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-sky-600">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
          </button>
          <a href="{{ route('siswa.dashboard') }}" class="text-sm font-black text-[#0F1E38]">PKL.ID</a>
        </div>
        <form method="GET" action="{{ route('search') }}" class="relative hidden min-w-0 max-w-md flex-1 sm:block">

        <form method="GET" action="{{ route('search') }}" class="order-last relative w-full max-w-md sm:order-none sm:flex-1">
 main
          <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
            <i class="fa-solid fa-magnifying-glass text-xs"></i>
          </span>
          <input type="search" name="q" value="{{ request('q') }}" minlength="2" required placeholder="Cari riwayat logbook, umpan balik, atau tugas PKL..." class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:outline-none focus:border-sky-500 focus:bg-white transition" />
        </form>

        <!-- 2. Navigasi Kanan Header -->
        <div class="flex shrink-0 items-center gap-2 sm:gap-3">

          <!-- Indikator Tahun Ajaran / Periode PKL -->
          <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 text-xs font-extrabold">
            <i class="fa-regular fa-calendar-days text-sky-600"></i>
            <span>TA {{ config('app.academic_year') }}</span>
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse ml-0.5" title="Periode Aktif"></span>
          </div>

          <a href="{{ route('notifications') }}" aria-label="Buka notifikasi, {{ $jumlahPemberitahuanBelumDibaca ?? 0 }} pemberitahuan belum dibaca" class="relative w-10 h-10 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-600 flex items-center justify-center transition">
            <i class="fa-regular fa-bell"></i>
            @include('shared.partials.notification-count')
          </a>

          <!-- Profil Pengguna / Siswa -->
          <a href="{{ route('siswa.penempatan') }}" class="flex items-center gap-2.5 pl-2 py-1 rounded-xl hover:bg-slate-50 transition border border-transparent hover:border-slate-200">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-600 to-[#0F1E38] text-white font-black text-xs flex items-center justify-center shadow-sm">
              {{ strtoupper(substr(auth()->user()->name ?? 'S', 0, 1)) }}
            </div>
            <div class="hidden md:block text-left">
              <div class="text-xs font-extrabold text-slate-900 leading-tight">{{ auth()->user()->name ?? 'Siswa' }}</div>
              <div class="text-[10px] font-bold text-sky-700">{{ auth()->user()?->siswa?->jurusan ?? 'Siswa' }}</div>
            </div>
          </a>

        </div>
      </header>

      @include('layouts.partials.mobile-sidebar', [
        'id' => 'mobile-sidebar-siswa',
        'title' => 'Navigasi Siswa',
        'homeRoute' => 'siswa.dashboard',
        'breakpointVisibility' => 'lg:hidden',
        'footerTitle' => 'SMK Negeri 1 Batam',
        'footerCaption' => 'NPSN: 10403982 • Terakreditasi',
        'items' => [
          ['route' => 'siswa.dashboard', 'label' => 'Beranda / Dashboard', 'icon' => 'fa-house'],
          ['route' => 'siswa.checkin', 'label' => 'Presensi & Kehadiran', 'icon' => 'fa-fingerprint', 'count' => $dashboardNavigationCounts['attendance'] ?? 0],
          ['route' => 'siswa.logbook', 'label' => 'Logbook PKL', 'icon' => 'fa-book-open', 'count' => $dashboardNavigationCounts['logbook'] ?? 0],
          ['route' => 'siswa.penempatan', 'label' => 'Penempatan PKL', 'icon' => 'fa-building', 'count' => $dashboardNavigationCounts['placement'] ?? 0],
          ['route' => 'siswa.penilaian', 'active' => ['siswa.penilaian', 'sertifikat.*'], 'label' => 'Penilaian & Sertifikat', 'icon' => 'fa-award', 'count' => $dashboardNavigationCounts['assessment'] ?? 0],
          ['route' => 'siswa.laporan', 'label' => 'Laporan & Rekapitulasi', 'icon' => 'fa-file-pdf'],
          ['route' => 'siswa.pengaturan', 'label' => 'Pengaturan', 'icon' => 'fa-gear'],
        ],
      ])

      <!-- KONTEN UTAMA HALAMAN -->
 fitur-ui-siswa
      <main class="min-w-0 flex-1 p-3 sm:p-6 lg:p-8">

      <main class="min-h-0 min-w-0 flex-1 overflow-y-auto overscroll-contain p-4 sm:p-6 lg:p-8">
 main
        @yield('content')
      </main>

    </div>
  </div>

  @stack('scripts')
  @vite('resources/js/app.js')
</body>
</html>
