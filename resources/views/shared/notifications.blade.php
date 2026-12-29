@extends($layout)

@section('title', 'Notifikasi - PKL.ID')

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 text-sm font-bold text-sky-800 underline underline-offset-4 hover:text-sky-600 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-sky-700">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        Kembali
    </a>

    <header class="rounded-2xl bg-gradient-to-r from-[#0F1E38] to-[#1E3A6D] p-5 text-white shadow-lg shadow-slate-200 sm:p-6">
        <h1 class="text-xl font-black">Notifikasi</h1>
        <p class="mt-1 text-sm text-sky-100">Pembaruan dan hal yang perlu ditindaklanjuti pada akun Anda.</p>
    </header>

    <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        @forelse ($notifications as $notification)
            @php
                $isUrgent = ($notification['severity'] ?? null) === 'urgent';
                $notificationClasses = $isUrgent ? 'border-rose-200 bg-rose-50/50 hover:border-rose-300' : 'border-slate-200 hover:border-sky-300 hover:bg-sky-50/40';
                $iconClasses = $isUrgent ? 'bg-rose-100 text-rose-700' : 'bg-sky-50 text-sky-700';
            @endphp
            <a id="{{ $notification['id'] ?? '' }}" href="{{ $notification['url'] }}" class="flex items-start gap-3 rounded-xl border p-4 transition {{ $notificationClasses }}">
                <span class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $iconClasses }}">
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
            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/80 p-8 text-center">
                <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-white text-sky-700 shadow-sm">
                    <i class="fa-regular fa-bell text-lg" aria-hidden="true"></i>
                </span>
                <p class="text-sm font-bold text-slate-700">Belum ada notifikasi baru.</p>
                <p class="mt-1 text-xs text-slate-500">Pembaruan terkait akun Anda akan muncul di halaman ini.</p>
            </div>
        @endforelse
    </section>
</div>
@endsection
