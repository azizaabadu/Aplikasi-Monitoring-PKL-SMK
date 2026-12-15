@extends('layouts.admin')

@section('title', 'Umpan Balik DUDI - PKL.ID')

@section('content')
    <div class="space-y-5">
        <div>
            <p class="text-xs font-semibold text-slate-500">Admin <span class="px-1">/</span> Umpan Balik DUDI</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Umpan Balik DUDI</h1>
            <p class="mt-1 text-sm text-slate-500">Pilih nama mitra untuk melihat apresiasi, saran, atau laporan terhadap siswa.</p>
            <p class="mt-2 text-xs font-semibold text-slate-500">{{ $feedbackCount }} catatan dari {{ $dudis->count() }} mitra</p>
        </div>

        <section class="space-y-3" aria-label="Umpan balik dikelompokkan menurut mitra">
            @forelse ($dudis as $dudi)
                <details class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 px-5 py-4 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-600">
                        <span><strong class="text-sm text-slate-900">{{ $dudi->nama_dudi }}</strong><span class="ml-2 text-xs text-slate-500">{{ $dudi->feedback->count() }} catatan</span></span>
                        <span class="text-xs font-semibold text-sky-700">Klik untuk melihat umpan balik</span>
                    </summary>
                    <div class="space-y-3 border-t border-slate-100 bg-slate-50/70 p-4 sm:p-5">
                        @forelse ($dudi->feedback as $feedback)
                            <article class="rounded-xl border border-slate-200 bg-white p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $feedback->kategori === 'Pelanggaran' ? 'bg-rose-100 text-rose-800' : ($feedback->kategori === 'Masukan untuk sekolah' ? 'bg-sky-100 text-sky-800' : ($feedback->kategori === 'Saran perbaikan' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800')) }}">{{ $feedback->kategori }}</span>
                                        <h2 class="mt-2 text-sm font-extrabold text-slate-900">{{ $feedback->judul }}</h2>
                                        <p class="mt-1 text-xs text-slate-500">Siswa: {{ $feedback->siswa?->nama ?: $feedback->siswa?->user?->name ?: 'Masukan umum sekolah' }} · {{ $feedback->penulis?->name ?? 'Pembimbing DUDI' }}</p>
                                    </div>
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-bold text-slate-700">{{ ucfirst($feedback->status) }}</span>
                                </div>
                                @if ($feedback->tingkat)<p class="mt-3 text-xs font-bold text-rose-700">Tingkat pelanggaran: <span class="capitalize">{{ $feedback->tingkat }}</span></p>@endif
                                <p class="mt-3 whitespace-pre-line text-xs leading-relaxed text-slate-700">{{ $feedback->deskripsi }}</p>
                                @if ($feedback->catatan_tindak_lanjut)<p class="mt-3 rounded-xl bg-sky-50 p-3 text-xs text-sky-900"><strong>Catatan tindak lanjut:</strong> {{ $feedback->catatan_tindak_lanjut }}</p>@endif
                            </article>
                        @empty
                            <p class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-6 text-center text-sm text-slate-500">Belum ada umpan balik dari mitra ini.</p>
                        @endforelse
                    </div>
                </details>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center text-sm text-slate-500">Belum ada mitra DUDI untuk sekolah ini.</div>
            @endforelse
            @if ($generalFeedback->isNotEmpty())
                <details class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4"><strong class="text-sm text-slate-900">Masukan umum untuk sekolah</strong><span class="text-xs text-slate-500">{{ $generalFeedback->count() }} catatan</span></summary>
                    <div class="space-y-3 border-t border-slate-100 bg-slate-50/70 p-4 sm:p-5">
                        @foreach ($generalFeedback as $feedback)
                            <article class="rounded-xl border border-slate-200 bg-white p-4"><div class="flex flex-wrap justify-between gap-2"><div><span class="rounded-full bg-sky-100 px-2.5 py-1 text-[10px] font-bold text-sky-800">{{ $feedback->kategori }}</span><h2 class="mt-2 text-sm font-extrabold text-slate-900">{{ $feedback->judul }}</h2><p class="mt-1 text-xs text-slate-500">{{ $feedback->penulis?->name ?? 'Pembimbing DUDI' }}</p></div><span class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-bold text-slate-700">{{ ucfirst($feedback->status) }}</span></div><p class="mt-3 whitespace-pre-line text-xs leading-relaxed text-slate-700">{{ $feedback->deskripsi }}</p></article>
                        @endforeach
                    </div>
                </details>
            @endif
        </section>
    </div>
@endsection
