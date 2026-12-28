@extends($layout)

@section('title', 'Pesan Pembimbing - Portal PKL')

@section('content')
@php $isParentViewer = auth()->user()->peran === 'orang_tua'; @endphp
<div class="mx-auto max-w-6xl space-y-6">
    <header class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <p class="text-sm font-semibold text-slate-500">Komunikasi</p>
        <h1 class="mt-1 text-2xl font-black text-slate-950">{{ $isParentViewer ? 'Pesan dengan pembimbing' : 'Pesan Orang Tua' }}</h1>
        <p class="mt-2 max-w-3xl text-sm leading-relaxed text-slate-700">
            Percakapan terpisah untuk setiap anak. Pesan hanya dapat dibaca oleh orang tua dan pembimbing yang dituju.
        </p>
    </header>

    @if ($isParentViewer)
        <section aria-labelledby="buat-percakapan" class="space-y-4">
            <div>
                <h2 id="buat-percakapan" class="text-lg font-extrabold text-slate-950">Hubungi pembimbing anak</h2>
                <p class="mt-1 text-sm text-slate-600">Pilih guru atau pembimbing di tempat PKL untuk memulai percakapan pribadi.</p>
            </div>
            @forelse ($children as $child)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-base font-extrabold text-slate-950">{{ $child['student']->nama }}</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $child['student']->kelas }} {{ $child['student']->jurusan }}</p>
                        </div>
                        <a href="{{ route('orangtua.anak', $child['student']) }}" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-bold text-sky-900 underline decoration-sky-300 underline-offset-4">Lihat detail anak</a>
                    </div>
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-bold text-slate-800">Guru pembimbing</p>
                                <p class="mt-1 text-sm text-slate-700">{{ $child['teacher']?->name ?? 'Belum ditetapkan' }}</p>
                            </div>
                            @if ($child['teacher'])
                                <a href="{{ route('orangtua.pesan.create', ['siswa' => $child['student'], 'recipientRole' => 'guru']) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 text-sm font-bold text-slate-800 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                                    <i class="fa-regular fa-comment-dots text-sky-700" aria-hidden="true"></i> Kirim pesan
                                </a>
                            @endif
                        </div>
                        <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-bold text-slate-800">Pembimbing tempat PKL</p>
                                <p class="mt-1 text-sm text-slate-700">{{ $child['dudi']?->name ?? 'Belum ada pembimbing aktif' }}</p>
                            </div>
                            @if ($child['dudi'])
                                <a href="{{ route('orangtua.pesan.create', ['siswa' => $child['student'], 'recipientRole' => 'dudi']) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 text-sm font-bold text-slate-800 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                                    <i class="fa-regular fa-comment-dots text-sky-700" aria-hidden="true"></i> Kirim pesan
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">Belum ada data anak yang terhubung ke akun ini.</p>
            @endforelse
        </section>
    @endif

    <section aria-labelledby="daftar-percakapan" class="space-y-4">
        <div>
            <h2 id="daftar-percakapan" class="text-lg font-extrabold text-slate-950">Riwayat percakapan</h2>
            <p class="mt-1 text-sm text-slate-600">Pesan terbaru tampil lebih dahulu.</p>
        </div>
        <div class="space-y-3">
            @forelse ($conversations as $conversation)
                @php
                    $isParent = (int) $conversation->orang_tua_id === (int) auth()->id();
                    $contactName = $isParent ? $conversation->penerima->name : $conversation->orangTua->name;
                    $contactRoleLabel = $isParent
                        ? ($conversation->peran_penerima === 'guru' ? 'Guru pembimbing' : 'Pembimbing tempat PKL')
                        : 'Orang tua/wali';
                @endphp
                <a href="{{ route($routePrefix.'.pesan.show', $conversation) }}" class="block rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-sky-300 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-950">{{ $conversation->siswa->nama }} <span class="font-medium text-slate-500">· {{ $contactRoleLabel }}</span></p>
                            <p class="mt-1 text-sm font-semibold text-slate-700">{{ $contactName }}</p>
                            <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-slate-600">{{ $conversation->latestMessage?->isi ?? 'Belum ada pesan.' }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <time class="text-xs text-slate-500">{{ $conversation->latestMessage?->created_at?->translatedFormat('d M Y, H:i') }}</time>
                            @if ($conversation->latestMessage && (int) $conversation->latestMessage->pengirim_id !== (int) auth()->id() && $conversation->latestMessage->dibaca_pada === null)
                                <span class="rounded-full bg-sky-100 px-2.5 py-1 text-xs font-bold text-sky-900">Pesan baru</span>
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <p class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-600">Belum ada percakapan. Pilih pembimbing di atas untuk memulai.</p>
            @endforelse
        </div>
        {{ $conversations->links() }}
    </section>
</div>
@endsection
