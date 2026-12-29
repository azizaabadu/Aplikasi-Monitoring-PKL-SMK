@extends('layouts.guru')

@section('title', 'Dashboard Guru Pembimbing - PKL.ID')

@section('content')
<div class="space-y-4">
    @include('shared.partials.attendance-alerts')
    <section class="flex flex-col justify-between gap-4 rounded-2xl bg-gradient-to-r from-slate-900 to-indigo-950 p-5 text-white shadow-sm sm:flex-row sm:items-center">
        <div>
            <p class="text-sm font-bold text-sky-200">Ringkasan bimbingan</p>
            <h1 class="mt-1 text-2xl font-extrabold">Dashboard Guru Pembimbing</h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-200">Pantau presensi dan catatan magang siswa bimbingan dari data yang mereka kirim.</p>
            <p class="mt-2 text-xs font-semibold text-sky-100">{{ $periodeAktif ? 'Periode '.$periodeAktif->tahun_ajaran : 'Belum ada periode PKL yang berjalan' }}</p>
            <a href="{{ route('guru.feedback') }}" class="mt-3 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-white/20">
                Umpan balik DUDI <span class="rounded-full bg-rose-500 px-2 py-0.5 text-[10px]">{{ $newDudiFeedbackCount }} baru</span>
            </a>
        </div>
        <a href="{{ route('guru.presensi') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-bold text-slate-900 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-300">
            Buka presensi siswa <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </a>
    </section>

    <section aria-label="Ringkasan data siswa" class="grid grid-cols-2 auto-rows-fr gap-3 sm:gap-4 xl:grid-cols-4">
        <article class="flex min-h-28 flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:min-h-32 sm:p-5">
            <p class="text-xs font-semibold leading-snug text-slate-600 sm:text-sm">Siswa bimbingan</p>
            <p class="mt-2 text-2xl font-extrabold tabular-nums text-slate-950 sm:mt-3 sm:text-3xl">{{ $totalSiswa }}</p>
        </article>
        <article class="flex min-h-28 flex-col justify-between rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:min-h-32 sm:p-5">
            <p class="text-xs font-semibold leading-snug text-slate-600 sm:text-sm">Hadir hari ini</p>
            <div class="mt-2 flex flex-wrap items-baseline gap-x-2 gap-y-1 sm:mt-3"><p class="text-2xl font-extrabold tabular-nums text-emerald-700 sm:text-3xl">{{ $hadirToday }}</p><span class="text-[11px] font-semibold leading-snug text-slate-500 sm:text-xs">dari {{ $expectedToday }} siswa terjadwal</span></div>
        </article>
        <article class="flex min-h-28 flex-col justify-between rounded-2xl border border-amber-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:min-h-32 sm:p-5">
            <p class="text-xs font-semibold leading-snug text-slate-600 sm:text-sm">Belum tercatat hadir</p>
            <p class="mt-2 text-2xl font-extrabold tabular-nums text-amber-700 sm:mt-3 sm:text-3xl">{{ $belumAbsen }}</p>
        </article>
        <article class="flex min-h-28 flex-col justify-between rounded-2xl border border-sky-100 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:min-h-32 sm:p-5">
            <p class="text-xs font-semibold leading-snug text-slate-600 sm:text-sm">Logbook menunggu pemeriksaan</p>
            <div class="mt-2 flex flex-wrap items-end justify-between gap-2 sm:mt-3"><p class="text-2xl font-extrabold tabular-nums text-sky-800 sm:text-3xl">{{ $pendingJournals }}</p><a href="{{ route('guru.logbook') }}" class="inline-flex items-center gap-1 text-[11px] font-bold text-sky-800 underline underline-offset-4 sm:text-xs">Buka logbook <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></div>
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
                        @forelse ($siswasTable as $siswa)
                            @php
                                $presensiHariIni = $siswa->absensis->first();
                                $logbookHariIni = $siswa->jurnals->first();
                            @endphp
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-bold text-slate-950">{{ $siswa->nama }}</p>
                                    <p class="mt-0.5 text-xs text-slate-600">NIS {{ $siswa->nis }} · {{ $siswa->kelas }} {{ $siswa->jurusan }}</p>
                                </td>
                                <td class="px-5 py-4">{{ $siswa->penempatans->first(fn ($penempatan) => $penempatan->status === 'disetujui' && $penempatan->periodePkl?->status === 'berjalan')?->dudi?->nama_dudi ?? 'Belum ditetapkan' }}</td>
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
            @if ($siswasTable->hasPages())
                <div class="border-t border-slate-100 bg-white px-5 py-4">
                    {{ $siswasTable->links('shared.partials.numbered-pagination') }}
                </div>
            @endif
        </section>

        <section aria-labelledby="perlu-perhatian" class="rounded-2xl border border-amber-200 bg-white p-5 shadow-sm">
            <h2 id="perlu-perhatian" class="text-lg font-extrabold text-slate-950">Perlu perhatian</h2>
            <p class="mt-1 text-sm leading-relaxed text-slate-600">Izin, sakit, alfa, atau kendala yang dilaporkan hari ini.</p>
            <div class="mt-4 space-y-3">
                @forelse ($needsAttention as $absensi)
                    <article class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                        <p class="font-bold text-slate-950">{{ $absensi->siswa?->nama ?? 'Siswa' }} · {{ $absensi->status }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-slate-700">
                            @if ($absensi->catatan)
                                {{ $absensi->catatan }}
                            @else
                                @include('shared.partials.attendance-condition', ['attendance' => $absensi])
                            @endif
                        </p>
                        <p class="mt-2 text-xs text-slate-600">{{ $absensi->siswa?->dudi?->nama_dudi ?? 'Mitra belum terhubung' }}</p>
                    </article>
                @empty
                    <p class="rounded-xl bg-emerald-50 p-4 text-sm leading-relaxed text-emerald-900">Belum ada laporan izin, sakit, atau kendala hari ini.</p>
                @endforelse
            </div>
        </section>
    </div>

    <section aria-labelledby="umpan-balik-dudi" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="umpan-balik-dudi" class="text-lg font-extrabold text-slate-950">Umpan balik terbaru dari DUDI</h2>
                <p class="mt-1 text-sm text-slate-600">Catatan mitra tentang siswa bimbingan Anda.</p>
            </div>
            <a href="{{ route('guru.feedback') }}" class="text-sm font-bold text-sky-800 underline underline-offset-4">Lihat semua umpan balik</a>
        </div>
        <div class="mt-4 grid gap-3 lg:grid-cols-2">
            @forelse ($dudiFeedbacks as $feedback)
                <article class="rounded-xl border p-4 {{ $feedback->status === 'baru' ? 'border-rose-200 bg-rose-50/40' : 'border-slate-200 bg-slate-50' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ $feedback->kategori === 'Pelanggaran' ? 'bg-rose-600 text-white' : ($feedback->kategori === 'Kendala' ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900') }}">{{ $feedback->kategori }}</span>
                        <time class="text-xs text-slate-500">{{ $feedback->created_at?->translatedFormat('d M Y, H:i') }}</time>
                    </div>
                    <h3 class="mt-2 text-sm font-extrabold text-slate-950">{{ $feedback->judul }}</h3>
                    <p class="mt-1 text-xs font-semibold text-slate-700">{{ $feedback->siswa?->nama ?? 'Siswa' }} · {{ $feedback->dudi?->nama_dudi ?? 'Mitra DUDI' }}</p>
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $feedback->deskripsi }}</p>
                    @if ($feedback->status === 'baru')
                        <p class="mt-3 text-xs font-bold text-rose-800">Perlu dibaca</p>
                    @endif
                </article>
            @empty
                <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-600 lg:col-span-2">Belum ada umpan balik dari DUDI untuk siswa bimbingan Anda.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
