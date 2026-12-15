@php
    $mobileSidebarItems = $items ?? [];
    $mobileSidebarActive = $activeProfile ?? true;
@endphp

<div id="{{ $id }}" class="fixed inset-0 z-[60] hidden {{ $breakpointVisibility }}" aria-hidden="true">
    <button type="button" data-mobile-sidebar-close class="absolute inset-0 h-full w-full bg-slate-950/55" aria-label="Tutup menu"></button>

    <aside role="dialog" aria-modal="true" aria-label="{{ $title }}" class="relative z-10 flex h-full w-[min(19rem,88vw)] flex-col border-r border-slate-700 bg-[#0F1E38] text-slate-200 shadow-2xl">
        <div class="flex items-center justify-between gap-3 border-b border-white/10 px-5 py-4">
            @include('layouts.partials.brand', ['href' => route($homeRoute), 'caption' => 'Portal Monitoring Vokasi'])
            <button type="button" data-mobile-sidebar-close aria-label="Tutup menu" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-slate-300 transition hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:outline-sky-300">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <nav aria-label="{{ $title }}" class="min-h-0 flex-1 space-y-1 overflow-y-auto p-3 text-sm font-semibold">
            <p class="px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $title }}</p>
            @foreach ($mobileSidebarItems as $item)
                @if (! ($item['requiresActiveProfile'] ?? false) || $mobileSidebarActive)
                    @php($activeRoutes = (array) ($item['active'] ?? $item['route']))
                    @php($isCurrent = request()->routeIs(...$activeRoutes))
                    <a href="{{ route($item['route']) }}" @if ($isCurrent) aria-current="page" @endif data-mobile-sidebar-link class="flex min-h-11 items-center gap-3 rounded-xl px-3.5 py-2.5 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-300 {{ $isCurrent ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        @if (! empty($item['icon']))
                            <i class="fa-solid {{ $item['icon'] }} w-4 shrink-0 text-center" aria-hidden="true"></i>
                        @endif
                        <span class="min-w-0 flex-1">{{ $item['label'] }}</span>
                        @if (($item['count'] ?? 0) > 0)
                            <span class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-extrabold leading-none text-white">{{ $item['count'] > 99 ? '99+' : $item['count'] }}</span>
                        @endif
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="shrink-0 space-y-3 border-t border-slate-700 bg-[#0A1527] p-4">
            @if (! empty($footerTitle))
                <div class="px-1 text-xs">
                    <p class="truncate font-bold text-white">{{ $footerTitle }}</p>
                    @if (! empty($footerCaption))
                        <p class="mt-0.5 text-[10px] text-slate-400">{{ $footerCaption }}</p>
                    @endif
                </div>
            @endif
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-xl border border-rose-500/20 bg-rose-500/10 px-3.5 py-2.5 text-sm font-bold text-rose-300 transition hover:bg-rose-500/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-300">
                    <i class="fa-solid fa-right-from-bracket w-4 text-center" aria-hidden="true"></i> Keluar
                </button>
            </form>
        </div>
    </aside>
</div>
