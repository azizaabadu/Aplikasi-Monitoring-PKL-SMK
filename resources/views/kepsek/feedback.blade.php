@extends('layouts.kepsek')

@section('title', 'Pemantauan Umpan Balik DUDI - PKL.ID')

@section('content')
    <div class="mx-auto max-w-7xl space-y-5">
        <div>
            <p class="text-xs font-semibold text-slate-500">Kepala Sekolah <span class="px-1">/</span> Umpan Balik DUDI</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Pemantauan Umpan Balik DUDI</h1>
            <p class="mt-1 text-sm text-slate-500">Pantau tindak lanjut untuk siswa dan tangani masukan yang ditujukan kepada sekolah.</p>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="space-y-4">
            @forelse ($feedbacks as $feedback)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $feedback->kategori === 'Pelanggaran' ? 'bg-rose-100 text-rose-800' : ($feedback->kategori === 'Masukan untuk sekolah' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800') }}">{{ $feedback->kategori }}</span>
                            <h2 class="mt-2 text-sm font-extrabold text-slate-900">{{ $feedback->judul }}</h2>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $feedback->dudi?->nama_dudi }} ·
                                @if ($feedback->siswa)
                                    <a href="{{ route('kepsek.siswa', $feedback->siswa) }}" class="font-semibold hover:text-sky-700 hover:underline">{{ $feedback->siswa->nama ?: $feedback->siswa->user?->name ?? 'Siswa' }}</a>
                                @else
                                    Masukan umum sekolah
                                @endif
                            </p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-bold text-slate-700">{{ ucfirst($feedback->status) }}</span>
                    </div>
                    @if ($feedback->tingkat)
                        <p class="mt-3 text-xs font-bold text-rose-700">Tingkat pelanggaran: <span class="capitalize">{{ $feedback->tingkat }}</span></p>
                    @endif
                    <p class="mt-3 whitespace-pre-line text-xs leading-relaxed text-slate-700">{{ $feedback->deskripsi }}</p>
                    @if ($feedback->catatan_tindak_lanjut)
                        <p class="mt-3 rounded-xl bg-sky-50 p-3 text-xs text-sky-900"><strong>Catatan tindak lanjut:</strong> {{ $feedback->catatan_tindak_lanjut }}</p>
                    @endif
                    @if ($feedback->siswa_id === null && $feedback->penempatan_id === null && $feedback->status === 'baru' && in_array(strtolower((string) $feedback->kategori), ['masukan untuk sekolah', 'apresiasi'], true))
                        <form method="POST" action="{{ route('kepsek.feedback.update', $feedback) }}" class="mt-4">
                            @csrf
                            <button type="submit" class="rounded-lg bg-sky-700 px-3 py-2 text-xs font-bold text-white hover:bg-sky-800">Tandai sudah dibaca</button>
                        </form>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center text-sm text-slate-500">Belum ada umpan balik DUDI.</div>
            @endforelse
        </section>
        <div>{{ $feedbacks->links() }}</div>
    </div>
@endsection
