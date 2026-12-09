@extends('layouts.student')

@section('title', 'Laporan & Rekapitulasi PKL - PKL.ID')

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-semibold text-slate-500">Beranda / Laporan &amp; Rekapitulasi</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Laporan PKL Saya</h1>
            <p class="mt-2 text-sm text-slate-600">Ekspor hanya memuat logbook yang disetujui dan nilai yang sudah dirilis untuk akun Anda.</p>
        </div>
        <button type="button" onclick="window.print()" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50"><i class="fa-solid fa-print mr-1"></i> Cetak ringkasan</button>
    </header>

    @if (! $siswa)
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Profil siswa belum terhubung ke akun ini. Hubungi admin sekolah agar data dapat ditautkan.</section>
    @elseif (! $periodePkl)
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Belum ada penempatan yang disetujui. Laporan dan rekap nilai akan tersedia setelah penempatan Anda disahkan.</section>
    @else
        <section class="grid gap-4 sm:grid-cols-2">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Periode</p>
                <h2 class="mt-2 text-lg font-black text-slate-900">{{ $periodePkl->tahun_ajaran }}</h2>
                <p class="mt-1 text-xs text-slate-600">{{ $penempatan->dudi?->nama_dudi ?? 'Mitra tidak tersedia' }} · {{ $siswa->jurusan }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Logbook disetujui</p>
                <p class="mt-2 text-3xl font-black text-sky-800">{{ $logbooks->count() }}</p>
                <p class="mt-1 text-xs text-slate-600">Catatan yang disetujui dalam rentang periode ini.</p>
            </article>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-black text-slate-900">Ekspor logbook</h2>
                    <p class="mt-1 text-xs text-slate-600">Unduh kegiatan, hasil, kendala, dan catatan pembimbing dari logbook yang sudah disetujui.</p>
                </div>
                @if ($logbooks->isNotEmpty())
                    <a href="{{ route('siswa.laporan.logbook') }}" class="rounded-xl bg-sky-800 px-4 py-2.5 text-xs font-bold text-white hover:bg-sky-900"><i class="fa-solid fa-file-csv mr-1"></i> Unduh CSV</a>
                @else
                    <button type="button" disabled class="cursor-not-allowed rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-bold text-slate-400">Belum ada logbook disetujui</button>
                @endif
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-black text-slate-900">Rekap nilai akhir</h2>
                    @if ($nilaiDirilis)
                        <p class="mt-1 text-xs text-slate-600">Nilai akhir: <strong>{{ $nilaiAkhir !== null ? number_format($nilaiAkhir, 2, ',', '.') : 'Belum lengkap' }}</strong></p>
                    @else
                        <p class="mt-1 text-xs text-slate-600">Nilai belum dirilis admin, sehingga belum dapat dilihat atau diunduh.</p>
                    @endif
                </div>
                @if ($nilaiDirilis && $nilaiAkhir !== null)
                    <a href="{{ route('siswa.laporan.nilai') }}" class="rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-800"><i class="fa-solid fa-file-csv mr-1"></i> Unduh nilai CSV</a>
                @else
                    <button type="button" disabled class="cursor-not-allowed rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-bold text-slate-400">Menunggu rilis nilai</button>
                @endif
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 p-4"><h2 class="text-sm font-black text-slate-900">Logbook disetujui pada periode ini</h2></div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500"><tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Kegiatan</th><th class="px-4 py-3">Hasil</th><th class="px-4 py-3">Catatan pembimbing</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($logbooks as $logbook)
                            <tr><td class="whitespace-nowrap px-4 py-3">{{ $logbook->tanggal?->translatedFormat('d F Y') }}</td><td class="min-w-56 px-4 py-3">{{ $logbook->kegiatan }}</td><td class="min-w-48 px-4 py-3">{{ $logbook->hasil ?: '—' }}</td><td class="min-w-48 px-4 py-3">{{ $logbook->catatan_pembimbing ?: '—' }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada logbook disetujui pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection
