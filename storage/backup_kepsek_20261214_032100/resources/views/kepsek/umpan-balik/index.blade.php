@extends('kepsek.layouts.app')

@section('title', 'Umpan Balik DUDI')
@section('header', 'Umpan Balik Mitra DUDI & Rekap Evaluasi')
@section('subheader', 'Pantau apresiasi, saran perbaikan, pelanggaran, masukan untuk sekolah (PRD 6.3), serta rekap per mitra dan jurusan (PRD U6)')

@section('content')
<div x-data="{ activeSection: 'daftar' }" class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
        <div class="flex gap-2">
            <button type="button" @click="activeSection = 'daftar'"
                    :class="activeSection === 'daftar' ? 'bg-blue-600 text-white' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50'"
                    class="px-4 py-2 rounded-lg text-sm font-semibold transition">
                Daftar Umpan Balik ({{ $umpanBalikList->count() }})
            </button>
            <button type="button" @click="activeSection = 'rekap'"
                    :class="activeSection === 'rekap' ? 'bg-blue-600 text-white' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50'"
                    class="px-4 py-2 rounded-lg text-sm font-semibold transition">
                Rekap per Mitra & Jurusan (U6)
            </button>
        </div>
    </div>

    <!-- SECTION 1: DAFTAR UMPAN BALIK -->
    <div x-show="activeSection === 'daftar'" class="space-y-4">
        <form method="GET" action="{{ route('kepsek.umpan-balik.index') }}"
              class="bg-white rounded-xl border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            @if($periodeAktif)
                <input type="hidden" name="periode_id" value="{{ $periodeAktif->id }}">
            @endif

            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Kategori Umpan Balik</label>
                <select name="kategori" onchange="this.form.submit()" class="w-full text-sm rounded-lg border-slate-300">
                    <option value="semua" {{ $selectedJenis === 'semua' ? 'selected' : '' }}>Semua Kategori</option>
                    <option value="pelanggaran" {{ $selectedJenis === 'pelanggaran' ? 'selected' : '' }}>Pelanggaran</option>
                    <option value="saran_perbaikan" {{ $selectedJenis === 'saran_perbaikan' ? 'selected' : '' }}>Saran Perbaikan</option>
                    <option value="apresiasi" {{ $selectedJenis === 'apresiasi' ? 'selected' : '' }}>Apresiasi</option>
                    <option value="masukan_sekolah" {{ $selectedJenis === 'masukan_sekolah' ? 'selected' : '' }}>Masukan untuk Sekolah</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Status</label>
                <select name="status" onchange="this.form.submit()" class="w-full text-sm rounded-lg border-slate-300">
                    <option value="semua" {{ $selectedStatus === 'semua' ? 'selected' : '' }}>Semua Status</option>
                    <option value="baru" {{ $selectedStatus === 'baru' ? 'selected' : '' }}>Baru</option>
                    <option value="sedang_ditindaklanjuti" {{ $selectedStatus === 'sedang_ditindaklanjuti' ? 'selected' : '' }}>Sedang Ditindaklanjuti</option>
                    <option value="selesai" {{ $selectedStatus === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    <option value="sudah_dibaca" {{ $selectedStatus === 'sudah_dibaca' ? 'selected' : '' }}>Sudah Dibaca</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Jurusan</label>
                <select name="jurusan" onchange="this.form.submit()" class="w-full text-sm rounded-lg border-slate-300">
                    <option value="">Semua Jurusan</option>
                    @foreach($jurusanList as $j)
                        <option value="{{ $j->nama_jurusan }}" {{ $selectedJurusan === $j->nama_jurusan ? 'selected' : '' }}>{{ $j->nama_jurusan }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Mitra DUDI</label>
                <select name="mitra_id" onchange="this.form.submit()" class="w-full text-sm rounded-lg border-slate-300">
                    <option value="">Semua Mitra</option>
                    @foreach($mitraList as $m)
                        <option value="{{ $m->id }}" {{ $selectedMitra === $m->id ? 'selected' : '' }}>{{ $m->nama_dudi }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <div class="space-y-3">
            @forelse($umpanBalikList as $ub)
                <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-col md:flex-row md:items-start justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            @php
                                $jenisBadge = match($ub->kategori) {
                                    'pelanggaran'     => 'bg-rose-100 text-rose-700',
                                    'saran_perbaikan' => 'bg-amber-100 text-amber-800',
                                    'apresiasi'       => 'bg-emerald-100 text-emerald-700',
                                    default           => 'bg-indigo-100 text-indigo-700',
                                };
                            @endphp
                            <span class="px-2.5 py-0.5 rounded text-xs font-bold uppercase {{ $jenisBadge }}">
                                {{ str_replace('_', ' ', $ub->kategori) }}
                            </span>

                            @if($ub->tingkat)
                                <span class="px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-700">
                                    Tingkat: {{ ucfirst($ub->tingkat) }}
                                </span>
                            @endif

                            @if($ub->status === 'baru')
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-rose-600 text-white uppercase">Baru</span>
                            @else
                                <span class="px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-600">
                                    {{ str_replace('_', ' ', ucfirst($ub->status)) }}
                                </span>
                            @endif
                        </div>

                        <div class="text-xs text-slate-500">
                            Mitra: <strong class="text-slate-800">{{ $ub->nama_mitra }}</strong>
                            @if($ub->nama_siswa && $ub->resolved_penempatan_id)
                                • Siswa: <a href="{{ route('kepsek.siswa.show', ['penempatan' => $ub->resolved_penempatan_id, 'tab' => 'umpan-balik']) }}" class="font-semibold text-blue-600 hover:underline">{{ $ub->nama_siswa }}</a> ({{ $ub->nama_jurusan }})
                            @elseif($ub->nama_siswa)
                                • Siswa: <strong class="text-slate-800">{{ $ub->nama_siswa }}</strong> ({{ $ub->nama_jurusan }})
                            @else
                                • <span class="italic">Masukan Umum untuk Sekolah</span>
                            @endif
                        </div>

                        @if($ub->judul)
                            <div class="font-semibold text-sm text-slate-900 pt-1">{{ $ub->judul }}</div>
                        @endif
                        <p class="text-sm text-slate-800">{{ $ub->deskripsi }}</p>

                        @if($ub->catatan_tindak_lanjut)
                            <div class="mt-2 p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-700">
                                <strong>Tindak Lanjut Guru:</strong> {{ $ub->catatan_tindak_lanjut }}
                            </div>
                        @endif
                    </div>

                    <div class="shrink-0">
                        @if(in_array($ub->kategori, ['apresiasi', 'masukan_sekolah', 'masukan_untuk_sekolah']) && ! in_array($ub->status, ['sudah_dibaca', 'selesai']))
                            <form method="POST" action="{{ route('kepsek.umpan-balik.read', $ub->id) }}">
                                @csrf
                                <button type="submit"
                                        class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-blue-600 hover:bg-blue-700 text-white transition">
                                    Tandai Sudah Dibaca
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                    Tidak ada umpan balik ditemukan pada periode dan filter ini.
                </div>
            @endforelse
        </div>
    </div>

    <!-- SECTION 2: REKAP UMPAN BALIK PER MITRA & PER JURUSAN (PRD U6 - P2) -->
    <div x-show="activeSection === 'rekap'" style="display: none;" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-slate-900 text-sm">Rekap Umpan Balik per Mitra DUDI</h2>
                <p class="text-xs text-slate-500">Evaluasi kelayakan kemitraan berdasarkan apresiasi dan pelanggaran</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold">Mitra DUDI</th>
                            <th class="px-2.5 py-2.5 text-center font-semibold text-emerald-700">Apresiasi</th>
                            <th class="px-2.5 py-2.5 text-center font-semibold text-amber-700">Saran</th>
                            <th class="px-2.5 py-2.5 text-center font-semibold text-rose-700">Pelanggaran</th>
                            <th class="px-2.5 py-2.5 text-center font-semibold text-indigo-700">Masukan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($rekapPerMitra as $rm)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ $rm->nama_mitra }}</td>
                                <td class="px-2.5 py-2.5 text-center font-semibold text-emerald-700">{{ $rm->apresiasi }}</td>
                                <td class="px-2.5 py-2.5 text-center text-amber-700">{{ $rm->saran_perbaikan }}</td>
                                <td class="px-2.5 py-2.5 text-center font-semibold text-rose-700">
                                    {{ $rm->pelanggaran }}
                                    @if($rm->pelanggaran_berat > 0)
                                        <span class="text-[10px] text-rose-600">({{ $rm->pelanggaran_berat }} berat)</span>
                                    @endif
                                </td>
                                <td class="px-2.5 py-2.5 text-center text-indigo-700">{{ $rm->masukan_sekolah }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada data rekap per mitra.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-slate-900 text-sm">Rekap Umpan Balik per Jurusan</h2>
                <p class="text-xs text-slate-500">Perbandingan performa siswa PKL antar kompetensi keahlian</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold">Jurusan</th>
                            <th class="px-3 py-2.5 text-center font-semibold text-emerald-700">Apresiasi</th>
                            <th class="px-3 py-2.5 text-center font-semibold text-amber-700">Saran</th>
                            <th class="px-3 py-2.5 text-center font-semibold text-rose-700">Pelanggaran</th>
                            <th class="px-3 py-2.5 text-center font-semibold">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($rekapPerJurusan as $rj)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ $rj->nama_jurusan }}</td>
                                <td class="px-3 py-2.5 text-center font-semibold text-emerald-700">{{ $rj->apresiasi }}</td>
                                <td class="px-3 py-2.5 text-center text-amber-700">{{ $rj->saran_perbaikan }}</td>
                                <td class="px-3 py-2.5 text-center font-semibold text-rose-700">
                                    {{ $rj->pelanggaran }}
                                    @if($rj->pelanggaran_berat > 0)
                                        <span class="text-[10px] text-rose-600">({{ $rj->pelanggaran_berat }} berat)</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-center font-bold">{{ $rj->total }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada data rekap per jurusan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
