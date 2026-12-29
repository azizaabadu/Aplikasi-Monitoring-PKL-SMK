@extends('layouts.kepsek')

@section('title', 'Rekapitulasi Nilai Akhir PKL (N6) - Portal Kepala Sekolah')

@section('content')
<div class="space-y-6">

    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 font-medium mb-1">
                <span>Beranda Eksekutif</span>
                <span>/</span>
                <span class="text-slate-800 font-semibold">Rekapitulasi Nilai</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Rekapitulasi Penilaian Akhir PKL (N6)</h1>
            <p class="text-xs text-slate-500 mt-1">Rekap nilai teknis dan nonteknis yang tercatat untuk siswa pada periode terpilih.</p>
            <p class="mt-1 text-xs font-bold text-slate-700">Periode: {{ $periodeAktif?->tahun_ajaran ?? 'Belum ada periode PKL' }}</p>
        </div>
        <div class="flex items-center gap-2.5">
            <button onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-sm transition flex items-center gap-2">
                <i class="fa-solid fa-print text-slate-500"></i>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>
    </div>

    @if (! $nilaiDirilis)
        <div role="status" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs font-semibold text-amber-900">
            @if ($periodeAktif)
                Nilai periode ini belum dirilis. Rekap nilai akan ditampilkan setelah admin merilis penilaian.
            @else
                Belum ada periode PKL untuk menampilkan nilai.
            @endif
        </div>
    @else
        <div role="status" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs leading-relaxed text-amber-900">
            @if ($siswas->contains(fn ($s) => $s->nilai_akhir !== null))
                Nilai akhir resmi dihitung dari bobot komponen yang ditetapkan sekolah. Angka rerata di bawah adalah rerata nilai penilai, bukan status kelulusan.
            @else
                Nilai akhir resmi belum tersedia. PRD mengharuskan perhitungan dari komponen dan bobot yang ditetapkan sekolah (total 100%), tetapi konfigurasi bobot dan hasil akhir belum tersimpan sebagai data aplikasi. Angka teknis dan nonteknis di bawah hanya rerata nilai penilai, bukan nilai akhir atau status kelulusan.
            @endif
        </div>
    @endif

    <!-- TABEL REKAPITULASI NILAI -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        
        <!-- Filter Bar -->
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
            <form method="GET" action="{{ route('kepsek.penilaian') }}" class="flex items-center gap-2">
                @if (request()->filled('periode_id'))
                    <input type="hidden" name="periode_id" value="{{ request('periode_id') }}">
                @endif
                <select name="jurusan" onchange="this.form.submit()" class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-amber-500">
                    <option value="">Semua Kompetensi Keahlian</option>
                    @foreach ($jurusanList as $jur)
                        <option value="{{ $jur }}" {{ $jurusanFilter === $jur ? 'selected' : '' }}>{{ $jur }}</option>
                    @endforeach
                </select>

                @if ($jurusanFilter)
                    <a href="{{ route('kepsek.penilaian', array_filter(['periode_id' => request('periode_id')])) }}" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-500 hover:text-slate-800">
                        Reset Filter
                    </a>
                @endif
            </form>

            <span class="text-xs font-semibold text-slate-500">
                Menampilkan {{ $siswas->firstItem() ?? 0 }}–{{ $siswas->lastItem() ?? 0 }} dari {{ $siswas->total() }} data siswa
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                        <th class="py-3 px-4">No</th>
                        <th class="py-3 px-4">NIS & Nama Siswa</th>
                        <th class="py-3 px-4">Jurusan</th>
                        <th class="py-3 px-4">Mitra DUDI</th>
                        <th class="py-3 px-4 text-center">Rerata Teknis Penilai</th>
                        <th class="py-3 px-4 text-center">Rerata Nonteknis Penilai</th>
                        <th class="py-3 px-4 text-center">Nilai Akhir Resmi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($siswas as $index => $s)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3.5 px-4 font-bold text-slate-400">{{ $siswas->firstItem() + $index }}</td>
                            <td class="py-3.5 px-4">
                                <a href="{{ route('kepsek.siswa', $s) }}" class="font-extrabold text-slate-900 hover:text-sky-700 hover:underline">{{ $s->nama }}</a>
                                <span class="block text-[10px] text-slate-500">NIS: {{ $s->nis ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-slate-700">{{ $s->jurusan }}</td>
                            <td class="py-3.5 px-4 font-medium text-slate-800">{{ $s->dudi?->nama_dudi ?? 'Mitra DUDI belum tercatat' }}</td>
                            <td class="py-3.5 px-4 text-center font-bold text-slate-800">
                                {{ $nilaiDirilis && $s->nilai_teknis_akhir !== null ? number_format($s->nilai_teknis_akhir, 1, ',', '.') : '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold text-slate-800">
                                {{ $nilaiDirilis && $s->nilai_non_teknis_akhir !== null ? number_format($s->nilai_non_teknis_akhir, 1, ',', '.') : '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-black text-slate-900 text-sm">
                                @if ($nilaiDirilis && $s->nilai_akhir !== null)
                                    {{ number_format($s->nilai_akhir, 1, ',', '.') }}
                                @else
                                    <span class="text-slate-400 italic">Belum tersedia</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-slate-400 font-medium">Belum ada siswa yang ditempatkan pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100">
            {{ $siswas->links() }}
        </div>
    </div>

</div>
@endsection
