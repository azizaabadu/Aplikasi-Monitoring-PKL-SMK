<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Portal Admin - PKL.ID')</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
    }
    .content-scroll::-webkit-scrollbar {
      width: 7px;
      height: 7px;
    }
    .content-scroll::-webkit-scrollbar-track {
      background: #f1f5f9;
    }
    .content-scroll::-webkit-scrollbar-thumb {
      background: #cbd5e1;
      border-radius: 9999px;
    }
    .content-scroll::-webkit-scrollbar-thumb:hover {
      background: #94a3b8;
    }
  </style>
  <link rel="stylesheet" href="{{ asset('css/role-shell.css') }}?v={{ filemtime(public_path('css/role-shell.css')) }}">
</head>
fitur-ui-siswa
<body class="min-h-dvh overflow-x-hidden bg-[#F4F7FB] text-slate-800 antialiased">

<body class="role-glass-shell bg-[#F4F7FB] text-slate-800 antialiased overflow-hidden">
  @include('layouts.partials.mobile-menu-backdrop')
 main

  <div class="flex min-h-dvh w-full flex-col overflow-x-hidden lg:h-dvh lg:min-h-0 lg:flex-row lg:overflow-hidden">

    <!-- SIDEBAR ADMIN: Tetap diam & memenuhi tinggi layar -->
 fitur-ui-siswa
    <aside class="hidden w-64 shrink-0 select-none flex-col justify-between border-r border-slate-800 bg-[#0F1E38] text-white lg:flex lg:h-dvh">

    <aside id="mobile-navigation" data-mobile-menu class="fixed inset-y-0 left-0 z-50 flex h-screen w-72 shrink-0 -translate-x-full select-none flex-col justify-between border-r border-slate-800 bg-[#0F1E38] text-white transition-transform duration-300 lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:w-64 lg:translate-x-0"> main
      <div class="flex min-h-0 flex-1 flex-col">
        <!-- Brand Header -->
        <div class="px-5 py-4 border-b border-white/10">
          @include('layouts.partials.brand', ['href' => route('admin.dashboard'), 'caption' => 'Portal Monitoring Vokasi'])
        </div>

        <!-- Navigasi Sistem -->
        <nav class="min-h-0 flex-1 overflow-y-auto p-3 space-y-1 text-[11px] font-semibold">
          <div class="px-3 py-2 text-[9px] font-extrabold uppercase tracking-[0.14em] text-slate-400">
            NAVIGASI SISTEM
          </div>

          <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.dashboard') ? 'bg-sky-700 text-white font-bold shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }} transition">
            <i class="fa-solid fa-house w-4 text-center {{ request()->routeIs('admin.dashboard') ? 'text-sky-300' : 'text-slate-400' }}"></i>
            <span>Beranda / Dashboard</span>
          </a>

          <a href="{{ route('admin.accounts.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.accounts.*') ? 'bg-sky-700 text-white font-bold shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }} transition">
            <i class="fa-solid fa-users-gear w-4 text-center {{ request()->routeIs('admin.accounts.*') ? 'text-sky-300' : 'text-slate-400' }}"></i>
            <span>Manajemen Akun</span>
          </a>

          <a href="{{ route('admin.dudi-mou') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.dudi-mou') ? 'bg-sky-700 text-white font-bold shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }} transition">
            <i class="fa-solid fa-building w-4 text-center {{ request()->routeIs('admin.dudi-mou') ? 'text-sky-300' : 'text-slate-400' }}"></i>
            <span>Kemitraan DUDI &amp; MoU</span>
          </a>

          <a href="{{ route('admin.dudi-accounts') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.dudi-accounts*') ? 'bg-sky-700 text-white font-bold shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }} transition">
            <i class="fa-solid fa-user-group w-4 text-center {{ request()->routeIs('admin.dudi-accounts*') ? 'text-sky-300' : 'text-slate-400' }}"></i>
            <span>Akun per Peran</span>
          </a>

          <a href="{{ route('admin.feedback') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.feedback') ? 'bg-sky-700 text-white font-bold shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }} transition">
            <i class="fa-solid fa-message w-4 text-center {{ request()->routeIs('admin.feedback') ? 'text-sky-300' : 'text-slate-400' }}"></i>
            <span>Umpan Balik DUDI</span>
            @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['feedback'] ?? 0, 'menu' => 'feedback'])
          </a>

          <a href="{{ route('admin.monitoring-pembimbing') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.monitoring-pembimbing') ? 'bg-sky-700 text-white font-bold shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }} transition">
            <i class="fa-solid fa-clipboard-check w-4 text-center {{ request()->routeIs('admin.monitoring-pembimbing') ? 'text-sky-300' : 'text-slate-400' }}"></i>
            <span>Monitoring &amp; Pembimbing</span>
            @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['monitoring'] ?? 0, 'menu' => 'monitoring'])
          </a>

          <a href="{{ route('admin.manajemen-siswa') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.manajemen-siswa') ? 'bg-sky-700 text-white font-bold shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }} transition">
            <i class="fa-solid fa-user-graduate w-4 text-center {{ request()->routeIs('admin.manajemen-siswa') ? 'text-sky-300' : 'text-slate-400' }}"></i>
            <span>Manajemen Siswa &amp; Penempatan</span>
            @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['placement'] ?? 0, 'menu' => 'placement'])
          </a>
          <a href="{{ route('admin.rekapitulasi-nilai') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.rekapitulasi-nilai') ? 'bg-sky-700 text-white font-bold shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }} transition">
            <i class="fa-solid fa-award w-4 text-center {{ request()->routeIs('admin.rekapitulasi-nilai') ? 'text-sky-300' : 'text-slate-400' }}"></i>
            <span>Rekapitulasi Nilai</span>
            @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['assessment'] ?? 0, 'menu' => 'assessment'])
          </a>
          <a href="{{ route('sertifikat.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg {{ request()->routeIs('sertifikat.index') ? 'bg-sky-700 text-white font-bold shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }} transition"><i class="fa-solid fa-certificate w-4 text-center text-slate-400"></i><span>Sertifikat DUDI</span>@include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['certificate'] ?? 0, 'menu' => 'certificate'])</a>

          <details class="group" @if (request()->routeIs('admin.periode-pkl.page*')) open @endif>
            <summary class="flex cursor-pointer list-none items-center justify-between gap-2.5 rounded-lg px-3 py-2.5 text-slate-300 transition hover:bg-white/5 hover:text-white">
              <span class="flex items-center gap-2.5"><i class="fa-solid fa-gear w-4 text-center text-slate-400"></i><span>Pengaturan</span></span>
              <i class="fa-solid fa-chevron-down text-[9px] text-slate-400 transition group-open:rotate-180"></i>
            </summary>
            <div class="ml-5 mt-1 space-y-1 border-l border-white/10 pl-2">
              <a href="{{ route('admin.periode-pkl.page') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-[10px] {{ request()->routeIs('admin.periode-pkl.page*') ? 'bg-sky-700 text-white font-bold' : 'text-slate-300 hover:bg-white/5 hover:text-white' }} transition"><i class="fa-regular fa-calendar-days w-4 text-center text-slate-400"></i><span>Periode PKL</span></a>
            </div>
          </details>
        </nav>
      </div>

      <!-- Bagian Bawah Sidebar -->
      <div class="shrink-0 p-3 space-y-2 border-t border-white/10">
        <div class="px-3 py-2.5 rounded-lg bg-[#1B3661] border border-white/10 flex items-center gap-2.5">
          <div class="w-7 h-7 rounded-md bg-sky-500/20 text-sky-300 flex items-center justify-center text-xs shrink-0">
            <i class="fa-solid fa-graduation-cap"></i>
          </div>
          <div class="min-w-0">
            <div class="text-[11px] font-bold text-white truncate">{{ $sekolahAktif?->nama_sekolah ?? 'Sekolah belum diatur' }}</div>
            <div class="text-[9px] text-slate-300/80 truncate">NPSN: {{ $sekolahAktif?->npsn ?? '—' }}</div>
          </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="w-full px-3 py-2 rounded-lg bg-[#3B1D38] hover:bg-[#4E244A] border border-rose-400/20 text-rose-200 text-[11px] font-bold flex items-center justify-center gap-2 transition">
            <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i>
            <span>Keluar Sistem</span>
          </button>
        </form>
      </div>
    </aside>

    <!-- AREA KANAN: Topbar + Konten Utama (Hanya bagian ini yang bergerak/scroll) -->
    <div class="min-w-0 flex-1 bg-[#F4F7FB] lg:h-dvh lg:overflow-y-auto lg:overscroll-contain">

      <!-- TOPBAR ADMIN -->
