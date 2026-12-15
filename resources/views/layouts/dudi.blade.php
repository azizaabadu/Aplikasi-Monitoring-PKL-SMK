<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Portal DUDI - PKL.ID')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/role-shell.css') }}?v={{ filemtime(public_path('css/role-shell.css')) }}">
</head>
 fitur-ui-siswa
<body class="h-dvh overflow-hidden bg-slate-100 font-sans text-slate-900 antialiased">
    @php($dudiProfile = auth()->user()->dudiProfiles->firstWhere('aktif', true) ?? auth()->user()->dudiProfiles->first())
    <div class="flex h-dvh min-h-0 overflow-hidden">
        <aside class="hidden h-dvh w-64 shrink-0 flex-col justify-between border-r border-slate-800 bg-[#0F1E38] text-slate-300 lg:flex">

<body class="role-glass-shell h-screen overflow-hidden bg-slate-100 font-sans text-slate-900 antialiased">
    @include('layouts.partials.mobile-menu-backdrop')
    @php($dudiProfile = auth()->user()->dudiProfiles->firstWhere('aktif', true) ?? auth()->user()->dudiProfiles->first())
    <div class="flex h-screen min-h-0 overflow-hidden">
        <aside id="mobile-navigation" data-mobile-menu class="fixed inset-y-0 left-0 z-50 flex h-screen w-72 shrink-0 -translate-x-full flex-col justify-between border-r border-slate-800 bg-[#0F1E38] text-slate-300 transition-transform duration-300 lg:sticky lg:top-0 lg:z-auto lg:h-full lg:w-64 lg:translate-x-0">
 main
            <div class="flex min-h-0 flex-1 flex-col p-5">
                @include('layouts.partials.brand', ['href' => route('dudi.dashboard'), 'caption' => 'Portal Monitoring Vokasi'])

                <div class="mt-7 min-h-0 flex-1 overflow-y-auto">
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">Menu Pembimbing DUDI</p>
                    <nav class="space-y-1.5 text-xs font-semibold">
                        @foreach ([
                            ['dudi.dashboard', 'Beranda / Dashboard', 'fa-house', null],
                            ['dudi.penempatan', 'Konfirmasi Penempatan', 'fa-clipboard-check', 'penempatan'],
                            ['dudi.logbook', 'Pengesahan Logbook', 'fa-book-open', 'logbook'],
                            ['dudi.kehadiran', 'Riwayat Check-in', 'fa-fingerprint', 'kehadiran'],
                            ['dudi.feedback', 'Umpan Balik & Masalah', 'fa-triangle-exclamation', 'feedback'],
                            ['dudi.penilaian', 'Penilaian Lapangan', 'fa-award', 'penilaian'],
                            ['dudi.sertifikat', 'Sertifikat Siswa', 'fa-certificate', null],
                            ['dudi.pengaturan', 'Pengaturan', 'fa-gear', null],
                        ] as [$routeName, $label, $icon, $countKey])
                            @if ($dudiProfile?->aktif || $routeName === 'dudi.dashboard')
                                <a href="{{ route($routeName) }}" class="flex items-center justify-between gap-3 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs($routeName) ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                                    <span class="flex min-w-0 items-center gap-3">
                                        <i class="fa-solid {{ $icon }} w-4 shrink-0 text-center" aria-hidden="true"></i>
                                        <span>{{ $label }}</span>
                                    </span>
                                    @if ($countKey !== null && ($dudiNavigationCounts[$countKey] ?? 0) > 0)
                                        <span data-dudi-menu-count="{{ $countKey }}" aria-label="{{ $dudiNavigationCounts[$countKey] }} item" class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-rose-500 px-1 text-[9px] font-extrabold leading-none text-white">
                                            {{ $dudiNavigationCounts[$countKey] > 99 ? '99+' : $dudiNavigationCounts[$countKey] }}
                                        </span>
                                    @endif
                                </a>
                            @endif
                        @endforeach
                    </nav>
                </div>
            </div>
            <div class="shrink-0 space-y-3 border-t border-slate-800 p-4">
                <div class="px-2 text-xs">
                    <p class="truncate font-bold text-white">{{ $dudiProfile?->nama_dudi ?? 'Mitra DUDI' }}</p>
                    <p class="text-[10px] text-slate-400">Pembimbing Lapangan</p>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-3 rounded-xl bg-rose-500/10 px-3.5 py-2.5 text-xs font-bold text-rose-300 transition hover:bg-rose-500/20">
                        <i class="fa-solid fa-right-from-bracket w-4 text-center" aria-hidden="true"></i> Keluar Aplikasi
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex h-full min-h-0 min-w-0 flex-1 flex-col overflow-y-auto">
fitur-ui-siswa
            <header class="sticky top-0 z-20 flex items-center justify-between gap-2 border-b border-slate-200 bg-white px-3 py-3.5 sm:gap-4 sm:px-6">
                <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                    <button type="button" data-mobile-sidebar-toggle="mobile-sidebar-dudi" aria-controls="mobile-sidebar-dudi" aria-expanded="false" aria-label="Buka menu DUDI" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-700 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-sky-600 lg:hidden">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-700 lg:hidden"><i class="fa-solid fa-graduation-cap"></i></div>
                    <div class="min-w-0">
            <header class="sticky top-0 z-30 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-white/95 px-3 py-2.5 shadow-sm backdrop-blur sm:px-6">
                <div class="flex min-w-0 items-center gap-2.5">
                    <button type="button" data-mobile-menu-toggle aria-controls="mobile-navigation" aria-expanded="false" aria-label="Buka menu navigasi" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:bg-slate-50 lg:hidden"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
                    <a href="{{ route('dudi.dashboard') }}" class="flex items-center lg:hidden"><img src="{{ asset('images/pkl-id-icon.svg') }}" alt="" aria-hidden="true" class="h-10 w-10 rounded-xl shadow-sm"></a>
                    <div class="hidden sm:block">
 main
                        <p class="text-xs font-bold text-slate-800">Portal Penilaian &amp; Monitoring PKL</p>
                        <p class="truncate text-[10px] text-slate-500">{{ $dudiProfile?->nama_dudi ?? 'Pembimbing DUDI' }}</p>
                    </div>
                </div>
                <form method="GET" action="{{ route('search') }}" class="order-last min-w-0 w-full max-w-md lg:order-none lg:block">
                    <label for="globalSearchInput" class="sr-only">Cari data</label>
                    <input id="globalSearchInput" name="q" type="search" value="{{ request('q') }}" minlength="2" required placeholder="Cari siswa, mitra, atau logbook..." class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-xs focus:border-sky-500 focus:bg-white focus:outline-none">
                </form>
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('notifications') }}" aria-label="Buka notifikasi, {{ $jumlahPemberitahuanBelumDibaca ?? 0 }} notifikasi masuk" class="relative flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-slate-600 transition hover:bg-slate-200"><i class="fa-regular fa-bell"></i>@include('shared.partials.notification-count')</a>
                    <div class="hidden max-w-36 min-w-0 text-right sm:block">
                        <p class="truncate text-xs font-extrabold text-slate-900">{{ auth()->user()->name }}</p>
                        <p class="text-[10px] text-slate-500">Pembimbing DUDI</p>
                    </div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-sky-100 text-xs font-bold text-sky-800">
                        {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </div>
                </div>
            </header>

fitur-ui-siswa
            @include('layouts.partials.mobile-sidebar', [
                'id' => 'mobile-sidebar-dudi',
                'title' => 'Menu Pembimbing DUDI',
                'homeRoute' => 'dudi.dashboard',
                'breakpointVisibility' => 'lg:hidden',
                'footerTitle' => $dudiProfile?->nama_dudi ?? 'Mitra DUDI',
                'footerCaption' => 'Pembimbing Lapangan',
                'activeProfile' => (bool) $dudiProfile?->aktif,
                'items' => [
                    ['route' => 'dudi.dashboard', 'label' => 'Beranda / Dashboard', 'icon' => 'fa-house'],
                    ['route' => 'dudi.penempatan', 'label' => 'Konfirmasi Penempatan', 'icon' => 'fa-clipboard-check', 'requiresActiveProfile' => true, 'count' => $dudiNavigationCounts['penempatan'] ?? 0],
                    ['route' => 'dudi.logbook', 'label' => 'Pengesahan Logbook', 'icon' => 'fa-book-open', 'requiresActiveProfile' => true, 'count' => $dudiNavigationCounts['logbook'] ?? 0],
                    ['route' => 'dudi.kehadiran', 'label' => 'Riwayat Check-in', 'icon' => 'fa-fingerprint', 'requiresActiveProfile' => true, 'count' => $dudiNavigationCounts['kehadiran'] ?? 0],
                    ['route' => 'dudi.feedback', 'label' => 'Umpan Balik & Masalah', 'icon' => 'fa-triangle-exclamation', 'requiresActiveProfile' => true, 'count' => $dudiNavigationCounts['feedback'] ?? 0],
                    ['route' => 'dudi.penilaian', 'label' => 'Penilaian Lapangan', 'icon' => 'fa-award', 'requiresActiveProfile' => true, 'count' => $dudiNavigationCounts['penilaian'] ?? 0],
                    ['route' => 'dudi.sertifikat', 'label' => 'Sertifikat Siswa', 'icon' => 'fa-certificate', 'requiresActiveProfile' => true],
                    ['route' => 'dudi.pengaturan', 'label' => 'Pengaturan', 'icon' => 'fa-gear', 'requiresActiveProfile' => true],
                ],
            ])

            <nav class="hidden" aria-label="Navigasi Pembimbing DUDI">
                @foreach ([
                    ['dudi.dashboard', 'Beranda'],
                    ['dudi.penempatan', 'Penempatan'],
                    ['dudi.logbook', 'Logbook'],
                    ['dudi.kehadiran', 'Check-in'],
                    ['dudi.feedback', 'Umpan Balik'],
                    ['dudi.penilaian', 'Penilaian'],
                    ['dudi.sertifikat', 'Sertifikat'],
                    ['dudi.pengaturan', 'Pengaturan'],
                ] as [$routeName, $label])
                    @if ($dudiProfile?->aktif || $routeName === 'dudi.dashboard')
                    <a href="{{ route($routeName) }}" class="shrink-0 rounded-lg px-3 py-2 text-[11px] font-bold {{ request()->routeIs($routeName) ? 'bg-sky-700 text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</a>
                    @endif
                    ['dudi.dashboard', 'Beranda', null],
                    ['dudi.penempatan', 'Penempatan', 'penempatan'],
                    ['dudi.logbook', 'Logbook', 'logbook'],
                    ['dudi.kehadiran', 'Check-in', 'kehadiran'],
                    ['dudi.feedback', 'Umpan Balik', 'feedback'],
                    ['dudi.penilaian', 'Penilaian', 'penilaian'],
                    ['dudi.sertifikat', 'Sertifikat', null],
                    ['dudi.pengaturan', 'Pengaturan', null],
                ] as [$routeName, $label, $countKey])
                    <a href="{{ route($routeName) }}" class="flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-2 text-[11px] font-bold {{ request()->routeIs($routeName) ? 'bg-sky-700 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                        {{ $label }}
                        @if ($countKey !== null && ($dudiNavigationCounts[$countKey] ?? 0) > 0)
                            <span data-dudi-menu-count="{{ $countKey }}" aria-label="{{ $dudiNavigationCounts[$countKey] }} item" class="flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[8px] font-extrabold leading-none text-white">
                                {{ $dudiNavigationCounts[$countKey] > 99 ? '99+' : $dudiNavigationCounts[$countKey] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </nav>
            main

            <main class="w-full min-w-0 flex-1 p-3 sm:p-6 lg:p-8">
                @if (session('status'))
                    <div class="mb-5 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>{{ session('status') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        <p class="font-bold">Periksa kembali data yang diisi.</p>
                        <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
    @vite('resources/js/app.js')
    @stack('scripts')
</body>
</html>
