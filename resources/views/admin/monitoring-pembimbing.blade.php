@extends('layouts.admin')

@section('title', 'Monitoring Guru Pembimbing - PKL.ID')

@section('content')
<div class="space-y-5">
    <header>
        <p class="text-xs font-semibold text-slate-500">Beranda / Monitoring Guru Pembimbing</p>
        <h1 class="mt-1 text-2xl font-black text-slate-900">Monitoring Pembimbing &amp; Kunjungan</h1>
        <p class="mt-1 text-sm text-slate-600">Data langsung dari profil guru, penempatan, presensi, dan catatan kunjungan.</p>
        <p class="mt-1 text-xs text-slate-500">{{ $periodeAktif ? 'Periode '.$periodeAktif->tahun_ajaran : 'Semua periode yang tercatat' }} · {{ now()->translatedFormat('l, d F Y') }}</p>
    </header>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs font-semibold text-slate-500">Guru pembimbing</p><p class="mt-2 text-2xl font-black text-slate-900">{{ $gurus->count() }}</p></article>
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs font-semibold text-slate-500">Siswa pada periode aktif</p><p class="mt-2 text-2xl font-black text-slate-900">{{ $siswaAktifCount }}</p></article>
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs font-semibold text-slate-500">Catatan kunjungan</p><p class="mt-2 text-2xl font-black text-sky-700">{{ $kunjunganCount }}</p></article>
        <article class="rounded-2xl border border-amber-200 bg-amber-50 p-4"><p class="text-xs font-semibold text-amber-900">Belum check-in hari ini</p><p class="mt-2 text-2xl font-black text-amber-800">{{ $siswaBelumCheckin }}</p><p class="mt-1 text-[11px] text-amber-800">{{ $siswaAdaKendala }} siswa melaporkan kondisi kurang sehat atau kendala</p></article>
    </div>

    @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs font-semibold text-emerald-800">{{ session('status') }}</div>@endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-4"><h2 class="text-sm font-black text-slate-900">Beban bimbingan</h2><p class="mt-1 text-xs text-slate-500">Jumlah siswa dihitung dari penempatan yang disetujui pada periode aktif.</p></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500"><tr><th class="px-4 py-3">Guru</th><th class="px-4 py-3">NIP</th><th class="px-4 py-3">Siswa disetujui</th><th class="px-4 py-3">Akun</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($gurus as $guru)
                        <tr><td class="px-4 py-3 font-bold text-slate-900">{{ $guru->nama }}</td><td class="px-4 py-3 text-slate-600">{{ $guru->nip ?: '—' }}</td><td class="px-4 py-3 font-semibold text-slate-800">{{ $guru->siswa_bimbingan_count }}</td><td class="px-4 py-3 text-slate-600">{{ $guru->user?->aktif ? 'Aktif' : 'Tidak aktif / belum terhubung' }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada profil guru pembimbing.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div><h2 class="text-sm font-black text-slate-900">Riwayat kunjungan monitoring</h2><p class="mt-1 text-xs text-slate-500">Catatan internal dapat dilihat admin dan tidak ditampilkan ke orang tua.</p></div>
        @forelse ($kunjungans as $kunjungan)
            <article class="rounded-xl border border-slate-200 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div><h3 class="text-sm font-bold text-slate-900">{{ $kunjungan->siswa?->nama }} · {{ $kunjungan->dudi?->nama_dudi ?? 'DUDI tidak tersedia' }}</h3><p class="mt-1 text-xs text-slate-500">{{ $kunjungan->guru?->nama }} · {{ $kunjungan->tanggal->translatedFormat('d F Y') }}</p></div>
                    @if ($kunjungan->internal)<span class="rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold text-amber-900">Catatan internal</span>@endif
                </div>
                <dl class="mt-3 grid gap-3 text-xs md:grid-cols-3"><div><dt class="font-bold text-slate-500">Kondisi siswa</dt><dd class="mt-1 whitespace-pre-line text-slate-700">{{ $kunjungan->kondisi_siswa }}</dd></div><div><dt class="font-bold text-slate-500">Kondisi tempat kerja</dt><dd class="mt-1 whitespace-pre-line text-slate-700">{{ $kunjungan->kondisi_tempat }}</dd></div><div><dt class="font-bold text-slate-500">Tindak lanjut</dt><dd class="mt-1 whitespace-pre-line text-slate-700">{{ $kunjungan->tindak_lanjut }}</dd></div></dl>
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500">Belum ada catatan kunjungan untuk periode ini.</p>
        @endforelse
        @if ($kunjungans->hasPages())<div>{{ $kunjungans->links() }}</div>@endif
    </section>
</div>
@endsection
