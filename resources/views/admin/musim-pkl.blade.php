@extends('layouts.admin')

@section('title', 'Musim PKL')

@section('content')
<div class="space-y-5">
    <header><h1 class="text-xl font-black text-slate-900">Musim / Periode PKL</h1><p class="mt-1 text-xs text-slate-600">Atur tanggal dan tahap PKL agar pilihan mitra, penempatan, dan pemantauan memakai periode yang benar.</p></header>

    <details class="rounded-2xl border border-sky-200 bg-sky-50 p-4">
        <summary class="cursor-pointer text-sm font-bold text-slate-900">Buat periode PKL</summary>
        <form data-period-form data-url="{{ route('admin.periode-pkl.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <input name="tahun_ajaran" required placeholder="Tahun ajaran, mis. 2026/2027" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input name="tanggal_mulai" type="date" required class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input name="tanggal_selesai" type="date" required class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <select name="status" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs"><option value="persiapan">Persiapan</option><option value="pengajuan">Pengajuan mitra</option><option value="berjalan">Berjalan</option><option value="penilaian">Penilaian</option><option value="selesai">Selesai</option></select>
            <label class="text-[10px] text-slate-600">Maksimal pilihan mitra<input name="maks_pilihan_mitra" type="number" min="1" max="255" value="3" required class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs"></label>
            <label class="text-[10px] text-slate-600">Peringatan belum mengisi (hari)<input name="batas_hari_tidak_isi" type="number" min="0" max="30" value="3" required class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs"></label>
            <label class="text-[10px] text-slate-600">Batas isi mundur (hari)<input name="batas_hari_isi_mundur" type="number" min="0" max="30" value="7" required class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs"></label>
            <button class="rounded-xl bg-sky-700 px-4 py-2 text-xs font-bold text-white">Simpan periode</button>
        </form>
    </details>

    <div class="space-y-3">
        @forelse ($periods as $period)
            <details class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-2"><span class="text-sm font-bold text-slate-900">{{ $period->tahun_ajaran }}</span><span class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-bold text-slate-700">{{ ucfirst($period->status) }} · {{ $period->penempatans_count }} penempatan</span><span class="text-[10px] text-slate-500">{{ $period->tanggal_mulai->format('d M Y') }} – {{ $period->tanggal_selesai->format('d M Y') }}</span></summary>
                <form data-period-form data-method="PATCH" data-url="{{ route('admin.periode-pkl.update', $period) }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @csrf
                    <input name="tahun_ajaran" value="{{ $period->tahun_ajaran }}" required class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    <input name="tanggal_mulai" type="date" value="{{ $period->tanggal_mulai->toDateString() }}" required class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    <input name="tanggal_selesai" type="date" value="{{ $period->tanggal_selesai->toDateString() }}" required class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    <select name="status" class="rounded-xl border border-slate-200 px-3 py-2 text-xs"><option value="persiapan" @selected($period->status === 'persiapan')>Persiapan</option><option value="pengajuan" @selected($period->status === 'pengajuan')>Pengajuan mitra</option><option value="berjalan" @selected($period->status === 'berjalan')>Berjalan</option><option value="penilaian" @selected($period->status === 'penilaian')>Penilaian</option><option value="selesai" @selected($period->status === 'selesai')>Selesai</option></select>
                    <input name="maks_pilihan_mitra" type="number" min="1" max="255" value="{{ $period->maks_pilihan_mitra }}" required class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    <input name="batas_hari_tidak_isi" type="number" min="0" max="30" value="{{ $period->batas_hari_tidak_isi }}" required class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    <input name="batas_hari_isi_mundur" type="number" min="0" max="30" value="{{ $period->batas_hari_isi_mundur }}" required class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    <button class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-bold text-white">Perbarui periode</button>
                </form>
            </details>
        @empty
            <p class="rounded-2xl border border-slate-200 bg-white p-6 text-center text-xs text-slate-500">Belum ada periode PKL.</p>
        @endforelse
        {{ $periods->links() }}
    </div>
</div>
<script>
document.querySelectorAll('[data-period-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const data = Object.fromEntries(new FormData(form).entries());
        delete data._token;
        for (const field of ['maks_pilihan_mitra', 'batas_hari_tidak_isi', 'batas_hari_isi_mundur']) data[field] = Number(data[field]);
        const response = await fetch(form.dataset.url, {
            method: form.dataset.method || 'POST',
            headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value},
            body: JSON.stringify(data),
        });
        if (response.ok) { window.location.reload(); return; }
        const result = await response.json();
        alert(Object.values(result.errors ?? {}).flat().join('\n') || result.message || 'Periode gagal disimpan.');
    });
});
</script>
@endsection
