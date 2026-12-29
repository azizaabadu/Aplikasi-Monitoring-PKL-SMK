@extends('layouts.kepsek')

@section('title', 'Detail Siswa - Portal Kepala Sekolah')

@section('content')
<div class="mx-auto max-w-7xl space-y-5">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <p class="text-xs font-semibold text-slate-500">
            <a href="{{ route('kepsek.dashboard', $periodeAktif ? ['periode_id' => $periodeAktif->id] : []) }}" class="hover:text-sky-700">Dashboard</a>
            <span class="px-1">/</span> Detail siswa
        </p>
        <div class="mt-1 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-black text-slate-950">{{ $siswa->nama }}</h1>
                <p class="mt-1 text-xs text-slate-600">{{ $siswa->kelas }} · {{ $siswa->jurusan }} · NIS {{ $siswa->nis ?? '-' }} · Periode {{ $periodeAktif?->tahun_ajaran ?? 'belum tersedia' }}</p>
            </div>
            @if ($penilaianFinal && $penilaianFinal['nilai_akhir'] !== null)
                <div class="rounded-xl bg-sky-50 border border-sky-200 px-4 py-2.5 text-right">
                    <span class="text-[10px] font-bold uppercase text-sky-700 block">Nilai Akhir Berbobot</span>
                    <span class="text-xl font-black text-sky-900">{{ number_format($penilaianFinal['nilai_akhir'], 2, ',', '.') }}</span>
                </div>
            @endif
        </div>
        <nav class="mt-4 flex flex-wrap gap-2 text-xs font-bold">
            @foreach ([
                'profil'      => 'Profil',
                'logbook'     => 'Logbook (' . $jurnals->count() . ')',
                'kondisi'     => 'Kondisi (' . $absensis->count() . ')',
                'kunjungan'   => 'Kunjungan Guru (' . $kunjungans->count() . ')',
                'umpan-balik' => 'Umpan Balik (' . $feedbacks->count() . ')',
                'nilai'       => 'Nilai',
            ] as $id => $label)
                <a href="#{{ $id }}" class="rounded-lg bg-slate-100 px-3 py-2 text-slate-700 hover:bg-sky-100 hover:text-sky-900">{{ $label }}</a>
            @endforeach
        </nav>
    </section>

    <section id="profil" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-extrabold text-slate-950">Profil dan penempatan</h2>
        <dl class="mt-4 grid gap-4 text-xs sm:grid-cols-2 lg:grid-cols-3">
            <div><dt class="font-semibold text-slate-500">Nama</dt><dd class="mt-1 font-bold text-slate-900">{{ $siswa->nama }}</dd></div>
            <div><dt class="font-semibold text-slate-500">NIS</dt><dd class="mt-1 font-bold text-slate-900">{{ $siswa->nis ?? '-' }}</dd></div>
            <div><dt class="font-semibold text-slate-500">Kelas / Jurusan</dt><dd class="mt-1 font-bold text-slate-900">{{ $siswa->kelas ?? '-' }} / {{ $siswa->jurusan ?? '-' }}</dd></div>
            <div><dt class="font-semibold text-slate-500">Guru pembimbing</dt><dd class="mt-1 font-bold text-slate-900">{{ $siswa->guru?->user?->name ?? $siswa->guru?->nama ?? 'Belum ditetapkan' }}</dd></div>
            <div><dt class="font-semibold text-slate-500">Status penempatan</dt><dd class="mt-1 font-bold text-slate-900">{{ $penempatan?->status ? ucfirst(str_replace('_', ' ', $penempatan->status)) : 'Belum ada penempatan periode ini' }}</dd></div>
            <div><dt class="font-semibold text-slate-500">Mitra DUDI</dt><dd class="mt-1 font-bold text-slate-900">{{ $penempatan?->dudi?->nama_dudi ?? 'Belum ditetapkan' }}</dd></div>
        </dl>

        @if ($penempatan?->histories?->isNotEmpty())
            <div class="mt-5 border-t border-slate-100 pt-4">
                <h3 class="text-sm font-extrabold text-slate-900">Riwayat penempatan</h3>
                <ol class="mt-3 space-y-3">
                    @foreach ($penempatan->histories->sortByDesc('created_at') as $history)
                        <li class="rounded-xl border border-slate-200 p-3 text-xs">
                            <p class="font-bold text-slate-800">{{ ucfirst($history->aksi) }} · {{ $history->user?->name ?? 'Pengguna' }} · {{ $history->created_at?->translatedFormat('d M Y, H:i') }}</p>
                            <p class="mt-1 text-slate-600">{{ $history->dudiSebelum?->nama_dudi ?? 'Belum ada mitra' }} → {{ $history->dudiSesudah?->nama_dudi ?? 'Belum tercatat' }}</p>
                            @if ($history->alasan)
                                <p class="mt-1 text-slate-700"><span class="font-semibold">Alasan:</span> {{ $history->alasan }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    </section>

    <section id="logbook" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-extrabold text-slate-950">Logbook periode ini</h2>
        <div class="mt-3 space-y-3">
            @forelse ($jurnals as $jurnal)
                <article class="rounded-xl border border-slate-200 p-4 text-xs">
                    <div class="flex flex-wrap justify-between gap-2">
                        <time class="font-semibold text-slate-600">{{ $jurnal->tanggal?->translatedFormat('d M Y') }}</time>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 font-bold text-slate-700">{{ $jurnal->status }}</span>
                    </div>
                    <p class="mt-2 font-bold text-slate-900">{{ $jurnal->kegiatan }}</p>
                    @if ($jurnal->hasil)<p class="mt-1 text-slate-700"><strong>Hasil:</strong> {{ $jurnal->hasil }}</p>@endif
                    @if ($jurnal->kendala)<p class="mt-1 text-slate-700"><strong>Kendala:</strong> {{ $jurnal->kendala }}</p>@endif
                </article>
            @empty
                <p class="rounded-xl bg-slate-50 p-4 text-xs text-slate-600">Belum ada logbook terkirim pada periode ini.</p>
            @endforelse
        </div>
    </section>

    <section id="kondisi" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-extrabold text-slate-950">Kondisi dan kehadiran</h2>
        <div class="mt-3 space-y-3">
            @forelse ($absensis as $absensi)
                <article class="rounded-xl border border-slate-200 p-4 text-xs">
                    <div class="flex flex-wrap justify-between gap-2">
                        <time class="font-semibold text-slate-600">{{ $absensi->tanggal?->translatedFormat('d M Y') }}</time>
                        <span class="font-bold text-slate-800">{{ $absensi->status }} · @include('shared.partials.attendance-condition', ['attendance' => $absensi])</span>
                    </div>
                    @if ($absensi->jam_masuk)<p class="mt-1 text-slate-600">Jam masuk: {{ substr($absensi->jam_masuk, 0, 5) }}</p>@endif
                    @if ($absensi->catatan)<p class="mt-1 text-slate-700">{{ $absensi->catatan }}</p>@endif
                </article>
            @empty
                <p class="rounded-xl bg-slate-50 p-4 text-xs text-slate-600">Belum ada catatan kehadiran pada periode ini.</p>
            @endforelse
        </div>
    </section>

    <!-- TAB KUNJUNGAN GURU MONITORING (TERMASUK CATATAN INTERNAL - PRD K5) -->
    <section id="kunjungan" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-extrabold text-slate-950">Catatan Kunjungan Guru Pembimbing (PRD K5)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Mencakup seluruh hasil monitoring lapangan guru pembimbing, termasuk catatan internal khusus pimpinan sekolah.</p>
            </div>
            <span class="rounded-full bg-sky-50 border border-sky-200 px-3 py-1 text-[10px] font-extrabold text-sky-800">
                Akses Kepala Sekolah (Termasuk Internal)
            </span>
        </div>

        <div class="mt-4 space-y-3">
            @forelse ($kunjungans as $kj)
                @php($isInternal = ! empty($kj->internal))
                <article class="rounded-xl border {{ $isInternal ? 'border-amber-300 bg-amber-50/30' : 'border-slate-200' }} p-4 text-xs space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="font-extrabold text-slate-900">
                            <i class="fa-solid fa-calendar-check text-sky-600 mr-1"></i>
                            Tanggal {{ \Illuminate\Support\Carbon::parse($kj->tanggal)->translatedFormat('d M Y') }}
                            <span class="font-semibold text-slate-500">· oleh {{ $kj->nama_guru ?? 'Guru Pembimbing' }}</span>
                        </div>
                        @if ($isInternal)
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 border border-amber-300 px-2.5 py-0.5 text-[10px] font-extrabold text-amber-900">
                                <i class="fa-solid fa-lock text-[9px]"></i> Catatan Internal (Khusus Sekolah)
                            </span>
                        @else
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold text-slate-600">Catatan Umum</span>
                        @endif
                    </div>

                    <div class="grid gap-3 sm:grid-cols-3 pt-1">
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Kondisi Siswa</span>
                            <p class="mt-0.5 text-slate-800">{{ $kj->kondisi_siswa ?? '-' }}</p>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Kondisi Tempat Kerja</span>
                            <p class="mt-0.5 text-slate-800">{{ $kj->kondisi_tempat ?? '-' }}</p>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Tindak Lanjut</span>
                            <p class="mt-0.5 text-slate-800">{{ $kj->tindak_lanjut ?? '-' }}</p>
                        </div>
                    </div>
                </article>
            @empty
                <p class="rounded-xl bg-slate-50 p-4 text-xs text-slate-600">Belum ada catatan kunjungan monitoring guru pada periode ini.</p>
            @endforelse
        </div>
    </section>

    <section id="umpan-balik" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-extrabold text-slate-950">Umpan balik DUDI</h2>
        <div class="mt-3 space-y-3">
            @forelse ($feedbacks as $feedback)
                <article class="rounded-xl border border-slate-200 p-4 text-xs">
                    <div class="flex flex-wrap justify-between gap-2">
                        <h3 class="font-bold text-slate-900">{{ $feedback->judul }}</h3>
                        <span class="font-bold text-slate-700">{{ $feedback->kategori }}{{ $feedback->tingkat ? ' · '.$feedback->tingkat : '' }}</span>
                    </div>
                    <p class="mt-2 whitespace-pre-line text-slate-700">{{ $feedback->deskripsi }}</p>
                    <p class="mt-2 text-slate-500">{{ $feedback->dudi?->nama_dudi ?? 'DUDI' }} · {{ ucfirst($feedback->status) }}</p>
                    @if ($feedback->catatan_tindak_lanjut)<p class="mt-2 rounded-lg bg-sky-50 p-3 text-sky-900"><strong>Tindak lanjut:</strong> {{ $feedback->catatan_tindak_lanjut }}</p>@endif
                </article>
            @empty
                <p class="rounded-xl bg-slate-50 p-4 text-xs text-slate-600">Belum ada umpan balik pada periode ini.</p>
            @endforelse
        </div>
    </section>

    <section id="nilai" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-extrabold text-slate-950">Penilaian Akhir Berbobot (PRD N5)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Dihitung otomatis melalui PenilaianFinalCalculator dan langsung tersedia untuk Kepala Sekolah tanpa menunggu rilis.</p>
            </div>
            @if ($penilaianFinal)
                <div class="text-right">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Nilai Akhir</span>
                    <span class="text-xl font-black text-sky-800">
                        {{ $penilaianFinal['nilai_akhir'] !== null ? number_format($penilaianFinal['nilai_akhir'], 2, ',', '.') : '-' }}
                    </span>
                </div>
            @endif
        </div>

        @if (! $penilaianFinal || empty($penilaianFinal['komponen']))
            <p class="mt-3 rounded-xl bg-slate-50 p-4 text-xs text-slate-700">Belum ada komponen atau nilai yang tersimpan pada periode ini.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                            <th class="py-2.5 px-4">Komponen Penilaian</th>
                            <th class="py-2.5 px-3 text-center">Penilai</th>
                            <th class="py-2.5 px-3 text-center">Bobot</th>
                            <th class="py-2.5 px-3 text-center">Nilai</th>
                            <th class="py-2.5 px-3 text-center">Sumbangan</th>
                            <th class="py-2.5 px-4">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach ($penilaianFinal['komponen'] as $komp)
                            <tr>
                                <td class="py-3 px-4 font-bold text-slate-900">{{ $komp['nama'] }}</td>
                                <td class="py-3 px-3 text-center">{{ ucfirst(str_replace('_', ' ', $komp['penilai'])) }}</td>
                                <td class="py-3 px-3 text-center font-semibold">{{ $komp['bobot'] }}%</td>
                                <td class="py-3 px-3 text-center font-extrabold text-slate-900">
                                    {{ $komp['nilai'] !== null ? number_format($komp['nilai'], 2, ',', '.') : 'Belum diisi' }}
                                </td>
                                <td class="py-3 px-3 text-center font-bold text-sky-700">
                                    {{ $komp['sumbangan'] !== null ? number_format($komp['sumbangan'], 2, ',', '.') : '-' }}
                                </td>
                                <td class="py-3 px-4 text-slate-500">{{ $komp['catatan'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
