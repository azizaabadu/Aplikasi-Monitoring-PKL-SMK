@extends('kepsek.layouts.app')

@section('title', 'Rekap Nilai PKL')
@section('header', 'Rekapitulasi Nilai Akhir PKL')
@section('subheader', 'Nilai akhir berbobot dihitung via PenilaianFinalCalculator dan langsung tersedia untuk Kepala Sekolah tanpa menunggu rilis (PRD N5, N6)')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col md:flex-row md:items-end justify-between gap-4">
    <form method="GET" action="{{ route('kepsek.nilai.index') }}" class="flex flex-wrap items-end gap-3">
        @if($periodeAktif)
            <input type="hidden" name="periode_id" value="{{ $periodeAktif->id }}">
        @endif

        <div>
            <label class="block text-[11px] font-medium text-slate-500 mb-1">Filter Jurusan</label>
            <select name="jurusan" onchange="this.form.submit()"
                    class="text-sm rounded-lg border-slate-300 px-3 py-1.5 text-slate-700">
                <option value="">Semua Jurusan</option>
                @foreach($jurusanList as $j)
                    <option value="{{ $j->nama_jurusan }}" {{ $selectedJurusan === $j->nama_jurusan ? 'selected' : '' }}>{{ $j->nama_jurusan }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-medium text-slate-500 mb-1">Filter Mitra DUDI</label>
            <select name="mitra_id" onchange="this.form.submit()"
                    class="text-sm rounded-lg border-slate-300 px-3 py-1.5 text-slate-700">
                <option value="">Semua Mitra</option>
                @foreach($mitraList as $m)
                    <option value="{{ $m->id }}" {{ $selectedMitra === $m->id ? 'selected' : '' }}>{{ $m->nama_dudi }}</option>
                @endforeach
            </select>
        </div>
    </form>

    @if($periodeAktif)
        <a href="{{ route('kepsek.nilai.export', array_filter(['periode_id' => $periodeAktif->id, 'jurusan' => $selectedJurusan, 'mitra_id' => $selectedMitra])) }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition">
            <span>Ekspor Excel {{ $selectedJurusan ? '(' . $selectedJurusan . ')' : '(Semua Jurusan)' }}</span>
        </a>
    @endif
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold">Siswa</th>
                    <th class="px-3 py-3 text-left font-semibold">Jurusan</th>
                    <th class="px-3 py-3 text-left font-semibold">Mitra DUDI</th>
                    @foreach($komponenHeaders as $kh)
                        <th class="px-3 py-3 text-center font-semibold">
                            {{ $kh->nama }}
                            <span class="block text-[10px] font-normal text-slate-400">({{ $kh->bobot }}%)</span>
                        </th>
                    @endforeach
                    <th class="px-4 py-3 text-center font-bold text-blue-800 bg-blue-50/60">Nilai Akhir</th>
                    <th class="px-3 py-3 text-center font-semibold">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($rekapData as $row)
                    @php $p = $row['penempatan']; @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <a href="{{ route('kepsek.siswa.show', ['penempatan' => $p->id, 'tab' => 'nilai']) }}"
                               class="font-semibold text-slate-900 hover:text-blue-600">
                                {{ $p->nama_siswa }}
                            </a>
                            <div class="text-[11px] text-slate-400">{{ $p->nis }} • {{ $p->kelas }}</div>
                        </td>
                        <td class="px-3 py-3 text-slate-700">{{ $p->nama_jurusan }}</td>
                        <td class="px-3 py-3 text-slate-700">{{ $p->nama_mitra ?? '-' }}</td>

                        @foreach($komponenHeaders as $kh)
                            @php $kompItem = $row['rincian'][$kh->id] ?? null; @endphp
                            <td class="px-3 py-3 text-center">
                                @if($kompItem && $kompItem['nilai'] !== null)
                                    <span class="font-medium text-slate-800">{{ number_format($kompItem['nilai'], 2) }}</span>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                            </td>
                        @endforeach

                        <td class="px-4 py-3 text-center font-bold text-sm text-blue-700 bg-blue-50/40">
                            {{ $row['nilai_akhir'] !== null ? number_format($row['nilai_akhir'], 2) : '-' }}
                        </td>

                        <td class="px-3 py-3 text-center whitespace-nowrap">
                            @if($row['dirilis'])
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700">Dirilis</span>
                            @elseif($row['terkunci'])
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700">Terkunci</span>
                            @elseif($row['lengkap'])
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-700">Siap Kunci</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[11px] bg-slate-100 text-slate-600">
                                    {{ $row['komponen_terisi'] }}/{{ $row['jumlah_komponen'] }} Komponen
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 5 + $komponenHeaders->count() }}" class="px-4 py-8 text-center text-slate-500">
                            Belum ada data nilai siswa untuk filter yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
