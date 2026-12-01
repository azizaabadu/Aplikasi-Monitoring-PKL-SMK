@extends('layouts.student')

@section('title', 'Laporan PKL - PKL.ID')

@section('content')
<div class="space-y-5">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div><p class="text-xs font-semibold text-slate-500">Ringkasan kegiatan PKL</p><h1 class="mt-1 text-xl font-extrabold text-slate-900">Laporan PKL</h1><p class="mt-1 text-xs text-slate-600">Data di bawah ini berasal dari presensi, logbook, dan penilaian yang tersimpan.</p></div>
        <button type="button" onclick="window.print()" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50"><i class="fa-solid fa-print mr-2"></i>Cetak laporan</button>
    </header>

    <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4"><p class="text-[10px] font-bold uppercase text-slate-500">Mitra</p><p class="mt-2 text-sm font-bold text-slate-900">{{ $penempatanAktif?->status === 'disetujui' ? $penempatanAktif->dudi?->nama_dudi : ($penempatanAktif ? 'Menunggu konfirmasi sekolah' : ($siswa->dudi?->nama_dudi ?? 'Belum ditetapkan')) }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4"><p class="text-[10px] font-bold uppercase text-slate-500">Total presensi</p><p class="mt-2 text-sm font-bold text-slate-900">{{ $siswa->absensis_count }}</p><p class="text-[10px] text-slate-500">Hadir {{ $absensiByStatus['Hadir'] ?? 0 }} · Izin {{ $absensiByStatus['Izin'] ?? 0 }} · Sakit {{ $absensiByStatus['Sakit'] ?? 0 }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4"><p class="text-[10px] font-bold uppercase text-slate-500">Logbook</p><p class="mt-2 text-sm font-bold text-slate-900">{{ $siswa->jurnals_disetujui_count }} disetujui / {{ $siswa->jurnals_count }} entri</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4"><p class="text-[10px] font-bold uppercase text-slate-500">Periode</p><p class="mt-2 text-sm font-bold text-slate-900">{{ $penempatanAktif?->periodePkl?->tahun_ajaran ?? 'Belum ada periode' }}</p><p class="text-[10px] text-slate-500">{{ ucfirst($penempatanAktif?->periodePkl?->status ?? 'belum dimulai') }}</p></div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900">Rincian penilaian</h2>
        <p class="mt-1 text-[11px] text-slate-500">Nilai ditampilkan sesuai penilai. Nilai akhir resmi belum dihitung karena bobot belum ditetapkan pada sistem.</p>
        <div class="mt-3 overflow-x-auto"><table class="w-full text-left text-xs"><thead class="text-[10px] uppercase text-slate-500"><tr><th class="px-3 py-2">Penilai</th><th class="px-3 py-2">Teknis</th><th class="px-3 py-2">Nonteknis</th><th class="px-3 py-2">Catatan</th></tr></thead><tbody class="divide-y divide-slate-100">
            @forelse ($siswa->penilaians as $penilaian)
                <tr><td class="px-3 py-2 font-semibold">{{ $penilaian->penilai === 'Industri' ? 'Pembimbing DUDI' : 'Guru sekolah' }}</td><td class="px-3 py-2">{{ $penilaian->nilai_teknis }}</td><td class="px-3 py-2">{{ $penilaian->nilai_non_teknis }}</td><td class="px-3 py-2">{{ $penilaian->catatan ?: '—' }}</td></tr>
            @empty
                <tr><td colspan="4" class="px-3 py-4 text-center text-slate-500">Belum ada penilaian yang tersimpan.</td></tr>
            @endforelse
        </tbody></table></div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900">Riwayat presensi</h2>
        <div class="mt-3 overflow-x-auto"><table class="w-full text-left text-xs"><thead class="text-[10px] uppercase text-slate-500"><tr><th class="px-3 py-2">Tanggal</th><th class="px-3 py-2">Masuk</th><th class="px-3 py-2">Pulang</th><th class="px-3 py-2">Status</th></tr></thead><tbody class="divide-y divide-slate-100">
            @forelse ($absensis as $absensi)
                <tr><td class="px-3 py-2">{{ $absensi->tanggal->translatedFormat('d M Y') }}</td><td class="px-3 py-2">{{ $absensi->jam_masuk ? substr($absensi->jam_masuk, 0, 5) : '—' }}</td><td class="px-3 py-2">{{ $absensi->jam_pulang ? substr($absensi->jam_pulang, 0, 5) : '—' }}</td><td class="px-3 py-2">{{ $absensi->status }}</td></tr>
            @empty
                <tr><td colspan="4" class="px-3 py-4 text-center text-slate-500">Belum ada data presensi.</td></tr>
            @endforelse
        </tbody></table></div>
        <div class="mt-3">{{ $absensis->links() }}</div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900">Riwayat logbook</h2>
        <div class="mt-3 divide-y divide-slate-100">
            @forelse ($jurnals as $jurnal)
                <article class="py-3"><div class="flex flex-wrap justify-between gap-2"><h3 class="text-xs font-bold text-slate-900">{{ $jurnal->tanggal->translatedFormat('d M Y') }} · {{ $jurnal->kegiatan }}</h3><span class="text-[10px] font-semibold text-slate-600">{{ $jurnal->is_draft ? 'Draf' : $jurnal->status }}</span></div>@if ($jurnal->hasil)<p class="mt-1 text-[11px] text-slate-600">Hasil: {{ $jurnal->hasil }}</p>@endif</article>
            @empty
                <p class="py-4 text-center text-xs text-slate-500">Belum ada logbook.</p>
            @endforelse
        </div>
        <div class="mt-3">{{ $jurnals->links() }}</div>
    </section>
</div>
@endsection
