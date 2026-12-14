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
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Rekapitulasi Penilaian Akhir PKL (N5 & N6)</h1>
            <p class="text-xs text-slate-500 mt-1">Nilai akhir berbobot dihitung otomatis melalui PenilaianFinalCalculator dan langsung terbuka untuk Kepala Sekolah tanpa menunggu rilis.</p>
            <p class="mt-1 text-xs font-bold text-slate-700">Periode: {{ $periodeAktif?->tahun_ajaran ?? 'Belum ada periode PKL' }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            @if ($periodeAktif)
                <a href="{{ route('kepsek.penilaian.export', array_filter(['periode_id' => $periodeAktif->id, 'jurusan' => $selectedJurusan, 'mitra_id' => $selectedMitra])) }}"
                   class="px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs shadow-sm transition flex items-center gap-2">
                    <i class="fa-solid fa-file-excel"></i>
                    <span>Ekspor Excel {{ $selectedJurusan ? '(' . $selectedJurusan . ')' : '' }}</span>
                </a>
            @endif
            <button onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-sm transition flex items-center gap-2">
                <i class="fa-solid fa-print text-slate-500"></i>
                <span>Cetak / PDF</span>
            </button>
        </div>
    </div>

    @if ($periodeAktif && ! ($periodeAktif->nilai_dirilis ?? false))
        <div role="status" class="flex items-center gap-3 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs font-semibold text-sky-900">
            <i class="fa-solid fa-eye text-sky-600 text-sm"></i>
            <span>Status periode saat ini: <strong>Belum dirilis ke siswa/orang tua</strong>. Sesuai PRD N5, Kepala Sekolah tetap dapat memantau seluruh komponen dan nilai akhir berbobot secara real-time.</span>
        </div>
    @endif

    <!-- TABEL REKAPITULASI NILAI -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">

        <!-- Filter Bar -->
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
            <form method="GET" action="{{ route('kepsek.penilaian') }}" class="flex flex-wrap items-center gap-2">
                @if ($periodeAktif)
                    <input type="hidden" name="periode_id" value="{{ $periodeAktif->id }}">
                @endif

                <select name="jurusan" onchange="this.form.submit()" class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-sky-500">
                    <option value="">Semua Kompetensi Keahlian</option>
                    @foreach ($jurusanList as $jur)
                        <option value="{{ $jur }}" {{ $selectedJurusan === $jur ? 'selected' : '' }}>{{ $jur }}</option>
                    @endforeach
                </select>

                <select name="mitra_id" onchange="this.form.submit()" class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-sky-500">
                    <option value="">Semua Mitra DUDI</option>
                    @foreach ($mitraList as $m)
                        <option value="{{ $m->id }}" {{ $selectedMitra === (int)$m->id ? 'selected' : '' }}>{{ $m->nama_dudi }}</option>
                    @endforeach
                </select>

                @if ($selectedJurusan || $selectedMitra)
                    <a href="{{ route('kepsek.penilaian', $periodeAktif ? ['periode_id' => $periodeAktif->id] : []) }}" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-500 hover:text-slate-800">
                        Reset Filter
                    </a>
                @endif
            </form>

            <span class="text-xs font-semibold text-slate-500">
                Menampilkan {{ $rekapData->count() }} data siswa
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
                        @foreach ($komponenHeaders as $kh)
                            <th class="py-3 px-3 text-center">
                                {{ $kh->nama }}
                                <span class="block text-[9px] font-normal text-slate-400">Bobot {{ $kh->bobot }}%</span>
                            </th>
                        @endforeach
                        <th class="py-3 px-4 text-center bg-sky-50/70 text-sky-900">Nilai Akhir Berbobot</th>
                        <th class="py-3 px-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($rekapData as $index => $row)
                        @php($p = $row['penempatan'])
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3.5 px-4 font-bold text-slate-400">{{ $index + 1 }}</td>
                            <td class="py-3.5 px-4">
                                <a href="{{ route('kepsek.siswa', ['siswa' => $p->siswa_id, 'periode_id' => $periodeAktif?->id]) }}#nilai" class="font-extrabold text-slate-900 hover:text-sky-700 hover:underline">{{ $p->nama_siswa }}</a>
                                <span class="block text-[10px] text-slate-500">NIS: {{ $p->nis ?? '-' }} • {{ $p->kelas ?? '' }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-slate-700">{{ $p->nama_jurusan }}</td>
                            <td class="py-3.5 px-4 font-medium text-slate-800">{{ $p->nama_mitra ?? '-' }}</td>

                            @foreach ($komponenHeaders as $kh)
                                @php($kompItem = $row['rincian'][$kh->id] ?? null)
                                <td class="py-3.5 px-3 text-center font-bold text-slate-800">
                                    {{ ($kompItem && $kompItem['nilai'] !== null) ? number_format($kompItem['nilai'], 2, ',', '.') : '-' }}
                                </td>
                            @endforeach

                            <td class="py-3.5 px-4 text-center font-black text-sky-800 bg-sky-50/40 text-sm">
                                {{ $row['nilai_akhir'] !== null ? number_format($row['nilai_akhir'], 2, ',', '.') : '-' }}
                            </td>

                            <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                @if ($row['dirilis'])
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">Dirilis</span>
                                @elseif ($row['terkunci'])
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-sky-50 text-sky-800 border border-sky-200">Terkunci</span>
                                @elseif ($row['lengkap'])
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-800 border border-amber-200">Siap Kunci</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                        {{ $row['komponen_terisi'] }}/{{ $row['jumlah_komponen'] }} Komponen
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 6 + $komponenHeaders->count() }}" class="text-center py-8 text-slate-400 font-medium">Belum ada siswa yang ditempatkan pada periode dan filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
