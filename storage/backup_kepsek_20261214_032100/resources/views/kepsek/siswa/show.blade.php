@extends('kepsek.layouts.app')

@section('title', 'Detail Siswa PKL — ' . $penempatan->nama_siswa)
@section('header', $penempatan->nama_siswa)
@section('subheader', 'NIS: ' . $penempatan->nis . ' • ' . $penempatan->kelas . ' (' . $penempatan->nama_jurusan . ') • Tahun Ajaran ' . $penempatan->tahun_ajaran)

@section('content')
<div x-data="{ tab: '{{ $activeTab }}' }" class="space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
        <div>
            <div class="text-xs text-slate-400">Mitra DUDI</div>
            <div class="font-semibold text-slate-900 mt-0.5">{{ $penempatan->nama_mitra ?? 'Belum ditentukan' }}</div>
            <div class="text-xs text-slate-500">{{ $penempatan->bidang_usaha ?? '' }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-400">Pimpinan / Pembimbing DUDI</div>
            <div class="font-semibold text-slate-900 mt-0.5">{{ $penempatan->nama_pembimbing_dudi ?? '-' }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-400">Guru Pembimbing Sekolah</div>
            <div class="font-semibold text-slate-900 mt-0.5">{{ $penempatan->nama_guru ?? '-' }}</div>
            <div class="text-xs text-slate-500">{{ $penempatan->nip_guru ? 'NIP: ' . $penempatan->nip_guru : '' }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-400">Nilai Akhir Berbobot</div>
            <div class="text-2xl font-bold text-blue-600 mt-0.5">
                {{ $penilaian['nilai_akhir'] !== null ? number_format($penilaian['nilai_akhir'], 2) : '-' }}
            </div>
            <div class="text-xs text-slate-500">
                {{ $penilaian['dirilis'] ? 'Sudah Dirilis' : ($penilaian['terkunci'] ? 'Terkunci (Belum Dirilis)' : 'Belum Dikunci') }}
            </div>
        </div>
    </div>

    <div class="border-b border-slate-200 flex flex-wrap gap-2">
        @php
            $tabs = [
                'profil'      => 'Profil & Ringkasan',
                'logbook'     => 'Logbook (' . $logbookList->count() . ')',
                'kondisi'     => 'Kehadiran & Kondisi (' . $checkinList->count() . ')',
                'kunjungan'   => 'Kunjungan Guru (' . $kunjunganList->count() . ')',
                'umpan-balik' => 'Umpan Balik (' . $umpanBalikList->count() . ')',
                'nilai'       => 'Penilaian PKL',
            ];
        @endphp

        @foreach($tabs as $key => $label)
            <button type="button" @click="tab = '{{ $key }}'"
                    :class="tab === '{{ $key }}' ? 'border-blue-600 text-blue-600 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-800'"
                    class="px-4 py-2.5 text-sm border-b-2 transition">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <!-- Tab 1: Profil -->
    <div x-show="tab === 'profil'" class="bg-white rounded-xl border border-slate-200 p-6 grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
        <div class="space-y-3">
            <h3 class="font-semibold text-slate-900 border-b pb-2">Identitas Siswa</h3>
            <div class="flex justify-between"><span class="text-slate-500">Nama Lengkap</span><span class="font-medium">{{ $penempatan->nama_siswa }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">NIS</span><span class="font-medium">{{ $penempatan->nis }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Kelas / Jurusan</span><span class="font-medium">{{ $penempatan->kelas }} — {{ $penempatan->nama_jurusan }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Kontak Siswa</span><span class="font-medium">{{ $penempatan->kontak_siswa ?? '-' }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Status Penempatan</span><span class="font-semibold uppercase text-emerald-700">{{ str_replace('_', ' ', $penempatan->status) }}</span></div>
        </div>
        <div class="space-y-3">
            <h3 class="font-semibold text-slate-900 border-b pb-2">Informasi Lokasi PKL</h3>
            <div class="flex justify-between"><span class="text-slate-500">Nama Mitra</span><span class="font-medium">{{ $penempatan->nama_mitra ?? '-' }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Alamat</span><span class="font-medium text-right max-w-xs">{{ $penempatan->alamat_mitra ?? '-' }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Kontak Mitra</span><span class="font-medium">{{ $penempatan->kontak_mitra ?? '-' }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Periode PKL</span><span class="font-medium">{{ $penempatan->tanggal_mulai }} s.d. {{ $penempatan->tanggal_selesai }}</span></div>
        </div>
    </div>

    <!-- Tab 2: Logbook (`jurnals`) -->
    <div x-show="tab === 'logbook'" style="display: none;" class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Tanggal & Jam</th>
                        <th class="px-4 py-3 text-left font-semibold">Kegiatan</th>
                        <th class="px-4 py-3 text-left font-semibold">Hasil & Kendala</th>
                        <th class="px-4 py-3 text-center font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logbookList as $lb)
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-semibold text-slate-900">{{ $lb->tanggal }}</div>
                                <div class="text-slate-500">{{ $lb->jam_mulai }} - {{ $lb->jam_selesai }}</div>
                                @if($lb->terlambat)
                                    <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold">Terlambat</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-800">{{ $lb->kegiatan }}</td>
                            <td class="px-4 py-3 text-slate-600">
                                <div><strong>Hasil:</strong> {{ $lb->hasil ?? '-' }}</div>
                                @if($lb->kendala)
                                    <div class="text-rose-600 mt-0.5"><strong>Kendala:</strong> {{ $lb->kendala }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full font-medium {{ $lb->status === 'disahkan' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-700' }}">
                                    {{ str_replace('_', ' ', ucfirst($lb->status)) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada catatan logbook.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tab 3: Kehadiran & Kondisi (`absensis`) -->
    <div x-show="tab === 'kondisi'" style="display: none;" class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Tanggal</th>
                        <th class="px-4 py-3 text-center font-semibold">Kehadiran</th>
                        <th class="px-4 py-3 text-center font-semibold">Kondisi</th>
                        <th class="px-4 py-3 text-left font-semibold">Catatan Siswa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($checkinList as $ci)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $ci->tanggal }}</td>
                            <td class="px-4 py-3 text-center uppercase font-semibold">{{ $ci->status }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full {{ ($ci->kondisi === 'baik' && empty($ci->ada_kendala)) ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700 font-semibold' }}">
                                    {{ $ci->kondisi ? str_replace('_', ' ', ucfirst($ci->kondisi)) : ($ci->ada_kendala ? 'Ada Kendala' : 'Baik') }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $ci->catatan ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada riwayat check-in harian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tab 4: Kunjungan Monitoring Guru (`kunjungan_monitorings` termasuk internal = 1 - PRD K5) -->
    <div x-show="tab === 'kunjungan'" style="display: none;" class="space-y-4">
        <div class="bg-blue-50 border border-blue-200 rounded-xl px-4 py-3 text-xs text-blue-800">
            Sesuai hak akses PRD K5, Kepala Sekolah dapat melihat seluruh laporan kunjungan monitoring guru pembimbing, termasuk catatan yang ditandai <strong>Internal</strong>.
        </div>

        @forelse($kunjunganList as $kj)
            <div class="bg-white rounded-xl border {{ $kj->internal ? 'border-amber-300 bg-amber-50/20' : 'border-slate-200' }} p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <span class="font-bold text-sm text-slate-900">Kunjungan Tanggal {{ $kj->tanggal }}</span>
                        <span class="text-xs text-slate-500 ml-2">oleh {{ $kj->nama_guru ?? 'Guru Pembimbing' }}</span>
                    </div>
                    @if($kj->internal)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                            Catatan Internal (Khusus Sekolah)
                        </span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">
                            Catatan Umum
                        </span>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                    <div>
                        <div class="font-semibold text-slate-500 uppercase">Kondisi Siswa</div>
                        <p class="mt-1 text-slate-800">{{ $kj->kondisi_siswa }}</p>
                    </div>
                    <div>
                        <div class="font-semibold text-slate-500 uppercase">Kondisi Tempat Kerja</div>
                        <p class="mt-1 text-slate-800">{{ $kj->kondisi_tempat }}</p>
                    </div>
                    <div>
                        <div class="font-semibold text-slate-500 uppercase">Tindak Lanjut</div>
                        <p class="mt-1 text-slate-800">{{ $kj->tindak_lanjut ?? '-' }}</p>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Belum ada catatan kunjungan monitoring guru untuk siswa ini.
            </div>
        @endforelse
    </div>

    <!-- Tab 5: Umpan Balik DUDI (`dudi_feedback`) -->
    <div x-show="tab === 'umpan-balik'" style="display: none;" class="space-y-3">
        @forelse($umpanBalikList as $ub)
            <div class="bg-white rounded-xl border border-slate-200 p-4 text-sm">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="font-bold uppercase text-xs px-2 py-0.5 rounded {{ $ub->kategori === 'pelanggaran' ? 'bg-rose-100 text-rose-700' : ($ub->kategori === 'apresiasi' ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700') }}">
                            {{ str_replace('_', ' ', $ub->kategori) }}
                        </span>
                        @if($ub->tingkat)
                            <span class="text-xs font-semibold text-slate-600">Tingkat: {{ ucfirst($ub->tingkat) }}</span>
                        @endif
                    </div>
                    <span class="text-xs text-slate-500">Status: <strong>{{ str_replace('_', ' ', ucfirst($ub->status)) }}</strong></span>
                </div>
                @if($ub->judul)
                    <div class="font-semibold text-slate-900 mt-2">{{ $ub->judul }}</div>
                @endif
                <p class="mt-1 text-slate-800">{{ $ub->deskripsi }}</p>
                @if($ub->catatan_tindak_lanjut)
                    <div class="mt-2 p-2.5 rounded-lg bg-slate-50 text-xs text-slate-700">
                        <strong>Tindak Lanjut Guru:</strong> {{ $ub->catatan_tindak_lanjut }}
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Belum ada umpan balik DUDI terkait siswa ini.
            </div>
        @endforelse
    </div>

    <!-- Tab 6: Penilaian PKL -->
    <div x-show="tab === 'nilai'" style="display: none;" class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="font-semibold text-slate-900 text-sm">Rincian Komponen & Nilai Akhir Berbobot</h3>
                <p class="text-xs text-slate-500">Dihitung otomatis oleh PenilaianFinalCalculator dan langsung dapat dipantau Kepala Sekolah sebelum dirilis</p>
            </div>
            <div class="text-right">
                <span class="text-xs text-slate-500 block">Nilai Akhir</span>
                <span class="text-xl font-bold text-blue-600">
                    {{ $penilaian['nilai_akhir'] !== null ? number_format($penilaian['nilai_akhir'], 2) : '-' }}
                </span>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Komponen Penilaian</th>
                        <th class="px-4 py-3 text-center font-semibold">Penilai</th>
                        <th class="px-4 py-3 text-center font-semibold">Bobot</th>
                        <th class="px-4 py-3 text-center font-semibold">Nilai (0-100)</th>
                        <th class="px-4 py-3 text-center font-semibold">Sumbangan</th>
                        <th class="px-4 py-3 text-left font-semibold">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($penilaian['komponen'] as $komp)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $komp['nama'] }}</td>
                            <td class="px-4 py-3 text-center text-slate-600">{{ str_replace('_', ' ', ucfirst($komp['penilai'])) }}</td>
                            <td class="px-4 py-3 text-center font-semibold">{{ $komp['bobot'] }}%</td>
                            <td class="px-4 py-3 text-center font-bold text-slate-900">
                                {{ $komp['nilai'] !== null ? number_format($komp['nilai'], 2) : 'Belum diisi' }}
                            </td>
                            <td class="px-4 py-3 text-center text-blue-700 font-semibold">
                                {{ $komp['sumbangan'] !== null ? number_format($komp['sumbangan'], 2) : '-' }}
                            </td>
                            <td class="px-4 py-3 text-slate-500">{{ $komp['catatan'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Komponen penilaian belum diatur untuk jurusan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
