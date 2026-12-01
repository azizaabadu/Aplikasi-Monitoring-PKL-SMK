@extends('layouts.guru')

@section('title', 'Laporan Siswa Bimbingan - PKL.ID')

@section('content')
<div class="space-y-5">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-xl font-black text-slate-900">Laporan Siswa Bimbingan</h1><p class="mt-1 text-xs text-slate-600">Rekap presensi, logbook, mitra, dan nilai sekolah dari data sistem.</p></div>
        <button type="button" onclick="window.print()" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700"><i class="fa-solid fa-print mr-2"></i>Cetak laporan</button>
    </header>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto"><table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-[10px] uppercase text-slate-500"><tr><th class="px-4 py-3">Siswa</th><th class="px-4 py-3">Mitra DUDI</th><th class="px-4 py-3">Presensi</th><th class="px-4 py-3">Logbook</th><th class="px-4 py-3">Nilai sekolah</th><th class="px-4 py-3">Catatan</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($siswas as $siswa)
                    @php($nilaiSekolah = $siswa->penilaians->first())
                    <tr>
                        <td class="px-4 py-3"><strong class="text-slate-900">{{ $siswa->nama }}</strong><span class="block text-[10px] text-slate-500">NIS {{ $siswa->nis ?? '—' }} · {{ $siswa->jurusan ?? 'Jurusan belum diisi' }}</span></td>
                        <td class="px-4 py-3">{{ $siswa->dudi?->nama_dudi ?? 'Belum ditetapkan' }}</td>
                        <td class="px-4 py-3">{{ $siswa->hadir_count }} hadir / {{ $siswa->absensis_count }} catatan</td>
                        <td class="px-4 py-3">{{ $siswa->logbook_disetujui_count }} disetujui / {{ $siswa->jurnals_count }} entri</td>
                        <td class="px-4 py-3"><span class="block">Teknis: {{ $nilaiSekolah?->nilai_teknis ?? '—' }}</span><span class="text-[10px] text-slate-500">Nonteknis: {{ $nilaiSekolah?->nilai_non_teknis ?? '—' }}</span></td>
                        <td class="max-w-xs px-4 py-3">{{ $nilaiSekolah?->catatan ?? 'Belum ada catatan.' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada siswa yang ditugaskan kepada Anda.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-slate-100 p-4">{{ $siswas->links() }}</div>
    </div>
</div>
@endsection
