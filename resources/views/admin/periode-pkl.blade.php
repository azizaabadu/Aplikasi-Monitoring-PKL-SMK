@extends('layouts.admin')

@section('title', 'Pengaturan Periode PKL - PKL.ID')

@section('content')
<div class="space-y-5">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-sky-700">Pengaturan Sekolah</p>
            <h1 class="mt-1 text-2xl font-black tracking-tight text-slate-900">Pengaturan Periode PKL</h1>
            <p class="mt-1 text-sm text-slate-600">Buat periode tahun ajaran, atur tanggal, dan pilih periode yang digunakan pada dashboard.</p>
        </div>
        @if ($periodeAktif)
            <span class="inline-flex items-center gap-2 self-start rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-extrabold text-emerald-700 sm:self-auto">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                Periode aktif: {{ $periodeAktif->tahun_ajaran }}
            </span>
        @endif
    </header>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif

    <form method="POST" action="{{ route('admin.periode-pkl.page.store') }}" class="grid gap-x-4 gap-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-4 lg:p-6">
        @csrf
        <label class="text-xs font-bold text-slate-700">Tahun ajaran<input name="tahun_ajaran" value="{{ old('tahun_ajaran') }}" required pattern="\d{4}/\d{4}" placeholder="2027/2028" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/15"></label>
        <label class="text-xs font-bold text-slate-700">Tanggal mulai<input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/15"></label>
        <label class="text-xs font-bold text-slate-700">Tanggal selesai<input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/15"></label>
        <label class="text-xs font-bold text-slate-700">Status<select name="status" required class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/15">@foreach (['persiapan', 'pengajuan', 'berjalan', 'penilaian', 'selesai'] as $status)<option value="{{ $status }}" @selected(old('status', 'persiapan') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
        <input type="hidden" name="nilai_dirilis" value="0">
        <label class="flex items-center gap-2 text-xs font-bold text-slate-700"><input type="checkbox" name="nilai_dirilis" value="1" @checked(old('nilai_dirilis', false)) class="rounded border-slate-300 text-sky-700 focus:ring-sky-600"> Rilis nilai untuk orang tua dan siswa</label>
        <label class="text-xs font-bold text-slate-700">Maks. pilihan DUDI<input type="number" name="maks_pilihan_mitra" min="1" max="255" value="{{ old('maks_pilihan_mitra', 3) }}" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/15"></label>
        <label class="text-xs font-bold text-slate-700">Batas hari tanpa logbook<input type="number" name="batas_hari_tidak_isi" min="0" max="30" value="{{ old('batas_hari_tidak_isi', 2) }}" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/15"></label>
        <label class="text-xs font-bold text-slate-700">Batas isi mundur (hari)<input type="number" name="batas_hari_isi_mundur" min="0" max="30" value="{{ old('batas_hari_isi_mundur', 3) }}" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/15"></label>
        <div class="flex items-end"><button class="w-full rounded-xl bg-[#13294B] px-4 py-3 text-sm font-extrabold text-white transition hover:bg-[#1E3F73]">Tambah Periode</button></div>
    </form>

    <section class="space-y-3">
        <h2 class="text-sm font-extrabold text-slate-800">Periode yang sudah tersimpan</h2>
        @forelse ($periodes as $periode)
            <form method="POST" action="{{ route('admin.periode-pkl.page.update', $periode) }}" class="grid gap-x-4 gap-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
                @csrf @method('PATCH')
                <label class="text-xs font-bold text-slate-700">Tahun ajaran<input name="tahun_ajaran" value="{{ $periode->tahun_ajaran }}" required pattern="\d{4}/\d{4}" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                <label class="text-xs font-bold text-slate-700">Mulai<input type="date" name="tanggal_mulai" value="{{ $periode->tanggal_mulai->toDateString() }}" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                <label class="text-xs font-bold text-slate-700">Selesai<input type="date" name="tanggal_selesai" value="{{ $periode->tanggal_selesai->toDateString() }}" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                <label class="text-xs font-bold text-slate-700">Status<select name="status" required class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm">@foreach (['persiapan', 'pengajuan', 'berjalan', 'penilaian', 'selesai'] as $status)<option value="{{ $status }}" @selected($periode->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
                <input type="hidden" name="nilai_dirilis" value="0">
                <label class="flex items-center gap-2 text-xs font-bold text-slate-700"><input type="checkbox" name="nilai_dirilis" value="1" @checked(old('nilai_dirilis', $periode->nilai_dirilis)) class="rounded border-slate-300 text-sky-700 focus:ring-sky-600"> Rilis nilai untuk orang tua dan siswa</label>
                <label class="text-xs font-bold text-slate-700">Maks. pilihan DUDI<input type="number" name="maks_pilihan_mitra" min="1" max="255" value="{{ $periode->maks_pilihan_mitra }}" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                <label class="text-xs font-bold text-slate-700">Hari tanpa logbook<input type="number" name="batas_hari_tidak_isi" min="0" max="30" value="{{ $periode->batas_hari_tidak_isi }}" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                <label class="text-xs font-bold text-slate-700">Isi mundur (hari)<input type="number" name="batas_hari_isi_mundur" min="0" max="30" value="{{ $periode->batas_hari_isi_mundur }}" required class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></label>
                <div class="flex items-end"><button class="w-full rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm font-bold text-sky-800 transition hover:bg-sky-100">Simpan {{ $periode->tahun_ajaran }}</button></div>
            </form>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Belum ada periode PKL yang disiapkan.</div>
        @endforelse
    </section>
</div>
@endsection
