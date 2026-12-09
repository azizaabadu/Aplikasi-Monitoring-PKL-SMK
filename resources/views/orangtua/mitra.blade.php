@extends('layouts.orangtua')

@section('title', 'Mitra & Pembimbing Ananda - Portal Orang Tua')

@section('content')
<div class="space-y-4">
    @forelse ($anakAnak as $anak)
        @php
            $siswa = $anak['student'];
            $dudi = $anak['dudi'];
            $guru = $anak['teacher_profile'];
        @endphp

        <section>
            <p class="text-xs font-semibold text-slate-500">
                <a href="{{ route('orangtua.dashboard') }}" class="hover:text-sky-700">Beranda</a>
                <span class="px-1">/</span> Mitra & Pembimbing
            </p>
            <h1 class="mt-1 text-xl font-black text-slate-950 sm:text-2xl">Mitra & Pembimbing {{ $siswa->nama }}</h1>
            <p class="mt-1 text-xs text-slate-600">Periode {{ $periodeAktif?->tahun_ajaran ?? 'belum tersedia' }}</p>
        </section>

        @if ($dudi)
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-start gap-4 border-b border-slate-100 pb-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-800" aria-hidden="true">
                        <i class="fa-solid fa-building"></i>
                    </span>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wide text-emerald-700">Penempatan disetujui</p>
                        <h2 class="mt-1 text-base font-extrabold text-slate-950">{{ $dudi->nama_dudi }}</h2>
                        <p class="mt-1 text-xs text-slate-600">{{ $dudi->bidang_usaha ?: 'Bidang usaha belum tercatat' }}</p>
                    </div>
                </div>
                <dl class="mt-4 grid gap-4 text-xs sm:grid-cols-2">
                    <div>
                        <dt class="font-semibold text-slate-500">Alamat</dt>
                        <dd class="mt-1 leading-relaxed text-slate-900">{{ $dudi->alamat ?: 'Belum tercatat' }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-slate-500">Kontak DUDI</dt>
                        <dd class="mt-1 text-slate-900">{{ $dudi->kontak ?: 'Belum tercatat' }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-slate-500">Pimpinan / penanggung jawab</dt>
                        <dd class="mt-1 text-slate-900">{{ $dudi->pimpinan ?: 'Belum tercatat' }}</dd>
                    </div>
                    @if ($anak['penempatan_aktif']?->periodePkl)
                        <div>
                            <dt class="font-semibold text-slate-500">Masa penempatan</dt>
                            <dd class="mt-1 text-slate-900">
                                {{ $anak['penempatan_aktif']->periodePkl->tanggal_mulai->translatedFormat('d M Y') }}
                                – {{ $anak['penempatan_aktif']->periodePkl->tanggal_selesai->translatedFormat('d M Y') }}
                            </dd>
                        </div>
                    @endif
                </dl>
            </section>
        @else
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-xs text-amber-950">
                Belum ada penempatan yang disetujui untuk ananda pada periode ini. Informasi mitra akan tampil setelah penempatan disetujui sekolah.
            </section>
        @endif

        <section class="grid gap-4 md:grid-cols-2">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700" aria-hidden="true">
                        <i class="fa-solid fa-chalkboard-user"></i>
                    </span>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Sekolah</p>
                        <h2 class="text-sm font-extrabold text-slate-950">Guru pembimbing</h2>
                    </div>
                </div>
                <dl class="mt-4 space-y-3 text-xs">
                    <div>
                        <dt class="text-slate-500">Nama</dt>
                        <dd class="mt-1 font-semibold text-slate-900">{{ $guru?->user?->name ?? $guru?->nama ?? 'Belum ditetapkan' }}</dd>
                    </div>
                    @if ($guru?->nip)
                        <div>
                            <dt class="text-slate-500">NIP</dt>
                            <dd class="mt-1 font-semibold text-slate-900">{{ $guru->nip }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-slate-500">Kontak</dt>
                        <dd class="mt-1 font-semibold text-slate-900">{{ $guru?->kontak ?: 'Belum tercatat' }}</dd>
                    </div>
                </dl>
            </article>

            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-700" aria-hidden="true">
                        <i class="fa-solid fa-user-tie"></i>
                    </span>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Mitra</p>
                        <h2 class="text-sm font-extrabold text-slate-950">Pembimbing DUDI</h2>
                    </div>
                </div>
                <dl class="mt-4 space-y-3 text-xs">
                    <div>
                        <dt class="text-slate-500">Nama akun pembimbing</dt>
                        <dd class="mt-1 font-semibold text-slate-900">{{ $anak['mentor']?->name ?? 'Belum tercatat' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Penanggung jawab mitra</dt>
                        <dd class="mt-1 font-semibold text-slate-900">{{ $dudi?->pimpinan ?: 'Belum tercatat' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Kontak mitra</dt>
                        <dd class="mt-1 font-semibold text-slate-900">{{ $dudi?->kontak ?: 'Belum tercatat' }}</dd>
                    </div>
                </dl>
            </article>
        </section>
    @empty
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-8 text-center">
            <h1 class="text-base font-extrabold text-slate-950">Data ananda belum terhubung</h1>
            <p class="mt-2 text-xs text-slate-700">Hubungi administrator sekolah agar akun orang tua dihubungkan dengan profil siswa.</p>
        </section>
    @endforelse
</div>
@endsection
