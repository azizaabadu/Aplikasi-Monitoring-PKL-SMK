@extends('layouts.orangtua')

@section('title', 'Pengaturan Akun Orang Tua - Portal Orang Tua')

@section('content')
<div class="mx-auto max-w-5xl space-y-4">
    <section>
        <p class="text-xs font-semibold text-slate-500">
            <a href="{{ route('orangtua.dashboard') }}" class="hover:text-sky-700">Beranda</a>
            <span class="px-1">/</span> Pengaturan akun
        </p>
        <h1 class="mt-1 text-xl font-black text-slate-950 sm:text-2xl">Pengaturan akun orang tua</h1>
        <p class="mt-1 text-xs text-slate-600">Periksa identitas akun dan data hubungan orang tua/wali yang tercatat di sekolah.</p>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-sm font-extrabold text-slate-950">Identitas akun</h2>
        <dl class="mt-4 grid gap-4 text-xs sm:grid-cols-2">
            <div>
                <dt class="font-semibold text-slate-500">Nama akun</dt>
                <dd class="mt-1 font-bold text-slate-900">{{ auth()->user()->name }}</dd>
            </div>
            <div>
                <dt class="font-semibold text-slate-500">Username</dt>
                <dd class="mt-1 font-bold text-slate-900">{{ auth()->user()->username }}</dd>
            </div>
            <div>
                <dt class="font-semibold text-slate-500">Peran akun</dt>
                <dd class="mt-1 font-bold text-slate-900">Orang tua / wali</dd>
            </div>
            <div>
                <dt class="font-semibold text-slate-500">Status akun</dt>
                <dd class="mt-1 font-bold {{ auth()->user()->aktif ? 'text-emerald-700' : 'text-rose-700' }}">{{ auth()->user()->aktif ? 'Aktif' : 'Tidak aktif' }}</dd>
            </div>
        </dl>
    </section>

    <section class="space-y-4">
        <div>
            <h2 class="text-sm font-extrabold text-slate-950">Ananda yang terhubung</h2>
            <p class="mt-1 text-xs text-slate-600">Informasi ini berasal dari profil orang tua/wali yang tercatat untuk masing-masing siswa.</p>
        </div>
        @forelse ($anakAnak as $anak)
            @php
                $siswa = $anak['student'];
                $profile = $anak['profile'];
            @endphp
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h3 class="text-sm font-extrabold text-slate-950">{{ $siswa->nama }}</h3>
                <p class="mt-1 text-xs text-slate-600">{{ $siswa->nis }} · {{ $siswa->kelas }} {{ $siswa->jurusan }}</p>
                <a href="{{ route('orangtua.anak', $siswa) }}" class="mt-2 inline-flex text-xs font-bold text-sky-800 underline decoration-sky-300 underline-offset-4">Buka detail anak</a>
                <dl class="mt-4 grid gap-4 text-xs sm:grid-cols-2">
                    <div>
                        <dt class="font-semibold text-slate-500">Nama ayah</dt>
                        <dd class="mt-1 text-slate-900">{{ $profile->nama_ayah ?: 'Belum tercatat' }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-slate-500">Nama ibu</dt>
                        <dd class="mt-1 text-slate-900">{{ $profile->nama_ibu ?: 'Belum tercatat' }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-slate-500">Nama wali</dt>
                        <dd class="mt-1 text-slate-900">{{ $profile->nama_wali ?: 'Belum tercatat' }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-slate-500">Kontak keluarga</dt>
                        <dd class="mt-1 text-slate-900">{{ $profile->kontak ?: 'Belum tercatat' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="font-semibold text-slate-500">Alamat</dt>
                        <dd class="mt-1 leading-relaxed text-slate-900">{{ $profile->alamat ?: 'Belum tercatat' }}</dd>
                    </div>
                </dl>
            </article>
        @empty
            <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-950">Belum ada profil siswa yang terhubung ke akun ini.</p>
        @endforelse
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="text-sm font-extrabold text-slate-950">Keamanan akun</h2>
            <p class="mt-1 text-xs text-slate-600">Masukkan kata sandi saat ini dan kata sandi baru minimal 8 karakter.</p>
        </div>

        @if ($errors->any())
            <div class="mt-4 space-y-1 rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs font-semibold text-rose-800">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('orangtua.pengaturan.password') }}" method="POST" class="mt-4 max-w-xl space-y-4">
            @csrf
            <div>
                <label for="current_password" class="mb-1 block text-xs font-bold text-slate-700">Kata sandi saat ini</label>
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs text-slate-900 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-600/20">
            </div>
            <div>
                <label for="password" class="mb-1 block text-xs font-bold text-slate-700">Kata sandi baru</label>
                <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs text-slate-900 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-600/20">
            </div>
            <div>
                <label for="password_confirmation" class="mb-1 block text-xs font-bold text-slate-700">Konfirmasi kata sandi baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs text-slate-900 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-600/20">
            </div>
            <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-[#0F1E38] px-5 py-2.5 text-xs font-bold text-white transition hover:bg-[#1E3A6D]">
                <i class="fa-solid fa-key text-sky-300" aria-hidden="true"></i> Perbarui kata sandi
            </button>
        </form>
    </section>
</div>
@endsection
