@extends('layouts.admin')

@section('title', 'Rincian Nilai dan Sertifikat')

@section('content')
<div class="space-y-5">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-xl font-black text-slate-900">Rincian Nilai PKL</h1><p class="mt-1 text-xs text-slate-600">Bandingkan penilaian sekolah dan DUDI berdasarkan data yang tersimpan.</p></div>
        <button type="button" onclick="window.print()" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700">Cetak daftar</button>
    </header>

    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs leading-relaxed text-amber-950">
        Nilai akhir dan sertifikat digital belum diterbitkan. Project belum memiliki bobot nilai akhir yang disahkan atau data penerbitan sertifikat. Halaman ini menampilkan rincian nilai yang sudah diinput tanpa membuat angka contoh.
    </div>

    <form method="GET" action="{{ route('admin.rekapitulasi-nilai') }}" class="flex gap-2">
        <input name="search" value="{{ request('search') }}" placeholder="Cari nama siswa" class="w-full max-w-sm rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
        <button class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white">Cari</button>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto"><table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-[10px] uppercase text-slate-500"><tr><th class="px-4 py-3">Siswa</th><th class="px-4 py-3">Mitra</th><th class="px-4 py-3">Nilai teknis</th><th class="px-4 py-3">Nilai nonteknis</th><th class="px-4 py-3">Catatan DUDI</th><th class="px-4 py-3">Status sertifikat</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($siswas as $siswa)
                    @php($dudiScore = $siswa->penilaians->firstWhere('penilai', 'Industri'))
                    @php($schoolScore = $siswa->penilaians->firstWhere('penilai', 'Guru'))
                    <tr>
                        <td class="px-4 py-3"><strong class="text-slate-900">{{ $siswa->nama }}</strong><span class="block text-[10px] text-slate-500">NIS {{ $siswa->nis ?? '—' }} · {{ $siswa->jurusan ?? 'Jurusan belum diisi' }}</span></td>
                        <td class="px-4 py-3">{{ $siswa->dudi?->nama_dudi ?? 'Belum ditetapkan' }}</td>
                        <td class="px-4 py-3"><span class="block">DUDI: {{ $dudiScore?->nilai_teknis ?? '—' }}</span><span class="text-[10px] text-slate-500">Sekolah: {{ $schoolScore?->nilai_teknis ?? '—' }}</span></td>
                        <td class="px-4 py-3"><span class="block">DUDI: {{ $dudiScore?->nilai_non_teknis ?? '—' }}</span><span class="text-[10px] text-slate-500">Sekolah: {{ $schoolScore?->nilai_non_teknis ?? '—' }}</span></td>
                        <td class="max-w-sm px-4 py-3">
                            @forelse ($siswa->dudiFeedbacks->take(2) as $feedback)
                                <p class="mb-1"><strong>{{ $feedback->kategori }}:</strong> {{ $feedback->deskripsi }}</p>
                            @empty
                                <span class="text-slate-400">{{ $dudiScore?->catatan ?? 'Belum ada catatan.' }}</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600">Belum tersedia</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Tidak ada data siswa yang ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-slate-100 p-4">{{ $siswas->links() }}</div>
    </div>
</div>
@endsection
