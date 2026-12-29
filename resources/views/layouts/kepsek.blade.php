<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Portal Kepala Sekolah - PKL.ID')</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome CDN (Icon Lengkap) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Google Fonts Plus Jakarta Sans / Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
    <link rel="stylesheet" href="{{ asset('css/role-shell.css') }}?v={{ filemtime(public_path('css/role-shell.css')) }}">
</head>
<body class="role-glass-shell bg-slate-100 font-sans text-slate-900 antialiased overflow-hidden selection:bg-sky-500 selection:text-white">
  @include('layouts.partials.mobile-menu-backdrop')

  <div class="h-screen flex overflow-hidden">

    <!-- SIDEBAR NAVIGASI KIRI -->
    <aside id="mobile-navigation" data-mobile-menu class="fixed inset-y-0 left-0 z-50 flex h-dvh w-72 shrink-0 -translate-x-full flex-col justify-between border-r border-slate-800 bg-[#0F1E38] text-slate-300 transition-transform duration-300 lg:static lg:top-0 lg:z-30 lg:h-dvh lg:w-64 lg:translate-x-0">
      <div class="p-6 space-y-6 overflow-y-auto">
        <!-- Logo Portal -->
        @include('layouts.partials.brand', ['href' => route('kepsek.dashboard'), 'caption' => 'Portal Monitoring Vokasi'])
        <div class="mx-1 border-b border-slate-700/80" aria-hidden="true"></div>

        <!-- Menu Navigasi Sesuai PRD -->
        <nav class="space-y-1.5 text-xs font-semibold">
          <div class="text-[10px] uppercase tracking-wider text-slate-500 font-bold px-3 pb-1">Navigasi Kepala Sekolah</div>

          <!-- 1. Beranda / Dashboard -->
          <a href="{{ route('kepsek.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('kepsek.dashboard') ? 'bg-sky-600 text-white shadow-lg' : 'hover:bg-white/5 text-slate-300' }}">
            <i class="fa-solid fa-house w-4 text-center"></i>
            <span>Beranda / Dashboard</span>
          </a>

          <!-- 2. Persetujuan Penempatan (PRD T6) -->
          <a href="{{ route('kepsek.penempatan') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('kepsek.penempatan') ? 'bg-sky-600 text-white shadow-lg' : 'hover:bg-white/5 text-slate-300' }}">
            <i class="fa-solid fa-stamp w-4 text-center"></i>
            <span>Persetujuan Penempatan</span>
            @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['placement'] ?? 0, 'menu' => 'placement'])
          </a>

          <!-- 3. Monitoring Presensi & Kehadiran (PRD K1) -->
          <a href="{{ route('kepsek.monitoring') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('kepsek.monitoring') ? 'bg-sky-600 text-white shadow-lg' : 'hover:bg-white/5 text-slate-300' }}">
            <i class="fa-solid fa-fingerprint w-4 text-center"></i>
            <span>Monitoring Kehadiran</span>
            @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['monitoring'] ?? 0, 'menu' => 'monitoring'])
          </a>

          <a href="{{ route('kepsek.feedback') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('kepsek.feedback*') ? 'bg-sky-600 text-white shadow-lg' : 'hover:bg-white/5 text-slate-300' }}">
            <i class="fa-solid fa-message w-4 text-center"></i>
            <span>Umpan Balik DUDI</span>
            @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['feedback'] ?? 0, 'menu' => 'feedback'])
          </a>

          <!-- 4. Rekapitulasi Nilai & Kelulusan (PRD N6) -->
          <a href="{{ route('kepsek.penilaian') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('kepsek.penilaian') ? 'bg-sky-600 text-white shadow-lg' : 'hover:bg-white/5 text-slate-300' }}">
            <i class="fa-solid fa-award w-4 text-center"></i>
            <span>Rekapitulasi Nilai</span>
            @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['assessment'] ?? 0, 'menu' => 'assessment'])
          </a>

          <!-- 5. Data Mitra & DUDI -->
          <a href="{{ route('kepsek.mitra') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('kepsek.mitra') ? 'bg-sky-600 text-white shadow-lg' : 'hover:bg-white/5 text-slate-300' }}">
            <i class="fa-solid fa-building w-4 text-center"></i>
            <span>Data Mitra &amp; DUDI</span>
          </a>

          <!-- 6. Pengaturan Profil & Keamanan -->
          <a href="{{ route('kepsek.pengaturan') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('kepsek.pengaturan') ? 'bg-sky-600 text-white shadow-lg' : 'hover:bg-white/5 text-slate-300' }}">
            <i class="fa-solid fa-gear w-4 text-center"></i>
            <span>Pengaturan</span>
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

    <!-- KONTEN UTAMA (TERMASUK HEADER TOPBAR) -->
    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden">

      <!-- HEADER UTAMA -->
      <header class="sticky top-0 bg-white/95 backdrop-blur border-b border-slate-200/80 shrink-0 z-30 px-3 sm:px-6 py-2.5 flex flex-wrap items-center justify-between gap-3 shadow-sm">

        <!-- Sisi Kiri: Tombol Mobile Menu & Judul Panel -->
        <div class="flex items-center gap-3">
          <button type="button" data-mobile-menu-toggle aria-controls="mobile-navigation" aria-expanded="false" aria-label="Buka menu navigasi" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:bg-slate-50 lg:hidden">
            <i class="fa-solid fa-bars text-sm"></i>
          </button>
          <a href="{{ route('kepsek.dashboard') }}" class="flex items-center lg:hidden"><img src="{{ asset('images/pkl-id-icon.svg') }}" alt="" aria-hidden="true" class="h-10 w-10 rounded-xl shadow-sm"></a>
          <div class="hidden sm:block">
            <span class="text-xs font-black tracking-wider text-slate-900 uppercase">{{ $sekolahAktif?->nama_sekolah ?? 'Sekolah belum diatur' }}</span>
            <span class="hidden sm:inline-block ml-2 text-[10px] font-bold text-slate-400">| Panel Kepala Sekolah</span>
          </div>
        </div>

        <form method="GET" action="{{ route('search') }}" class="order-last w-full md:order-none md:ml-4 md:flex-1">
          <div class="relative w-full">
            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-slate-400" aria-hidden="true"></i>
            <input type="search" name="q" value="{{ request('q') }}" minlength="2" required placeholder="Cari siswa, mitra, atau tugas..." class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-11 pr-4 text-sm focus:border-sky-500 focus:bg-white focus:outline-none">
          </div>
        </form>

        <!-- Sisi Kanan: Periode Aktif & User Avatar -->
        <div class="flex items-center gap-3 shrink-0">
          <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 text-xs font-extrabold">
            <i class="fa-regular fa-calendar-days text-sky-600"></i>
            <span>TA {{ config('app.academic_year') }}</span>
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse ml-0.5" title="Periode Aktif"></span>
          </div>

          <a href="{{ route('notifications') }}" aria-label="Buka notifikasi, {{ $jumlahPemberitahuanBelumDibaca ?? 0 }} pemberitahuan belum dibaca" class="relative flex h-9 w-9 items-center justify-center rounded-xl bg-slate-50 text-slate-600 hover:bg-slate-100"><i class="fa-regular fa-bell"></i>@include('shared.partials.notification-count')</a>
          <div class="flex items-center gap-2.5 pl-3 border-l border-slate-200">
            <div class="w-8 h-8 rounded-xl bg-[#0F1E38] text-white flex items-center justify-center font-bold text-xs shadow-sm">
              KS
            </div>
            <div class="hidden md:block text-left">
              <div class="text-xs font-bold text-slate-800 leading-none">{{ auth()->user()->name ?? 'Drs. H. Sudirman, M.Pd' }}</div>
              <div class="text-[10px] text-slate-400 font-medium mt-0.5">Kepala Sekolah</div>
            </div>
          </div>
        </div>
      </header>

      @include('layouts.partials.mobile-sidebar', [
        'id' => 'mobile-sidebar-kepsek',
        'title' => 'Navigasi Kepala Sekolah',
        'homeRoute' => 'kepsek.dashboard',
        'breakpointVisibility' => 'lg:hidden',
        'footerTitle' => $sekolahAktif?->nama_sekolah ?? 'Sekolah belum diatur',
        'footerCaption' => $sekolahAktif?->npsn ? 'NPSN: ' . $sekolahAktif->npsn : 'Kepala Sekolah',
        'items' => [
          ['route' => 'kepsek.dashboard', 'label' => 'Beranda / Dashboard', 'icon' => 'fa-house'],
          ['route' => 'kepsek.penempatan', 'label' => 'Persetujuan Penempatan', 'icon' => 'fa-clipboard-check'],
          ['route' => 'kepsek.monitoring', 'label' => 'Monitoring Kehadiran', 'icon' => 'fa-chart-line'],
          ['route' => 'kepsek.feedback', 'label' => 'Umpan Balik DUDI', 'icon' => 'fa-comment-dots'],
          ['route' => 'kepsek.penilaian', 'label' => 'Rekapitulasi Nilai', 'icon' => 'fa-award'],
          ['route' => 'kepsek.mitra', 'label' => 'Data Mitra & DUDI', 'icon' => 'fa-building'],
          ['route' => 'kepsek.pengaturan', 'label' => 'Pengaturan', 'icon' => 'fa-gear'],
        ],
      ])

      <!-- Area Konten yang Bisa Di-scroll -->
      <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
        @yield('content')
        @include('layouts.partials.mobile-copyright')
      </main>

    </div>

  </div>

  @vite('resources/js/app.js')
  @stack('scripts')
</body>
</html>