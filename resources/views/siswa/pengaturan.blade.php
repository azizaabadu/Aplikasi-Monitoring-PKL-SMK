@extends('layouts.student')

@section('title', 'Pengaturan Akun - PKL.ID')

@section('content')
<div class="space-y-5">
    <header>
        <p class="text-xs font-semibold text-slate-500">Beranda <span class="px-1">/</span> Pengaturan</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Pengaturan Akun</h1>
        <p class="mt-1 text-sm text-slate-600">Kelola informasi akun dan keamanan selama mengikuti kegiatan PKL.</p>
    </header>

    @if (session('status'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <main class="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white px-5 shadow-sm sm:px-7">
        <section class="py-6" aria-labelledby="student-profile-heading">
            <div class="mb-5 flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-700"><i class="fa-solid fa-user-graduate" aria-hidden="true"></i></span>
                <div><h2 id="student-profile-heading" class="text-base font-extrabold text-slate-900">Informasi profil</h2><p class="mt-0.5 text-sm text-slate-500">Identitas akun yang digunakan untuk kegiatan PKL.</p></div>
            </div>
            <dl class="grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                <div><dt class="font-semibold text-slate-500">Nama siswa</dt><dd class="mt-1 font-bold text-slate-900">{{ $user->name ?: 'Belum diisi' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">NIS / username</dt><dd class="mt-1 font-semibold text-slate-800">{{ $user->username ?: 'Belum tersedia' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Email akun</dt><dd class="mt-1 text-slate-800">{{ $user->email ?: 'Belum terdaftar' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Status akun</dt><dd class="mt-1 font-bold {{ $user->aktif ? 'text-emerald-700' : 'text-rose-700' }}">{{ $user->aktif ? 'Aktif' : 'Tidak aktif' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Kelas dan jurusan</dt><dd class="mt-1 font-semibold text-slate-800">{{ $siswa ? trim(($siswa->kelas ?? '').' '.($siswa->jurusan ?? '')) : 'Profil siswa belum terhubung' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Sekolah</dt><dd class="mt-1 text-slate-800">{{ $siswa?->sekolah?->nama_sekolah ?: 'Belum tercatat' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Kontak siswa</dt><dd class="mt-1 text-slate-800">{{ $siswa?->kontak ?: 'Belum tercatat' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Guru pembimbing</dt><dd class="mt-1 text-slate-800">{{ $siswa?->guru?->nama ?: 'Belum ditetapkan' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Mitra PKL</dt><dd class="mt-1 text-slate-800">{{ $penempatanAktif?->dudi?->nama_dudi ?? $siswa?->dudi?->nama_dudi ?? ($penempatanDalamProses ? 'Menunggu persetujuan penempatan' : 'Belum ditetapkan') }}</dd></div>
                @if ($penempatanAktif?->periodePkl)
                    <div><dt class="font-semibold text-slate-500">Periode penempatan</dt><dd class="mt-1 text-slate-800">{{ $penempatanAktif->periodePkl->tahun_ajaran }}</dd></div>
                @endif
            </dl>
            <p class="mt-5 text-sm text-slate-600">Jika nama atau identitas sekolah belum sesuai, hubungi admin sekolah agar data profil diperbarui.</p>
        </section>

        <section class="py-6" aria-labelledby="student-help-heading">
            <h2 id="student-help-heading" class="text-base font-extrabold text-slate-900">Bantuan dan privasi</h2>
            <p class="mt-1 text-sm leading-relaxed text-slate-600">Data akun dan kegiatan PKL hanya digunakan untuk pemantauan sekolah. Jika lupa kata sandi atau akun bermasalah, minta bantuan admin sekolah atau guru pembimbing.</p>
        </section>
    </main>
</div>
@endsection
