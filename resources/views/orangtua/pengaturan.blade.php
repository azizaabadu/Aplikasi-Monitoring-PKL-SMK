@extends('layouts.orangtua')

@section('title', 'Pengaturan Akun Orang Tua - Portal Orang Tua')

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <header>
        <p class="text-xs font-semibold text-slate-500"><a href="{{ route('orangtua.dashboard') }}" class="hover:text-sky-700">Beranda</a><span class="px-1">/</span> Pengaturan</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Pengaturan Akun Orang Tua</h1>
        <p class="mt-1 text-sm text-slate-600">Periksa identitas akun, data ananda, dan keamanan akses.</p>
    </header>

    @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
    @if ($errors->any())<div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>@endif

    <main class="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white px-5 shadow-sm sm:px-7">
        <section class="py-6" aria-labelledby="parent-profile-heading">
            <div class="mb-5 flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-700"><i class="fa-solid fa-user-group" aria-hidden="true"></i></span><div><h2 id="parent-profile-heading" class="text-base font-extrabold text-slate-900">Informasi profil</h2><p class="mt-0.5 text-sm text-slate-500">Identitas akun wali yang terdaftar di sekolah.</p></div></div>
            <dl class="grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                <div><dt class="font-semibold text-slate-500">Nama akun</dt><dd class="mt-1 font-bold text-slate-900">{{ auth()->user()->name ?: 'Belum diisi' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Username</dt><dd class="mt-1 font-semibold text-slate-800">{{ auth()->user()->username ?: 'Belum tersedia' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Email akun</dt><dd class="mt-1 text-slate-800">{{ auth()->user()->email ?: 'Belum terdaftar' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Status akun</dt><dd class="mt-1 font-bold {{ auth()->user()->aktif ? 'text-emerald-700' : 'text-rose-700' }}">{{ auth()->user()->aktif ? 'Aktif' : 'Tidak aktif' }}</dd></div>
            </dl>
        </section>

        <section class="py-6" aria-labelledby="children-heading">
            <div class="mb-4 flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700"><i class="fa-solid fa-children" aria-hidden="true"></i></span><div><h2 id="children-heading" class="text-base font-extrabold text-slate-900">Ananda yang terhubung</h2><p class="mt-0.5 text-sm text-slate-500">Informasi ini mengikuti data keluarga yang tercatat di sekolah.</p></div></div>
            <div class="divide-y divide-slate-100">
                @forelse ($anakAnak as $anak)
                    @php
                        $siswa = $anak['student'];
                        $profile = $anak['profile'];
                    @endphp
                    <article class="py-4 first:pt-0 last:pb-0">
                        <h3 class="font-bold text-slate-900">{{ $siswa->nama }}</h3>
                        <p class="mt-1 text-sm text-slate-600">NIS {{ $siswa->nis }} <span class="px-1">·</span> {{ $siswa->kelas }} {{ $siswa->jurusan }}</p>
                        <dl class="mt-3 grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
                            <div><dt class="font-semibold text-slate-500">Guru pembimbing</dt><dd class="mt-0.5 text-slate-800">{{ $siswa->guru?->user?->name ?? $siswa->guru?->nama ?? 'Belum ditetapkan' }}</dd></div>
                            <div><dt class="font-semibold text-slate-500">Mitra PKL</dt><dd class="mt-0.5 text-slate-800">{{ $anak['penempatan_aktif']?->dudi?->nama_dudi ?? $siswa->dudi?->nama_dudi ?? 'Belum ditetapkan' }}</dd></div>
                            @if ($anak['penempatan_aktif']?->periodePkl)
                                <div><dt class="font-semibold text-slate-500">Periode PKL</dt><dd class="mt-0.5 text-slate-800">{{ $anak['penempatan_aktif']->periodePkl->tahun_ajaran }}</dd></div>
                            @endif
                            <div><dt class="font-semibold text-slate-500">Nama ayah</dt><dd class="mt-0.5 text-slate-800">{{ $profile->nama_ayah ?: 'Belum tercatat' }}</dd></div>
                            <div><dt class="font-semibold text-slate-500">Nama ibu</dt><dd class="mt-0.5 text-slate-800">{{ $profile->nama_ibu ?: 'Belum tercatat' }}</dd></div>
                            <div><dt class="font-semibold text-slate-500">Nama wali</dt><dd class="mt-0.5 text-slate-800">{{ $profile->nama_wali ?: 'Belum tercatat' }}</dd></div>
                            <div><dt class="font-semibold text-slate-500">Kontak keluarga</dt><dd class="mt-0.5 text-slate-800">{{ $profile->kontak ?: 'Belum tercatat' }}</dd></div>
                            <div class="sm:col-span-2"><dt class="font-semibold text-slate-500">Alamat</dt><dd class="mt-0.5 leading-relaxed text-slate-800">{{ $profile->alamat ?: 'Belum tercatat' }}</dd></div>
                        </dl>
                    </article>
                @empty
                    <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Belum ada profil siswa yang terhubung ke akun ini.</p>
                @endforelse
            </div>
        </section>

        <section class="py-6" aria-labelledby="parent-help-heading">
            <h2 id="parent-help-heading" class="text-base font-extrabold text-slate-900">Bantuan akun</h2>
            <p class="mt-1 text-sm leading-relaxed text-slate-600">Jika data wali atau hubungan dengan ananda perlu diperbaiki, hubungi pihak sekolah. Informasi perkembangan ananda dapat dilihat pada menu pemantauan.</p>
        </section>
    </main>
</div>
@endsection
