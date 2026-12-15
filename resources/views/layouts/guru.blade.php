<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard Guru Pembimbing - PKL.ID')</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/role-shell.css') }}?v={{ filemtime(public_path('css/role-shell.css')) }}">
</head>
<body class="role-glass-shell bg-slate-100 font-sans antialiased text-slate-900">
    @include('layouts.partials.mobile-menu-backdrop')
    <div class="flex h-dvh min-h-0 overflow-hidden">
        <!-- Sidebar Guru Pembimbing -->
        <aside id="mobile-navigation" data-mobile-menu class="fixed inset-y-0 left-0 z-50 flex h-dvh w-72 shrink-0 -translate-x-full flex-col justify-between border-r border-slate-800 bg-[#0F1E38] text-slate-300 transition-transform duration-300 lg:sticky lg:top-0 lg:z-auto lg:h-dvh lg:w-64 lg:translate-x-0">
            <div class="flex min-h-0 flex-1 flex-col gap-6 p-5">
                <!-- Brand / Logo -->
                @include('layouts.partials.brand', ['href' => route('guru.dashboard'), 'caption' => 'Portal Monitoring Vokasi'])

                <!-- Navigasi Menu Sesuai Desain -->
               <nav class="min-h-0 flex-1 space-y-1 overflow-y-auto text-xs font-semibold">
                    <a href="{{ route('guru.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('guru.dashboard') ? 'bg-sky-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300' }}">
                        <i class="fa-solid fa-chart-pie w-4 text-center"></i>
                        <span>Beranda / Dashboard</span>
                    </a>
                    <a href="{{ route('guru.presensi') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('guru.presensi') ? 'bg-sky-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300' }}">
                        <i class="fa-solid fa-clipboard-user w-4 text-center"></i>
                        <span>Presensi &amp; Kehadiran</span>
                        @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['attendance'] ?? 0, 'menu' => 'attendance'])
                    </a>
                    <a href="{{ route('guru.logbook') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('guru.logbook') ? 'bg-sky-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300' }}">
                        <i class="fa-solid fa-book-open w-4 text-center"></i>
                        <span>Logbook Siswa</span>
                        @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['logbook'] ?? 0, 'menu' => 'logbook'])
                    </a>
                    <a href="{{ route('guru.feedback') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('guru.feedback*') ? 'bg-sky-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300' }}">
                        <i class="fa-solid fa-message w-4 text-center"></i>
                        <span>Tindak Lanjut Umpan Balik</span>
                        @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['feedback'] ?? 0, 'menu' => 'feedback'])
                    </a>
                    <a href="{{ route('guru.siswa-dudi') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('guru.siswa-dudi') ? 'bg-sky-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300' }}">
                        <i class="fa-solid fa-users-rectangle w-4 text-center"></i>
                        <span>Siswa Bimbingan</span>
                    </a>
                    <a href="{{ route('guru.pesan.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('guru.pesan.*') ? 'bg-sky-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300' }}">
                        <i class="fa-regular fa-comment-dots w-4 text-center"></i>
                        <span>Pesan Orang Tua</span>
                        @if (($unreadParentMessageCount ?? 0) > 0)
                            <span class="ml-auto rounded-full bg-rose-500 px-2 py-0.5 text-[10px] font-extrabold text-white">{{ $unreadParentMessageCount > 99 ? '99+' : $unreadParentMessageCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('guru.penilaian') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('guru.penilaian', 'sertifikat.index') ? 'bg-sky-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300' }}">
                        <i class="fa-solid fa-award w-4 text-center"></i>
                        <span>Penilaian &amp; Sertifikat</span>
                        @include('shared.partials.menu-count', ['count' => $dashboardNavigationCounts['assessment'] ?? 0, 'menu' => 'assessment'])
                    </a>
                    <a href="{{ route('guru.laporan') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('guru.laporan') ? 'bg-sky-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300' }}">
                        <i class="fa-solid fa-file-lines w-4 text-center"></i>
                        <span>Laporan &amp; Rekapitulasi</span>
                    </a>
                    <a href="{{ route('guru.pengaturan') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('guru.pengaturan') ? 'bg-sky-600 text-white shadow-sm' : 'hover:bg-slate-800 text-slate-300' }}">
                        <i class="fa-solid fa-gear w-4 text-center"></i>
                        <span>Pengaturan</span>
                    </a>
                </nav>
            </div>

            <!-- Footer Sidebar & Logout -->
            <div class="shrink-0 p-4 border-t border-slate-800 space-y-3">
                <div class="px-2 text-[11px] text-slate-400">
                    @if ($sekolahAktif)
                        <div class="font-bold text-slate-300">{{ $sekolahAktif->nama_sekolah }}</div>
                        <div>NPSN: {{ $sekolahAktif->npsn }}</div>
                    @endif
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-3 px-3.5 py-2 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 text-xs font-bold transition">
                        <i class="fa-solid fa-right-from-bracket w-4 text-center"></i>
                        <span>Keluar / Log Out</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="min-h-0 min-w-0 flex-1 flex flex-col overflow-y-auto overscroll-contain">
            <!-- Topbar -->
            <header class="sticky top-0 z-30 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white/95 px-3 py-2.5 shadow-sm backdrop-blur sm:px-6">
                <div class="flex min-w-0 items-center gap-2.5">
                    <button type="button" data-mobile-menu-toggle aria-controls="mobile-navigation" aria-expanded="false" aria-label="Buka menu navigasi" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:bg-slate-50 lg:hidden"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
                    <a href="{{ route('guru.dashboard') }}" class="flex items-center lg:hidden"><img src="{{ asset('images/pkl-id-icon.svg') }}" alt="" aria-hidden="true" class="h-10 w-10 rounded-xl shadow-sm"></a>
                </div>
                <form method="GET" action="{{ route('search') }}" class="order-last w-full sm:order-none sm:w-1/3">
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-2.5 text-slate-400 text-xs"></i>
                        <input name="q" type="text" value="{{ request('q') }}" minlength="2" required placeholder="Cari siswa, mitra, logbook..." class="w-full bg-slate-100 text-xs rounded-xl pl-9 pr-4 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500/20 border border-slate-200">
                    </div>
                </form>
                <div class="flex items-center gap-4">
                    <span class="bg-sky-50 text-sky-700 text-xs font-bold px-3 py-1 rounded-full border border-sky-100">
                        <i class="fa-solid fa-calendar-days mr-1.5"></i> TA {{ config('app.academic_year') }}
                    </span>
                    <a href="{{ route('notifications') }}" aria-label="Buka notifikasi, {{ $jumlahPemberitahuanBelumDibaca ?? 0 }} pemberitahuan belum dibaca" class="relative w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-600 text-xs font-bold hover:bg-slate-200">
                        <i class="fa-regular fa-bell"></i>
                        @include('shared.partials.notification-count')
                    </a>
                    <div class="flex items-center gap-3 border-l pl-4 border-slate-200">
                        <div class="text-right">
                            <div class="text-xs font-black text-slate-900">{{ auth()->user()->name ?? 'Guru Pembimbing' }}</div>
                            <div class="text-[10px] text-slate-400">Guru Pembimbing</div>
                        </div>
                        <div class="w-9 h-9 rounded-full bg-sky-100 text-sky-700 font-bold flex items-center justify-center text-xs">
                            {{ substr(auth()->user()->name ?? 'G', 0, 1) }}
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="p-6">
                @yield('content')
            </main>
        </div>
    </div>

    @vite('resources/js/app.js')

</body>
</html>
