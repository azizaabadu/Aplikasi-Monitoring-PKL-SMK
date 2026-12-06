@extends('layouts.dudi')

@section('title', 'Unggah Sertifikat Siswa - PKL.ID')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <header><h1 class="text-xl font-black text-slate-900">Sertifikat Digital Siswa</h1><p class="mt-1 text-sm text-slate-600">Unggah halaman depan dan belakang agar siswa, guru, orang tua, dan admin dapat melihat sertifikat.</p></header>
    @if (session('status'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

    <form method="POST" action="{{ route('dudi.sertifikat.store') }}" enctype="multipart/form-data" class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:grid-cols-2">
        @csrf
        <label class="text-xs font-bold text-slate-700 md:col-span-2">Pilih siswa<select name="siswa_id" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5"><option value="">Pilih siswa DUDI Anda</option>@foreach ($siswas as $siswa)<option value="{{ $siswa->id }}" @selected(old('siswa_id') == $siswa->id)>{{ $siswa->nama }} · NIS {{ $siswa->nis }}</option>@endforeach</select></label>
        <label class="text-xs font-bold text-slate-700">Nomor sertifikat<input name="nomor" maxlength="100" value="{{ old('nomor') }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5"></label>
        <label class="text-xs font-bold text-slate-700">Tanggal terbit<input name="tanggal_terbit" type="date" value="{{ old('tanggal_terbit') }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5"></label>
        <label class="text-xs font-bold text-slate-700">Halaman depan (JPG, PNG, PDF)<input name="halaman_depan" type="file" accept=".jpg,.jpeg,.png,.pdf" required class="mt-1 block w-full rounded-xl border border-slate-200 p-2"></label>
        <label class="text-xs font-bold text-slate-700">Halaman belakang (JPG, PNG, PDF)<input name="halaman_belakang" type="file" accept=".jpg,.jpeg,.png,.pdf" required class="mt-1 block w-full rounded-xl border border-slate-200 p-2"></label>
        <label class="text-xs font-bold text-slate-700 md:col-span-2">Catatan<textarea name="catatan" maxlength="1500" rows="2" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5">{{ old('catatan') }}</textarea></label>
        <div class="md:col-span-2"><button class="rounded-xl bg-[#13294B] px-4 py-2.5 text-sm font-extrabold text-white hover:bg-[#1E3F73]">Simpan Sertifikat</button></div>
    </form>

    <section class="grid gap-4 xl:grid-cols-2">
        @forelse ($certificates as $certificate)
            @include('shared.partials.sertifikat-card', ['certificate' => $certificate])
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Belum ada sertifikat yang diunggah DUDI ini.</div>
        @endforelse
    </section>
    <div>{{ $certificates->links() }}</div>
</div>
@endsection
