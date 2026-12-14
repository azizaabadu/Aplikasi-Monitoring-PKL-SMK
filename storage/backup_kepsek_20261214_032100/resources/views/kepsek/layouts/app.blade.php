<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Kepala Sekolah') — Monitoring PKL SMK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased" x-data="{ sidebarOpen: false }">

<div class="min-h-screen flex">
    <div x-show="sidebarOpen" @click="sidebarOpen = false"
         class="fixed inset-0 z-20 bg-slate-900/50 lg:hidden" style="display: none;"></div>

    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-30 w-64 bg-slate-900 text-white transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static lg:inset-0 flex flex-col">
        <div class="px-6 py-5 border-b border-slate-800">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-blue-600 flex items-center justify-center font-bold text-white">PKL</div>
                <div>
                    <div class="font-semibold text-sm tracking-wide">Monitoring PKL</div>
                    <div class="text-xs text-slate-400">Panel Kepala Sekolah</div>
                </div>
            </div>
        </div>

        <nav class="flex-1 px-4 py-5 space-y-1.5 text-sm">
            @php
                $periodeQuery = request()->filled('periode_id') ? ['periode_id' => request('periode_id')] : [];
            @endphp

            <a href="{{ route('kepsek.dashboard', $periodeQuery) }}"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->routeIs('kepsek.dashboard') ? 'bg-blue-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                <span>Dashboard Sekolah</span>
            </a>

            <a href="{{ route('kepsek.penempatan.index', $periodeQuery) }}"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->routeIs('kepsek.penempatan.*') ? 'bg-blue-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                <span>Persetujuan Penempatan</span>
            </a>

            <a href="{{ route('kepsek.nilai.index', $periodeQuery) }}"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->routeIs('kepsek.nilai.*') ? 'bg-blue-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                <span>Rekap Nilai & Ekspor</span>
            </a>

            <a href="{{ route('kepsek.umpan-balik.index', $periodeQuery) }}"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg transition {{ request()->routeIs('kepsek.umpan-balik.*') ? 'bg-blue-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                <span>Umpan Balik DUDI</span>
            </a>
        </nav>

        <div class="p-4 border-t border-slate-800 text-xs text-slate-400 space-y-2">
            <div>
                <div class="font-medium text-slate-200">{{ auth()->user()->name ?? 'Kepala Sekolah' }}</div>
                <div class="mt-0.5">Peran: Kepala Sekolah</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full text-left text-rose-400 hover:text-rose-300 text-xs font-medium">
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
        <header class="bg-white border-b border-slate-200 px-4 sm:px-8 py-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div>
                    <h1 class="text-lg sm:text-xl font-bold text-slate-900">@yield('header', 'Dashboard Kepala Sekolah')</h1>
                    @hasSection('subheader')
                        <p class="text-xs sm:text-sm text-slate-500">@yield('subheader')</p>
                    @endif
                </div>
            </div>

            @isset($daftarPeriode)
                @if($daftarPeriode->isNotEmpty())
                    <form method="GET" action="{{ url()->current() }}" class="flex items-center gap-2">
                        @foreach(request()->except('periode_id') as $key => $val)
                            @if(is_scalar($val))
                                <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                            @endif
                        @endforeach
                        <label for="periode_id" class="text-xs font-medium text-slate-500">Periode:</label>
                        <select name="periode_id" id="periode_id" onchange="this.form.submit()"
                                class="text-sm rounded-lg border-slate-300 bg-slate-50 px-3 py-1.5 font-medium text-slate-700">
                            @foreach($daftarPeriode as $p)
                                <option value="{{ $p->id }}" {{ ($periodeAktif && $periodeAktif->id === $p->id) ? 'selected' : '' }}>
                                    {{ $p->tahun_ajaran }} ({{ ucfirst($p->status) }})
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif
            @endisset
        </header>

        <main class="flex-1 p-4 sm:p-8 max-w-7xl w-full mx-auto space-y-6">
            @if(session('success'))
                <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>
