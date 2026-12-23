@extends('layouts.guru')

@section('title', 'Pengaturan Akun - PKL.ID')

@section('content')
<div class="w-full space-y-5">
    <header>
        <p class="text-xs font-semibold text-slate-500">Beranda <span class="px-1">/</span> Pengaturan</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Pengaturan Akun Guru</h1>
        <p class="mt-1 text-sm text-slate-600">Kelola identitas akun, keamanan, dan informasi pembimbingan.</p>
    </header>

    @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
    @if ($errors->any())<div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>@endif

    <main class="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white px-5 shadow-sm sm:px-7">
        <section class="py-6" aria-labelledby="teacher-profile-heading">
            <div class="mb-5 flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-700"><i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i></span><div><h2 id="teacher-profile-heading" class="text-base font-extrabold text-slate-900">Informasi profil</h2><p class="mt-0.5 text-sm text-slate-500">Identitas akun guru pembimbing yang tercatat di portal.</p></div></div>
            <dl class="grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                <div><dt class="font-semibold text-slate-500">Nama lengkap</dt><dd class="mt-1 font-bold text-slate-900">{{ $user->name ?: 'Belum diisi' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Username login</dt><dd class="mt-1 font-semibold text-slate-800">{{ $user->username ?: 'Belum tersedia' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Email akun</dt><dd class="mt-1 text-slate-800">{{ $user->email ?: 'Belum terdaftar' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Status akun</dt><dd class="mt-1 font-bold {{ $user->aktif ? 'text-emerald-700' : 'text-rose-700' }}">{{ $user->aktif ? 'Aktif' : 'Tidak aktif' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">NIP</dt><dd class="mt-1 text-slate-800">{{ $guru?->nip ?: 'Belum tercatat' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Kontak</dt><dd class="mt-1 text-slate-800">{{ $guru?->kontak ?: 'Belum tercatat' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Sekolah</dt><dd class="mt-1 text-slate-800">{{ $guru?->sekolah?->nama_sekolah ?: 'Belum tercatat' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Siswa bimbingan</dt><dd class="mt-1 font-semibold text-slate-800">{{ $guru?->siswas_count ?? 0 }} siswa</dd></div>
            </dl>
            <p class="mt-5 text-sm text-slate-600">Hubungi admin sekolah jika identitas akun perlu diperbarui atau terdapat kesalahan data.</p>
        </section>

        <section class="py-6" aria-labelledby="teacher-guidance-heading">
            <h2 id="teacher-guidance-heading" class="text-base font-extrabold text-slate-900">Informasi pembimbingan</h2>
            <p class="mt-1 text-sm leading-relaxed text-slate-600">Daftar siswa, jurnal, presensi, dan catatan kunjungan dikelola melalui menu masing-masing. Data penugasan mengikuti penempatan yang ditetapkan sekolah.</p>
        </section>
    </main>
</div>
@endsection
