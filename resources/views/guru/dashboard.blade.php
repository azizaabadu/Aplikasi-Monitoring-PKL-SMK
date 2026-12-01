@extends('layouts.guru')

@section('title', 'Dashboard Guru Pembimbing - PKL.ID')

@section('content')
<div class="space-y-4">
    <section class="flex flex-col justify-between gap-4 rounded-2xl bg-gradient-to-r from-slate-900 to-indigo-950 p-5 text-white shadow-sm sm:flex-row sm:items-center">
        <div>
            <p class="text-sm font-bold text-sky-200">Ringkasan bimbingan</p>
            <h1 class="mt-1 text-2xl font-extrabold">Dashboard Guru Pembimbing</h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-200">Pantau presensi dan catatan magang siswa bimbingan dari data yang mereka kirim.</p>
        </div>
        <a href="{{ route('guru.presensi') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-bold text-slate-900 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-300">
            Buka presensi siswa <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </a>
    </section>

    <section aria-label="Ringkasan data siswa" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-600">Siswa bimbingan</p>
            <p class="mt-2 text-3xl font-extrabold text-slate-950">{{ $totalSiswa }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-600">Hadir hari ini</p>
            <p class="mt-2 text-3xl font-extrabold text-emerald-700">{{ $hadirToday }} <span class="text-base font-semibold text-slate-600">dari {{ $expectedToday }} siswa terjadwal</span></p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-600">Belum tercatat hadir</p>
            <p class="mt-2 text-3xl font-extrabold text-amber-700">{{ $belumAbsen }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-600">Logbook menunggu pemeriksaan</p>
            <p class="mt-2 text-3xl font-extrabold text-sky-800">{{ $pendingJournals }}</p>
            <a href="{{ route('guru.logbook') }}" class="mt-2 inline-flex items-center gap-1 text-sm font-bold text-sky-800 underline underline-offset-4">Buka logbook <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        </article>
    </section>

    <div class="grid gap-4 xl:grid-cols-3">
        <section aria-labelledby="daftar-siswa" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-5">
                <div>
                    <h2 id="daftar-siswa" class="text-lg font-extrabold text-slate-950">Siswa bimbingan</h2>
                    <p class="mt-1 text-sm text-slate-600">Presensi dan logbook hari ini.</p>
                </div>
                <a href="{{ route('guru.siswa-dudi') }}" class="text-sm font-bold text-sky-800 underline underline-offset-4">Lihat daftar lengkap</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wide text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3">Nama siswa</th>
                            <th scope="col" class="px-5 py-3">Mitra magang</th>
                            <th scope="col" class="px-5 py-3">Presensi</th>
                            <th scope="col" class="px-5 py-3">Logbook hari ini</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-800">
                        @forelse ($siswas as $siswa)
                            @php
                                $presensiHariIni = $siswa->absensis->first();
                                $logbookHariIni = $siswa->jurnals->first();
                            @endphp
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-bold text-slate-950">{{ $siswa->nama }}</p>
                                    <p class="mt-0.5 text-xs text-slate-600">NIS {{ $siswa->nis }} · {{ $siswa->kelas }} {{ $siswa->jurusan }}</p>
                                </td>
                                <td class="px-5 py-4">{{ $siswa->dudi?->nama_dudi ?? 'Belum ditetapkan' }}</td>
                                <td class="px-5 py-4">
                                    @if ($presensiHariIni)
                                        <span class="font-bold {{ $presensiHariIni->status === 'Hadir' ? 'text-emerald-800' : 'text-amber-800' }}">{{ $presensiHariIni->status }}</span>
                                        @if ($presensiHariIni->jam_masuk)<span class="mt-0.5 block text-xs text-slate-600">{{ substr($presensiHariIni->jam_masuk, 0, 5) }} WIB</span>@endif
                                    @else
                                        <span class="text-slate-600">Belum tercatat</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    @if ($logbookHariIni)
                                        <span class="font-semibold">{{ $logbookHariIni->is_draft ? 'Draf' : $logbookHariIni->status }}</span>
                                        <span class="mt-0.5 block max-w-xs truncate text-xs text-slate-600">{{ $logbookHariIni->kegiatan }}</span>
                                    @else
                                        <span class="text-slate-600">Belum diisi</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-slate-600">Belum ada siswa yang terhubung ke akun guru ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section aria-labelledby="perlu-perhatian" class="rounded-2xl border border-amber-200 bg-white p-5 shadow-sm">
            <h2 id="perlu-perhatian" class="text-lg font-extrabold text-slate-950">Perlu perhatian</h2>
            <p class="mt-1 text-sm leading-relaxed text-slate-600">Izin, sakit, alfa, atau kendala yang dilaporkan hari ini.</p>
            <div class="mt-4 space-y-3">
                @forelse ($needsAttention as $absensi)
                    <article class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                        <p class="font-bold text-slate-950">{{ $absensi->siswa?->nama ?? 'Siswa' }} · {{ $absensi->status }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-slate-700">{{ $absensi->catatan ?: ucfirst(str_replace('_', ' ', $absensi->kondisi ?? 'Perlu ditindaklanjuti')) }}</p>
                        <p class="mt-2 text-xs text-slate-600">{{ $absensi->siswa?->dudi?->nama_dudi ?? 'Mitra belum terhubung' }}</p>
                    </article>
                @empty
                    <p class="rounded-xl bg-emerald-50 p-4 text-sm leading-relaxed text-emerald-900">Belum ada laporan izin, sakit, atau kendala hari ini.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