fitur-ui-siswa
      <header class="sticky top-0 z-20 flex items-center justify-between gap-2 border-b border-slate-200/90 bg-white/95 px-3 py-2.5 backdrop-blur sm:gap-4 sm:px-5">
        <div class="flex shrink-0 items-center gap-2 lg:hidden">
          <button type="button" data-mobile-sidebar-toggle="mobile-sidebar-admin" aria-controls="mobile-sidebar-admin" aria-expanded="false" aria-label="Buka menu admin" class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-700 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-sky-600">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
          </button>
          <span class="text-sm font-black text-[#0F1E38]">PKL.ID</span>
        </div>
        <form method="GET" action="{{ route('search') }}" class="relative hidden min-w-0 w-full max-w-md flex-1 sm:block">

      <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200/90 px-3 sm:px-5 py-2.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-2.5">
          <button type="button" data-mobile-menu-toggle aria-controls="mobile-navigation" aria-expanded="false" aria-label="Buka menu navigasi" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:bg-slate-50 lg:hidden"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
          <a href="{{ route('admin.dashboard') }}" class="flex items-center lg:hidden"><img src="{{ asset('images/pkl-id-icon.svg') }}" alt="" aria-hidden="true" class="h-10 w-10 rounded-xl shadow-sm"></a>
        </div>
        <form method="GET" action="{{ route('search') }}" class="relative order-last w-full max-w-md sm:order-none sm:flex-1">
 main
          <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
          <input
            id="globalSearchInput"
            name="q"
            type="text"
            value="{{ request('q') }}"
            required
            minlength="2"
            placeholder="Cari siswa, NIS, mitra, logbook..."
            class="w-full pl-9 pr-4 py-1.5 bg-slate-100/80 hover:bg-slate-100 focus:bg-white border border-slate-200 rounded-lg text-xs text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition"
          >
        </form>

        <div class="flex shrink-0 items-center gap-1.5 sm:gap-2.5">
          <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-700 text-[10px] font-extrabold tracking-wide">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
            DAPODIK SINKRON
          </span>

          <div class="hidden md:inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 text-[10px] font-bold">
            <i class="fa-regular fa-calendar text-slate-400"></i>
            <span>T.A. {{ config('app.academic_year') }}</span>
            <i class="fa-solid fa-chevron-down text-[9px] text-slate-400 ml-0.5"></i>
          </div>

          <a href="{{ route('notifications') }}" aria-label="Buka notifikasi, {{ $jumlahPemberitahuanBelumDibaca ?? 0 }} pemberitahuan belum dibaca" class="relative w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-600 transition">
            <i class="fa-regular fa-bell text-xs"></i>
            @include('shared.partials.notification-count')
          </a>

          <div class="flex items-center gap-2.5 pl-2.5 border-l border-slate-200">
            <div class="text-right hidden lg:block leading-tight">
              <div class="text-[11px] font-extrabold text-slate-800">{{ auth()->user()->name ?? 'Administrator' }}</div>
              <div class="text-[9px] font-semibold text-slate-400">{{ \App\Models\User::ROLES[auth()->user()->peran] ?? 'Pengguna' }}</div>
            </div>
            <div class="w-8 h-8 rounded-full bg-[#13294B] text-white text-[11px] font-extrabold flex items-center justify-center">
              {{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'A', 0, 2)) }}
            </div>
          </div>
        </div>
      </header>

      @include('layouts.partials.mobile-sidebar', [
        'id' => 'mobile-sidebar-admin',
        'title' => 'Navigasi Sistem',
        'homeRoute' => 'admin.dashboard',
        'breakpointVisibility' => 'lg:hidden',
        'footerTitle' => 'SMK Negeri 1 Batam',
        'footerCaption' => 'NPSN: 10403982 • Terakreditasi',
        'items' => [
          ['route' => 'admin.dashboard', 'label' => 'Beranda / Dashboard', 'icon' => 'fa-house'],
          ['route' => 'admin.dudi-mou', 'label' => 'Kemitraan DUDI & MoU', 'icon' => 'fa-building'],
          ['route' => 'admin.accounts.index', 'active' => 'admin.accounts.*', 'label' => 'Manajemen Akun', 'icon' => 'fa-users-gear'],
          ['route' => 'admin.dudi-accounts', 'active' => 'admin.dudi-accounts*', 'label' => 'Akun per Peran', 'icon' => 'fa-user-group'],
          ['route' => 'admin.feedback', 'label' => 'Umpan Balik', 'icon' => 'fa-comment-dots'],
          ['route' => 'admin.monitoring-pembimbing', 'label' => 'Monitoring Pembimbing', 'icon' => 'fa-clipboard-check'],
          ['route' => 'admin.manajemen-siswa', 'label' => 'Manajemen Siswa', 'icon' => 'fa-user-graduate'],
          ['route' => 'admin.rekapitulasi-nilai', 'label' => 'Rekapitulasi Nilai', 'icon' => 'fa-chart-column'],
          ['route' => 'sertifikat.index', 'active' => 'sertifikat.*', 'label' => 'Sertifikat', 'icon' => 'fa-certificate'],
          ['route' => 'admin.periode-pkl.page', 'label' => 'Periode PKL', 'icon' => 'fa-calendar-days'],
        ],
      ])

      <!-- KONTEN UTAMA -->
      <main class="mx-auto w-full max-w-[1600px] space-y-4 p-3 sm:space-y-5 sm:p-5 lg:p-6">
        @yield('content')
      </main>
    </div>

  </div>

  <!-- MODAL INFORMASI UMUM (Pengganti alert biasa) -->
  <div id="infoModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-5 shadow-xl space-y-3">
      <div class="flex items-center justify-between gap-2">
        <h3 id="infoModalTitle" class="text-sm font-black text-slate-900">Informasi</h3>
        <button type="button" onclick="closeModal('infoModal')" class="text-slate-400 hover:text-slate-700">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>
      <p id="infoModalBody" class="text-xs text-slate-600 leading-relaxed"></p>
      <div class="flex justify-end pt-2">
        <button type="button" onclick="closeModal('infoModal')" class="px-4 py-2 rounded-xl bg-[#13294B] text-white text-xs font-extrabold">Mengerti</button>
      </div>
    </div>
  </div>

  <!-- TOAST NOTIFIKASI DI DALAM HALAMAN -->
  <div id="uiToast" class="fixed bottom-4 right-5 z-50 hidden bg-[#13294B] text-white px-4 py-2.5 rounded-xl shadow-lg border border-white/10 items-center gap-2 text-[11px] font-bold">
    <i class="fa-solid fa-circle-check text-emerald-400 text-xs"></i>
    <span id="uiToastText">Berhasil diproses.</span>
  </div>

  @stack('scripts')
  @vite('resources/js/app.js')
</body>
</html>
