@extends('layouts.kepsek')

@section('title', 'Detail Siswa - Portal Kepala Sekolah')

@section('content')
<div class="mx-auto max-w-7xl space-y-5">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <p class="text-xs font-semibold text-slate-500">
            <a href="{{ route('kepsek.dashboard') }}" class="hover:text-sky-700">Dashboard</a>
            <span class="px-1">/</span> Detail siswa
        </p>
        <h1 class="mt-1 text-2xl font-black text-slate-950">{{ $siswa->nama }}</h1>
        <p class="mt-1 text-xs text-slate-600">{{ $siswa->kelas }} · {{ $siswa->jurusan }} · NIS {{ $siswa->nis ?? '-' }} · Periode {{ $periodeAktif?->tahun_ajaran ?? 'belum tersedia' }}</p>
        <nav class="mt-4 flex flex-wrap gap-2 text-xs font-bold">
            @foreach (['profil' => 'Profil', 'logbook' => 'Logbook', 'kondisi' => 'Kondisi', 'umpan-balik' => 'Umpan Balik', 'nilai' => 'Nilai'] as $id => $label)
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
            <div><dt class="font-semibold text-slate-500">Mitra DUDI</dt><dd class="mt-1 font-bold text-slate-900">{{ $penempatan?->dudi?->nama_dudi ?? 'Ditampilkan setelah penempatan disetujui' }}</dd></div>
        </dl>

        @if ($penempatan?->histories->isNotEmpty())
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
                        <span class="font-bold text-slate-800">{{ $absensi->status }} · {{ ucfirst(str_replace('_', ' ', $absensi->kondisi ?? 'belum dilaporkan')) }}</span>
                    </div>
                    @if ($absensi->jam_masuk)<p class="mt-1 text-slate-600">Jam masuk: {{ substr($absensi->jam_masuk, 0, 5) }}</p>@endif
                    @if ($absensi->catatan)<p class="mt-1 text-slate-700">{{ $absensi->catatan }}</p>@endif
                </article>
            @empty
                <p class="rounded-xl bg-slate-50 p-4 text-xs text-slate-600">Belum ada catatan kehadiran pada periode ini.</p>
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
        <h2 class="text-base font-extrabold text-slate-950">Penilaian</h2>
        @if (! $nilaiDirilis)
            <p class="mt-3 rounded-xl bg-amber-50 p-4 text-xs text-amber-950">Nilai periode ini belum dirilis.</p>
        @elseif ($penilaians->isEmpty())
            <p class="mt-3 rounded-xl bg-slate-50 p-4 text-xs text-slate-700">Belum ada nilai yang tersimpan pada periode ini.</p>
        @else
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach ($penilaians as $penilaian)
                    <article class="rounded-xl border border-slate-200 p-4 text-xs">
                        <h3 class="font-extrabold text-slate-900">Pembimbing {{ $penilaian->penilai === 'Industri' ? 'DUDI' : 'Sekolah' }}</h3>
                        <p class="mt-2 text-slate-700">Teknis {{ $penilaian->nilai_teknis }} · Nonteknis {{ $penilaian->nilai_non_teknis }}</p>
                        @if ($penilaian->catatan)<p class="mt-2 text-slate-600">{{ $penilaian->catatan }}</p>@endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
