@extends('layouts.guru')

@section('title', 'Tindak Lanjut Umpan Balik DUDI - PKL.ID')

@section('content')
    <div class="mx-auto max-w-7xl space-y-5">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div><p class="text-xs font-semibold text-slate-500">Guru <span class="px-1">/</span> Umpan Balik DUDI</p><h1 class="mt-1 text-2xl font-black text-slate-900">Tindak Lanjut Umpan Balik</h1><p class="mt-1 text-sm text-slate-500">Pilih nama siswa untuk melihat catatan dari mitra DUDI dan tindak lanjutnya.</p></div>
            <span class="rounded-full bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-800">{{ $newFeedbackCount }} belum dibaca</span>
        </header>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert"><ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <section aria-labelledby="feedback-siswa-heading" class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2"><h2 id="feedback-siswa-heading" class="text-sm font-extrabold text-slate-900">Umpan Balik per Siswa</h2><span class="text-[11px] font-semibold text-slate-500">{{ $siswas->total() }} siswa bimbingan</span></div>
            @forelse ($siswas as $siswa)
                <details class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 p-4 transition hover:bg-slate-50 sm:px-5 [&::-webkit-details-marker]:hidden">
                        <span class="flex min-w-0 items-center gap-3"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-extrabold text-indigo-700">{{ strtoupper(substr($siswa->nama, 0, 2)) }}</span><span class="min-w-0 text-left"><span class="block truncate text-sm font-extrabold text-slate-900">{{ $siswa->nama }}</span><span class="mt-0.5 block truncate text-[11px] text-slate-500">{{ $siswa->kelas }} {{ $siswa->jurusan }} · {{ $siswa->penempatans->first()?->dudi?->nama_dudi ?? 'Mitra belum ditetapkan' }}</span></span></span>
                        <span class="flex min-w-0 items-center gap-3"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-extrabold text-indigo-700">{{ strtoupper(substr($siswa->nama, 0, 2)) }}</span><span class="min-w-0 text-left"><span class="block truncate text-sm font-extrabold text-slate-900">{{ $siswa->nama }}</span><span class="mt-0.5 block truncate text-[11px] text-slate-500">{{ $siswa->kelas }} {{ $siswa->jurusan }} · {{ $siswa->dudi?->nama_dudi ?? 'Mitra belum ditetapkan' }}</span></span></span>                        <span class="flex shrink-0 items-center gap-3"><span class="rounded-full px-3 py-1 text-[10px] font-bold {{ $siswa->umpanBalikDudi->isNotEmpty() ? 'bg-slate-100 text-slate-700' : 'bg-slate-50 text-slate-500' }}">{{ $siswa->umpanBalikDudi->count() }} catatan</span><i class="fa-solid fa-chevron-down text-xs text-slate-400 transition group-open:rotate-180"></i></span>
                    </summary>
                    <div class="space-y-3 border-t border-slate-100 bg-slate-50/60 p-3 sm:p-4">
                        @forelse ($siswa->umpanBalikDudi as $feedback)
                            @include('guru.partials.dudi-feedback-card', ['feedback' => $feedback])
                        @empty
                            <p class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-xs text-slate-500">Belum ada umpan balik DUDI untuk {{ $siswa->nama }}.</p>
                        @endforelse
                    </div>
                </details>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Belum ada siswa bimbingan yang terhubung.</div>
            @endforelse
            @if ($siswas->hasPages())<div class="rounded-2xl border border-slate-200 bg-white p-4">{{ $siswas->links('shared.partials.numbered-pagination') }}</div>@endif
        </section>

        @if ($generalFeedbacks->total() > 0)
            <section aria-labelledby="feedback-umum-heading" class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2"><div><h2 id="feedback-umum-heading" class="text-sm font-extrabold text-slate-900">Masukan umum sekolah</h2><p class="mt-1 text-xs text-slate-500">Catatan DUDI yang tidak ditujukan kepada satu siswa tertentu.</p></div><span class="text-[11px] font-semibold text-slate-500">{{ $generalFeedbacks->total() }} catatan</span></div>
                <div class="flex flex-wrap items-center justify-between gap-2"><div><h2 id="feedback-umum-heading" class="text-sm font-extrabold text-slate-900">Masukan Umum untuk Sekolah</h2><p class="mt-1 text-xs text-slate-500">Catatan DUDI yang tidak ditujukan kepada satu siswa tertentu.</p></div><span class="text-[11px] font-semibold text-slate-500">{{ $generalFeedbacks->total() }} catatan</span></div>
                @foreach ($generalFeedbacks as $feedback)
                    @include('guru.partials.dudi-feedback-card', ['feedback' => $feedback])
                @endforeach
                @if ($generalFeedbacks->hasPages())<div class="rounded-2xl border border-slate-200 bg-white p-4">{{ $generalFeedbacks->links('shared.partials.numbered-pagination') }}</div>@endif
            </section>
        @endif
    </div>
@endsection
