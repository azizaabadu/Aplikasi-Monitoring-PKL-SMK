@extends('layouts.guru')

@section('title', 'Tindak Lanjut Umpan Balik DUDI - PKL.ID')

@section('content')
    <div class="mx-auto max-w-7xl space-y-5">
        <div>
            <p class="text-xs font-semibold text-slate-500">Guru <span class="px-1">/</span> Umpan Balik DUDI</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Tindak Lanjut Umpan Balik</h1>
            <p class="mt-1 text-sm text-slate-500">Catatan untuk siswa bimbingan Anda dan masukan umum untuk sekolah.</p>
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
                            <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $feedback->kategori === 'Pelanggaran' ? 'bg-rose-100 text-rose-800' : ($feedback->kategori === 'Saran perbaikan' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">{{ $feedback->kategori }}</span>
                            <h2 class="mt-2 text-sm font-extrabold text-slate-900">{{ $feedback->judul }}</h2>
                            <p class="mt-1 text-xs text-slate-500">{{ $feedback->siswa?->nama ?: $feedback->siswa?->user?->name ?: 'Masukan umum sekolah' }} · {{ $feedback->dudi?->nama_dudi }}</p>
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

                    @if ($feedback->status === 'baru' && in_array($feedback->kategori, ['Apresiasi', 'Masukan untuk sekolah'], true))
                        <form method="POST" action="{{ route('guru.feedback.update', $feedback) }}" class="mt-4">
                            @csrf
                            <input type="hidden" name="status" value="dibaca">
                            <button type="submit" class="rounded-lg bg-sky-700 px-3 py-2 text-xs font-bold text-white hover:bg-sky-800">Tandai sudah dibaca</button>
                        </form>
                    @elseif ($feedback->status === 'baru' && in_array($feedback->kategori, ['Saran perbaikan', 'Pelanggaran'], true))
                        <form method="POST" action="{{ route('guru.feedback.update', $feedback) }}" class="mt-4 flex flex-wrap items-end gap-3">
                            @csrf
                            <input type="hidden" name="status" value="sedang ditindaklanjuti">
                            <div class="min-w-60 flex-1">
                                <label for="catatan-mulai-{{ $feedback->id }}" class="mb-1 block text-[11px] font-bold text-slate-700">Catatan awal (opsional)</label>
                                <input id="catatan-mulai-{{ $feedback->id }}" name="catatan_tindak_lanjut" maxlength="3000" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs" value="{{ old('catatan_tindak_lanjut') }}">
                            </div>
                            <button type="submit" class="rounded-lg bg-amber-600 px-3 py-2 text-xs font-bold text-white hover:bg-amber-700">Mulai tindak lanjut</button>
                        </form>
                    @elseif ($feedback->status === 'sedang ditindaklanjuti')
                        <form method="POST" action="{{ route('guru.feedback.update', $feedback) }}" class="mt-4 flex flex-wrap items-end gap-3">
                            @csrf
                            <input type="hidden" name="status" value="selesai">
                            <div class="min-w-60 flex-1">
                                <label for="catatan-selesai-{{ $feedback->id }}" class="mb-1 block text-[11px] font-bold text-slate-700">Catatan penyelesaian <span class="text-rose-600">*</span></label>
                                <textarea id="catatan-selesai-{{ $feedback->id }}" name="catatan_tindak_lanjut" required minlength="5" maxlength="3000" rows="2" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs">{{ old('catatan_tindak_lanjut') }}</textarea>
                            </div>
                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-800">Tandai selesai</button>
                        </form>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center text-sm text-slate-500">Belum ada umpan balik DUDI untuk siswa bimbingan Anda.</div>
            @endforelse
        </section>
        <div>{{ $feedbacks->links() }}</div>
    </div>
@endsection
