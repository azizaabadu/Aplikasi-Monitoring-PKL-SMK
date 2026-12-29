@extends('layouts.orangtua')

@section('title', 'Pengaturan Akun Orang Tua - Portal Orang Tua')

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <header>
        <p class="text-xs font-semibold text-slate-500"><a href="{{ route('orangtua.dashboard') }}" class="hover:text-sky-700">Beranda</a><span class="px-1">/</span> Pengaturan</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Pengaturan Akun Orang Tua</h1>
        <p class="mt-1 text-sm text-slate-600">Periksa identitas akun, data anak, dan keamanan akses.</p>
    </header>

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <ul class="space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <main class="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white px-5 shadow-sm sm:px-7">
        <section class="py-6" aria-labelledby="parent-profile-heading">
            <div class="mb-5 flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-700"><i class="fa-solid fa-user-group" aria-hidden="true"></i></span><div><h2 id="parent-profile-heading" class="text-base font-extrabold text-slate-900">Informasi profil</h2><p class="mt-0.5 text-sm text-slate-500">Identitas akun wali yang terdaftar di sekolah.</p></div></div>
            <dl class="grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                <div><dt class="font-semibold text-slate-500">Nama akun</dt><dd class="mt-1 font-bold text-slate-900">{{ auth()->user()->name ?: 'Belum diisi' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Username</dt><dd class="mt-1 font-semibold text-slate-800">{{ auth()->user()->username ?: 'Belum tersedia' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Email akun</dt><dd class="mt-1 text-slate-800">{{ auth()->user()->email ?: 'Belum terdaftar' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Peran akun</dt><dd class="mt-1 font-semibold text-slate-800">Orang tua / wali</dd></div>
                <div><dt class="font-semibold text-slate-500">Status akun</dt><dd class="mt-1 font-bold {{ auth()->user()->aktif ? 'text-emerald-700' : 'text-rose-700' }}">{{ auth()->user()->aktif ? 'Aktif' : 'Tidak aktif' }}</dd></div>
            </dl>
        </section>

        <section class="py-6" aria-labelledby="children-heading">
            <div class="mb-4 flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700"><i class="fa-solid fa-children" aria-hidden="true"></i></span><div><h2 id="children-heading" class="text-base font-extrabold text-slate-900">Anak yang terhubung</h2><p class="mt-0.5 text-sm text-slate-500">Informasi ini mengikuti data keluarga yang tercatat di sekolah.</p></div></div>
            <div class="divide-y divide-slate-100">
                @forelse ($anakAnak as $anak)
                    @php
                        $siswa = $anak['student'];
                        $profile = $anak['profile'];
                    @endphp
                    <article class="py-4 first:pt-0 last:pb-0">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <h3 class="font-bold text-slate-900">{{ $siswa->nama }}</h3>
                                <p class="mt-1 text-sm text-slate-600">NIS {{ $siswa->nis }} <span class="px-1">·</span> {{ $siswa->kelas }} {{ $siswa->jurusan }}</p>
                            </div>
                            <a href="{{ route('orangtua.anak', $siswa) }}" class="inline-flex text-xs font-bold text-sky-800 underline decoration-sky-300 underline-offset-4">Buka detail anak</a>
                        </div>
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

        <section class="py-6" aria-labelledby="account-security-heading">
            <div class="mb-5 flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-700"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span><div><h2 id="account-security-heading" class="text-base font-extrabold text-slate-900">Keamanan akun</h2><p class="mt-0.5 text-sm text-slate-500">Masukkan kata sandi saat ini dan kata sandi baru minimal 8 karakter.</p></div></div>
            <form action="{{ route('orangtua.pengaturan.password') }}" method="POST" class="grid max-w-3xl gap-4 text-sm sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2">
                    <label for="current_password" class="mb-1.5 block font-bold text-slate-700">Kata sandi saat ini</label>
                    <input id="current_password" type="password" name="current_password" required autocomplete="current-password" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 sm:max-w-md">
                </div>
                <div>
                    <label for="password" class="mb-1.5 block font-bold text-slate-700">Kata sandi baru</label>
                    <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                </div>
                <div>
                    <label for="password_confirmation" class="mb-1.5 block font-bold text-slate-700">Konfirmasi kata sandi baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-[#0F1E38] px-5 py-2.5 font-bold text-white transition hover:bg-[#1E3A6D]"><i class="fa-solid fa-key text-sky-300" aria-hidden="true"></i> Perbarui kata sandi</button>
                </div>
            </form>
        </section>

        <section class="py-6" aria-labelledby="parent-help-heading">
            <h2 id="parent-help-heading" class="text-base font-extrabold text-slate-900">Bantuan akun</h2>
            <p class="mt-1 text-sm leading-relaxed text-slate-600">Jika data wali atau hubungan dengan anak perlu diperbaiki, hubungi pihak sekolah. Informasi perkembangan anak dapat dilihat pada menu pemantauan.</p>
        </section>
    </main>
</div>
@endsection
