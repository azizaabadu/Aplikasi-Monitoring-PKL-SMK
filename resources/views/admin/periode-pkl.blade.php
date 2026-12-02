@extends('layouts.admin')

@section('title', 'Pengaturan Periode PKL - PKL.ID')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <header><h1 class="text-xl font-black text-slate-900">Pengaturan Periode PKL</h1><p class="mt-1 text-sm text-slate-600">Buat periode tahun ajaran mendatang, atur tanggal, lalu pilih status periode yang dipakai dashboard.</p></header>
    @if (session('status'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

    <form method="POST" action="{{ route('admin.periode-pkl.page.store') }}" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
        @csrf
        <label class="text-xs font-bold text-slate-700">Tahun ajaran<input name="tahun_ajaran" required pattern="\d{4}/\d{4}" placeholder="2027/2028" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2"></label>
        <label class="text-xs font-bold text-slate-700">Tanggal mulai<input type="date" name="tanggal_mulai" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2"></label>
        <label class="text-xs font-bold text-slate-700">Tanggal selesai<input type="date" name="tanggal_selesai" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2"></label>
        <label class="text-xs font-bold text-slate-700">Status<select name="status" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2">@foreach (['persiapan', 'pengajuan', 'berjalan', 'penilaian', 'selesai'] as $status)<option value="{{ $status }}">{{ ucfirst($status) }}</option>@endforeach</select></label>
        <label class="text-xs font-bold text-slate-700">Maks. pilihan DUDI<input type="number" name="maks_pilihan_mitra" min="1" max="255" value="3" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2"></label>
        <label class="text-xs font-bold text-slate-700">Batas hari tanpa logbook<input type="number" name="batas_hari_tidak_isi" min="0" max="30" value="2" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2"></label>
        <label class="text-xs font-bold text-slate-700">Batas isi mundur (hari)<input type="number" name="batas_hari_isi_mundur" min="0" max="30" value="3" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2"></label>
        <div class="flex items-end"><button class="w-full rounded-xl bg-[#13294B] px-4 py-2.5 text-sm font-extrabold text-white">Tambah Periode</button></div>
    </form>

    <section class="space-y-3">
        @forelse ($periodes as $periode)
            <form method="POST" action="{{ route('admin.periode-pkl.page.update', $periode) }}" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
                @csrf @method('PATCH')
                <label class="text-xs font-bold text-slate-700">Tahun ajaran<input name="tahun_ajaran" value="{{ $periode->tahun_ajaran }}" required pattern="\d{4}/\d{4}" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2"></label>
                <label class="text-xs font-bold text-slate-700">Mulai<input type="date" name="tanggal_mulai" value="{{ $periode->tanggal_mulai->toDateString() }}" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2"></label>
                <label class="text-xs font-bold text-slate-700">Selesai<input type="date" name="tanggal_selesai" value="{{ $periode->tanggal_selesai->toDateString() }}" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2"></label>
                <label class="text-xs font-bold text-slate-700">Status<select name="status" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2">@foreach (['persiapan', 'pengajuan', 'berjalan', 'penilaian', 'selesai'] as $status)<option value="{{ $status }}" @selected($periode->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
                <label class="text-xs font-bold text-slate-700">Maks. pilihan DUDI<input type="number" name="maks_pilihan_mitra" min="1" max="255" value="{{ $periode->maks_pilihan_mitra }}" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2"></label>
                <label class="text-xs font-bold text-slate-700">Hari tanpa logbook<input type="number" name="batas_hari_tidak_isi" min="0" max="30" value="{{ $periode->batas_hari_tidak_isi }}" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2"></label>
                <label class="text-xs font-bold text-slate-700">Isi mundur (hari)<input type="number" name="batas_hari_isi_mundur" min="0" max="30" value="{{ $periode->batas_hari_isi_mundur }}" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2"></label>
                <div class="flex items-end"><button class="w-full rounded-xl border border-sky-200 bg-sky-50 px-4 py-2.5 text-sm font-bold text-sky-800 hover:bg-sky-100">Simpan {{ $periode->tahun_ajaran }}</button></div>
            </form>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Belum ada periode PKL yang disiapkan.</div>
        @endforelse
    </section>
</div>
@endsection
