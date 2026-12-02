@extends($layout)

@section('title', 'Notifikasi - PKL.ID')

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    <header>
        <h1 class="text-xl font-black text-slate-900">Notifikasi</h1>
        <p class="mt-1 text-sm text-slate-600">Pembaruan dan hal yang perlu ditindaklanjuti pada akun Anda.</p>
    </header>

    <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        @forelse ($notifications as $notification)
            <a id="{{ $notification['id'] ?? '' }}" href="{{ $notification['url'] }}" class="flex items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-sky-300 hover:bg-sky-50/40">
                <span class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-sky-50 text-sky-700">
                    <i class="fa-regular fa-bell text-xs" aria-hidden="true"></i>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-bold text-slate-900">{{ $notification['title'] }}</span>
                    <span class="mt-1 block text-xs leading-relaxed text-slate-600">{{ $notification['detail'] }}</span>
                    @if ($notification['time'])
                        <time class="mt-2 block text-[10px] text-slate-400">{{ $notification['time']->translatedFormat('d M Y, H:i') }}</time>
                    @endif
                </span>
                <i class="fa-solid fa-chevron-right mt-2 text-xs text-slate-400" aria-hidden="true"></i>
            </a>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center">
                <p class="text-sm font-bold text-slate-700">Belum ada notifikasi baru.</p>
                <p class="mt-1 text-xs text-slate-500">Pembaruan terkait akun Anda akan muncul di halaman ini.</p>
            </div>
        @endforelse
    </section>
</div>
@endsection
