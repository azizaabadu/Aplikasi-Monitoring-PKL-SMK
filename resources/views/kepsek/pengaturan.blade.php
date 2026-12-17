@extends('layouts.kepsek')

@section('title', 'Pengaturan Akun - Portal Kepala Sekolah')

@section('content')
<div class="max-w-5xl space-y-5">
    <header>
        <p class="mb-1 flex items-center gap-2 text-xs font-medium text-slate-500"><span>Beranda Eksekutif</span><span>/</span><span class="font-semibold text-slate-800">Pengaturan</span></p>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Pengaturan Akun Kepala Sekolah</h1>
        <p class="mt-1 text-sm text-slate-600">Periksa identitas akun dan amankan akses pengelolaan sekolah.</p>
    </header>

    @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
    @if ($errors->any())<div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>@endif

    <main class="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white px-5 shadow-sm sm:px-7">
        <section class="py-6" aria-labelledby="principal-profile-heading">
            <div class="mb-5 flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-700"><i class="fa-solid fa-user-tie" aria-hidden="true"></i></span><div><h2 id="principal-profile-heading" class="text-base font-extrabold text-slate-900">Informasi profil</h2><p class="mt-0.5 text-sm text-slate-500">Identitas akun pimpinan yang digunakan di portal.</p></div></div>
            <dl class="grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                <div><dt class="font-semibold text-slate-500">Nama lengkap</dt><dd class="mt-1 font-bold text-slate-900">{{ $user->name ?: 'Belum diisi' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Username</dt><dd class="mt-1 font-semibold text-slate-800">{{ $user->username ?: 'Belum tersedia' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Email akun</dt><dd class="mt-1 text-slate-800">{{ $user->email ?: 'Belum terdaftar' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Status akun</dt><dd class="mt-1 font-bold {{ $user->aktif ? 'text-emerald-700' : 'text-rose-700' }}">{{ $user->aktif ? 'Aktif' : 'Tidak aktif' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Sekolah</dt><dd class="mt-1 font-semibold text-slate-800">{{ $user->sekolah?->nama_sekolah ?: 'Belum ditetapkan' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">NPSN</dt><dd class="mt-1 text-slate-800">{{ $user->sekolah?->npsn ?: 'Belum tercatat' }}</dd></div>
            </dl>
            <p class="mt-5 text-sm text-slate-600">Pembaruan nama dan data resmi akun dikelola admin sekolah untuk menjaga keabsahan pengesahan.</p>
        </section>

        <section class="py-6" aria-labelledby="principal-security-heading">
            <div class="mb-5 flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-700"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span><div><h2 id="principal-security-heading" class="text-base font-extrabold text-slate-900">Keamanan akun</h2><p class="mt-0.5 text-sm text-slate-500">Gunakan kata sandi kuat dan perbarui jika diketahui orang lain.</p></div></div>
            <form action="{{ route('kepsek.pengaturan.password') }}" method="POST" class="grid max-w-3xl gap-4 text-sm md:grid-cols-2">
                @csrf
                <div class="md:col-span-2"><label for="current_password" class="mb-1.5 block font-bold text-slate-700">Kata sandi saat ini</label><input id="current_password" type="password" name="current_password" required autocomplete="current-password" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20"></div>
                <div><label for="password" class="mb-1.5 block font-bold text-slate-700">Kata sandi baru</label><input id="password" type="password" name="password" minlength="8" required autocomplete="new-password" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20"></div>
                <div><label for="password_confirmation" class="mb-1.5 block font-bold text-slate-700">Konfirmasi kata sandi baru</label><input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20"></div>
                <div class="md:col-span-2"><button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-[#0F1E38] px-5 py-2.5 font-bold text-white transition hover:bg-[#1E3A6D]"><i class="fa-solid fa-key text-sky-300" aria-hidden="true"></i> Perbarui kata sandi</button></div>
            </form>
        </section>

        <section class="py-6" aria-labelledby="principal-guidance-heading">
            <h2 id="principal-guidance-heading" class="text-base font-extrabold text-slate-900">Informasi pengelolaan sekolah</h2>
            <p class="mt-1 text-sm leading-relaxed text-slate-600">Pengesahan penempatan, pemantauan siswa, nilai, dan umpan balik tetap tersedia pada menu masing-masing. Pengaturan akun ini tidak mengubah data operasional sekolah.</p>
        </section>
    </main>
</div>
@endsection
