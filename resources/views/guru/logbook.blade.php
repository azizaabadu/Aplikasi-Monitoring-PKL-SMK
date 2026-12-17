@extends('layouts.guru')

@section('title', 'Logbook Siswa - PKL.ID')

@section('content')
<div class="space-y-5">
    @if (session('status'))
        <div role="status" class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs font-semibold text-emerald-800"><i class="fa-solid fa-circle-check text-emerald-600"></i><span>{{ session('status') }}</span></div>
    @endif
    @if (session('error') || $errors->any())
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800">
            <p class="font-bold">Catatan belum tersimpan.</p>
            @if (session('error'))<p class="mt-1">{{ session('error') }}</p>@endif
            @if ($errors->any())<ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
        </div>
    @endif

    <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
        <div>
            <h1 class="text-xl font-black text-slate-900">Logbook Siswa Bimbingan</h1>
            <p class="mt-1 max-w-3xl text-xs leading-relaxed text-slate-500">Pantau pengisian kegiatan harian siswa bimbingan Anda, tinjau status pengesahan DUDI, dan berikan komentar pembinaan sesuai PRD L4.</p>
        </div>
        <div class="w-fit rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs font-bold text-indigo-700">Guru Pembimbing: {{ $guru->nama ?? auth()->user()->name }}</div>
    </header>

    <section aria-label="Ringkasan status logbook" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
            <span class="rounded-xl bg-indigo-600 px-3 py-1.5 text-white">Semua ({{ $totalLogbooks }})</span>
            <span class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-1.5 text-amber-700">Menunggu DUDI ({{ $pendingLogbooks }})</span>
            <span class="rounded-xl border border-orange-200 bg-orange-50 px-3 py-1.5 text-orange-700">Perlu Revisi ({{ $rejectedLogbooks }})</span>
            <span class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-emerald-700">Disahkan DUDI ({{ $approvedLogbooks }})</span>

        </div>
        <span class="text-[11px] font-semibold text-slate-400">Total: {{ $totalStudents }} Siswa Bimbingan</span>
    </section>

    <section aria-label="Jurnal siswa bimbingan" class="space-y-3">
        @forelse ($siswas as $siswa)
            <details class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 p-4 transition hover:bg-slate-50 sm:px-5 [&::-webkit-details-marker]:hidden">
                    <span class="flex min-w-0 items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-extrabold text-indigo-700">{{ strtoupper(substr($siswa->nama, 0, 2)) }}</span>
                        <span class="min-w-0 text-left"><span class="block truncate text-sm font-extrabold text-slate-900">{{ $siswa->nama }}</span><span class="mt-0.5 block truncate text-[11px] text-slate-500">{{ $siswa->penempatans->first()?->dudi?->nama_dudi ?? 'Mitra belum ditetapkan' }} · {{ $siswa->kelas }} {{ $siswa->jurusan }}</span></span>
                        <span class="min-w-0 text-left"><span class="block truncate text-sm font-extrabold text-slate-900">{{ $siswa->nama }}</span><span class="mt-0.5 block truncate text-[11px] text-slate-500">{{ $siswa->dudi?->nama_dudi ?? 'Mitra belum ditetapkan' }} · {{ $siswa->kelas }} {{ $siswa->jurusan }}</span></span>
                    </span>
                    <span class="flex shrink-0 items-center gap-3"><span class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-bold text-slate-600">{{ $siswa->jurnals->count() }} Jurnal</span><i class="fa-solid fa-chevron-down text-xs text-slate-400 transition group-open:rotate-180"></i></span>
                </summary>

                <div class="space-y-3 border-t border-slate-100 bg-slate-50/60 p-3 sm:p-4">
                    @forelse ($siswa->jurnals as $logbook)
                        <article class="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
                            <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
                                <div><h3 class="text-xs font-extrabold text-slate-900">{{ $logbook->tanggal?->translatedFormat('l, d F Y') }}</h3><p class="mt-1 text-[10px] text-slate-500">Jam kerja: {{ $logbook->jam_mulai ? substr($logbook->jam_mulai, 0, 5) : '—' }}–{{ $logbook->jam_selesai ? substr($logbook->jam_selesai, 0, 5) : '—' }} WIB @if ($logbook->terlambat)<span class="ml-1 font-bold text-rose-600">· Diisi terlambat</span>@endif</p></div>
                                @if ($logbook->status === 'Disetujui')<span class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[10px] font-bold text-emerald-700"><i class="fa-solid fa-circle-check mr-1"></i>Disahkan DUDI</span>@elseif ($logbook->status === 'Ditolak')<span class="rounded-full border border-orange-200 bg-orange-50 px-3 py-1 text-[10px] font-bold text-orange-700"><i class="fa-solid fa-rotate-left mr-1"></i>Perlu Revisi</span>@else<span class="rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-[10px] font-bold text-amber-700"><i class="fa-solid fa-clock mr-1"></i>Menunggu DUDI</span>@endif
                            </div>

                            <dl class="grid gap-3 text-xs md:grid-cols-3">
                                <div class="rounded-xl bg-slate-50 p-3"><dt class="mb-1 font-bold text-slate-700">Kegiatan</dt><dd class="whitespace-pre-line leading-relaxed text-slate-600">{{ $logbook->kegiatan }}</dd></div>
                                <div class="rounded-xl bg-slate-50 p-3"><dt class="mb-1 font-bold text-slate-700">Hasil / Capaian</dt><dd class="whitespace-pre-line leading-relaxed text-slate-600">{{ $logbook->hasil ?: 'Tidak ada catatan.' }}</dd></div>
                                <div class="rounded-xl bg-slate-50 p-3"><dt class="mb-1 font-bold text-slate-700">Kendala &amp; Solusi</dt><dd class="whitespace-pre-line leading-relaxed text-slate-600">{{ $logbook->kendala ?: 'Tidak ada kendala.' }}</dd></div>
                            </dl>

                            @if ($logbook->catatan_pembimbing)<p class="rounded-xl border border-orange-100 bg-orange-50/70 p-3 text-xs text-orange-800"><strong>Catatan Pembimbing DUDI:</strong> {{ $logbook->catatan_pembimbing }}</p>@endif
                            @if ($logbook->catatan_guru)<p class="rounded-xl border border-sky-100 bg-sky-50 p-3 text-xs text-sky-800"><strong>Catatan Guru:</strong> {{ $logbook->catatan_guru }}</p>@endif

                            <form action="{{ route('guru.logbook.komentar', $logbook) }}" method="POST" class="flex flex-col gap-2 pt-1 sm:flex-row sm:items-center">
                                @csrf
                                <label for="komentar-guru-{{ $logbook->id }}" class="sr-only">Catatan pembinaan guru</label>
                                <input id="komentar-guru-{{ $logbook->id }}" type="text" name="komentar_guru" value="{{ old('komentar_guru', $logbook->catatan_guru) }}" placeholder="Tulis arahan pembinaan untuk jurnal ini..." class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs focus:border-indigo-500 focus:outline-none">
                                <button type="submit" class="shrink-0 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-slate-800"><i class="fa-solid fa-comment-dots mr-1"></i>Simpan Catatan</button>
                            </form>
                        </article>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-xs text-slate-500">Belum ada jurnal dari {{ $siswa->nama }}.</p>
                    @endforelse
                </div>
            </details>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center"><i class="fa-solid fa-users text-2xl text-slate-300"></i><p class="mt-2 text-sm font-bold text-slate-700">Belum ada siswa bimbingan</p><p class="mt-1 text-xs text-slate-500">Siswa yang terhubung ke akun Anda akan muncul di sini.</p></div>
        @endforelse
    </section>

    @if ($siswas->hasPages())
        <div class="rounded-2xl border border-slate-200 bg-white p-4">{{ $siswas->links('shared.partials.numbered-pagination') }}</div>
    @endif
</div>
@endsection
