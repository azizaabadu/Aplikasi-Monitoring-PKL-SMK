<article class="rounded-xl border p-4 {{ $feedback->status === 'baru' ? 'border-rose-200 bg-rose-50/40' : 'border-slate-200 bg-white' }}">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $feedback->kategori === 'Pelanggaran' ? 'bg-rose-100 text-rose-800' : ($feedback->kategori === 'Saran perbaikan' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">{{ $feedback->kategori }}</span>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-700">{{ ucfirst($feedback->status) }}</span>
            </div>
            <h3 class="mt-2 text-sm font-extrabold text-slate-900">{{ $feedback->judul }}</h3>
            <p class="mt-1 text-[11px] text-slate-500">{{ $feedback->dudi?->nama_dudi ?? 'Mitra DUDI' }} · {{ $feedback->created_at?->translatedFormat('d M Y, H:i') }}</p>
        </div>
    </div>
    @if ($feedback->tingkat)
        <p class="mt-3 text-xs font-bold text-rose-700">Tingkat pelanggaran: <span class="capitalize">{{ $feedback->tingkat }}</span></p>
    @endif
    <p class="mt-3 whitespace-pre-line text-xs leading-relaxed text-slate-700">{{ $feedback->deskripsi }}</p>
    @if ($feedback->catatan_tindak_lanjut)
        <p class="mt-3 rounded-xl bg-sky-50 p-3 text-xs leading-relaxed text-sky-900"><strong>Catatan tindak lanjut:</strong> {{ $feedback->catatan_tindak_lanjut }}</p>
    @endif

    @if ($feedback->status === 'baru' && in_array($feedback->kategori, ['Apresiasi', 'Masukan untuk sekolah'], true))
        <form method="POST" action="{{ route('guru.feedback.update', $feedback) }}" class="mt-4">
            @csrf
            <input type="hidden" name="status" value="dibaca">
            <button type="submit" class="rounded-lg bg-sky-700 px-3 py-2 text-xs font-bold text-white transition hover:bg-sky-800">Tandai sudah dibaca</button>
        </form>
    @elseif ($feedback->status === 'baru' && in_array($feedback->kategori, ['Saran perbaikan', 'Pelanggaran'], true))
        <form method="POST" action="{{ route('guru.feedback.update', $feedback) }}" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <input type="hidden" name="status" value="sedang ditindaklanjuti">
            <div class="min-w-60 flex-1">
                <label for="catatan-mulai-{{ $feedback->id }}" class="mb-1 block text-[11px] font-bold text-slate-700">Catatan awal (opsional)</label>
                <input id="catatan-mulai-{{ $feedback->id }}" name="catatan_tindak_lanjut" maxlength="3000" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs" value="{{ old('catatan_tindak_lanjut') }}">
            </div>
            <button type="submit" class="rounded-lg bg-amber-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-amber-700">Mulai tindak lanjut</button>
        </form>
    @elseif ($feedback->status === 'sedang ditindaklanjuti')
        <form method="POST" action="{{ route('guru.feedback.update', $feedback) }}" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <input type="hidden" name="status" value="selesai">
            <div class="min-w-60 flex-1">
                <label for="catatan-selesai-{{ $feedback->id }}" class="mb-1 block text-[11px] font-bold text-slate-700">Catatan penyelesaian <span class="text-rose-600">*</span></label>
                <textarea id="catatan-selesai-{{ $feedback->id }}" name="catatan_tindak_lanjut" required minlength="5" maxlength="3000" rows="2" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs">{{ old('catatan_tindak_lanjut') }}</textarea>
            </div>
            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-bold text-white transition hover:bg-emerald-800">Tandai selesai</button>
        </form>
    @endif
</article>
