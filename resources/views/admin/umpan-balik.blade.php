@extends('layouts.admin')

@section('title', 'Umpan Balik DUDI - PKL.ID')

@section('content')
    <div class="space-y-5">
        <div>
            <p class="text-xs font-semibold text-slate-500">Admin <span class="px-1">/</span> Umpan Balik DUDI</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Umpan Balik DUDI</h1>
            <p class="mt-1 text-sm text-slate-500">Pantau apresiasi, saran, pelanggaran, dan masukan umum dari mitra.</p>
        </div>

        <section class="space-y-3">
            @forelse ($feedbacks as $feedback)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $feedback->kategori === 'Pelanggaran' ? 'bg-rose-100 text-rose-800' : ($feedback->kategori === 'Masukan untuk sekolah' ? 'bg-sky-100 text-sky-800' : ($feedback->kategori === 'Saran perbaikan' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800')) }}">{{ $feedback->kategori }}</span>
                            <h2 class="mt-2 text-sm font-extrabold text-slate-900">{{ $feedback->judul }}</h2>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $feedback->dudi?->nama_dudi ?? 'Mitra DUDI' }}
                                · {{ $feedback->siswa?->nama ?: $feedback->siswa?->user?->name ?: 'Masukan umum sekolah' }}
                                · {{ $feedback->penulis?->name ?? 'Pembimbing DUDI' }}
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
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center text-sm text-slate-500">Belum ada umpan balik DUDI.</div>
            @endforelse
        </section>
        <div>{{ $feedbacks->links() }}</div>
    </div>
@endsection
