@extends('layouts.orangtua')

@php
    $siswa = $anak['student'];
    $dudi = $anak['dudi'];
    $guru = $anak['teacher'];
    $mentor = $anak['mentor'];
    $todayCheckin = $anak['today_checkin'];
    $penempatan = $anak['penempatan_aktif'];
    $journalStatusLabel = [
        'Pending' => 'Menunggu pengesahan',
        'Disetujui' => 'Disahkan',
        'Ditolak' => 'Perlu revisi',
    ];
@endphp

@section('title', 'Detail Anak - Portal Orang Tua')

@section('content')
<div class="mx-auto w-full max-w-7xl space-y-4 text-xs">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <p class="text-xs font-semibold text-slate-500">
            <a href="{{ route('orangtua.dashboard') }}" class="hover:text-sky-700">Beranda</a>
            <span class="px-1">/</span> Detail anak
        </p>
        <h1 class="mt-1 text-xl font-black text-slate-950 sm:text-2xl">{{ $siswa->nama }}</h1>
        <p class="mt-1 text-xs text-slate-600">{{ $siswa->kelas }} {{ $siswa->jurusan }} · Periode {{ $periodeAktif?->tahun_ajaran ?? 'belum tersedia' }}</p>
        <p class="mt-2 text-xs leading-relaxed text-slate-700">Halaman ini menampilkan kehadiran, logbook, umpan balik yang boleh dilihat, dan nilai anak. Akun orang tua tidak mengubah data.</p>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-extrabold text-slate-950">Hasil penempatan</h2>
        @if ($penempatan)
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="font-semibold text-slate-500">Mitra</dt>
                    <dd class="mt-1 font-bold text-slate-900">{{ $dudi?->nama_dudi ?? 'Belum tercatat' }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-slate-500">Alamat</dt>
                    <dd class="mt-1 leading-relaxed text-slate-900">{{ $dudi?->alamat ?: 'Belum tercatat' }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-slate-500">Guru pembimbing</dt>
                    <dd class="mt-1 font-bold text-slate-900">{{ $guru?->name ?? 'Belum ditetapkan' }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-slate-500">Pembimbing DUDI</dt>
                    <dd class="mt-1 font-bold text-slate-900">{{ $mentor?->name ?? $dudi?->pimpinan ?? 'Belum ditetapkan' }}</dd>
                </div>
            </dl>
        @else
            <p class="mt-3 rounded-xl bg-amber-50 p-4 text-xs text-amber-950">Informasi mitra, alamat, guru pembimbing, dan pembimbing DUDI tampil setelah penempatan berstatus disetujui.</p>
        @endif
    </section>

    <section class="rounded-2xl border p-5 sm:p-6 {{ $todayCheckin ? 'border-emerald-200 bg-emerald-50' : 'border-amber-200 bg-amber-50' }}">
        <h2 class="text-base font-extrabold text-slate-950">Kehadiran dan kondisi</h2>
        <p class="mt-2 text-xs text-slate-700">
            @if ($todayCheckin)
                Hari ini: {{ $todayCheckin->status }}
                · Kondisi: @include('shared.partials.attendance-condition', ['attendance' => $todayCheckin])
            @else
                Belum ada check-in hari ini.
            @endif
        </p>
        <p class="mt-1 text-xs text-slate-700">Kehadiran periode ini {{ $anak['attendance_rate'] }}% · {{ $anak['present_count'] }} hadir · {{ $anak['permit_count'] }} izin atau sakit</p>
        <a href="{{ route('orangtua.kehadiran') }}" class="mt-3 inline-flex items-center gap-2 text-xs font-extrabold text-slate-900 underline decoration-slate-300 underline-offset-4">Buka kalender kehadiran</a>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-950">Logbook</h2>
                <p class="mt-1 text-xs text-slate-600">{{ $anak['approved_journal_count'] }} disahkan dari {{ $anak['journal_count'] }} catatan terkirim ({{ $anak['approved_journal_rate'] }}%). Draf tidak ditampilkan.</p>
            </div>
            <a href="{{ route('orangtua.logbook') }}" class="text-xs font-bold text-sky-800 underline decoration-sky-300 underline-offset-4">Buka daftar lengkap</a>
        </div>
        <div class="mt-4 space-y-3">
            @forelse ($anak['recent_journals']->take(8) as $journal)
                <article class="rounded-xl border border-slate-200 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <time class="text-xs font-semibold text-slate-700">{{ $journal->tanggal->translatedFormat('d M Y') }}</time>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-800">{{ $journalStatusLabel[$journal->status] ?? $journal->status }}</span>
                    </div>
                    <p class="mt-2 font-bold text-slate-950">{{ $journal->kegiatan }}</p>
                    @if ($journal->hasil)
                        <p class="mt-1 text-slate-700"><span class="font-semibold">Hasil:</span> {{ $journal->hasil }}</p>
                    @endif
                    @if ($journal->kendala)
                        <p class="mt-1 text-slate-700"><span class="font-semibold">Kendala:</span> {{ $journal->kendala }}</p>
                    @endif
                </article>
            @empty
                <p class="rounded-xl bg-slate-50 p-4 text-slate-700">Belum ada logbook terkirim pada periode ini.</p>
            @endforelse
        </div>
    </section>

    <section id="umpan-balik" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-extrabold text-slate-950">Umpan balik yang boleh dilihat</h2>
        <p class="mt-1 text-xs text-slate-600">Apresiasi tampil langsung. Saran perbaikan dan pelanggaran tampil setelah guru menindaklanjuti. Masukan untuk sekolah tidak ditampilkan.</p>
        <div class="mt-4 space-y-3">
            @forelse ($anak['feedback'] as $feedback)
                <article class="rounded-xl border border-slate-200 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <h3 class="text-xs font-bold text-slate-950">{{ $feedback->judul }}</h3>
                        <span class="rounded-full bg-sky-50 px-2.5 py-1 text-[10px] font-bold text-sky-800">{{ $feedback->kategori }}</span>
                    </div>
                    <p class="mt-2 leading-relaxed text-slate-700">{{ $feedback->deskripsi }}</p>
                    <p class="mt-2 text-[11px] text-slate-500">
                        {{ $feedback->dudi?->nama_dudi ?? 'DUDI' }} · {{ $feedback->created_at?->translatedFormat('d M Y') }} · {{ $feedback->status }}
                    </p>
                </article>
            @empty
                <p class="rounded-xl bg-slate-50 p-4 text-slate-700">Belum ada umpan balik yang dapat ditampilkan.</p>
            @endforelse
        </div>
    </section>

    <section id="nilai" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-base font-extrabold text-slate-950">Nilai</h2>
        @if (! $anak['nilai_dirilis'])
            <p class="mt-3 rounded-xl bg-amber-50 p-4 text-amber-950">Nilai belum dirilis. Orang tua baru melihat nilai setelah admin merilis penilaian.</p>
        @elseif ($anak['assessments']->isEmpty())
            <p class="mt-3 rounded-xl bg-slate-50 p-4 text-slate-700">Belum ada penilaian yang tersimpan untuk periode ini.</p>
        @else
            @if ($anak['nilai_akhir'] !== null)
                <p class="mt-3 text-2xl font-black text-slate-950">{{ number_format($anak['nilai_akhir'], 2, ',', '.') }}</p>
                <p class="mt-1 text-slate-600">Nilai akhir resmi dihitung dari komponen penilai DUDI dan guru sesuai bobot yang ditetapkan sekolah.</p>
            @endif
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ($anak['assessments'] as $assessment)
                    <article class="rounded-xl border border-slate-200 p-4">
                        <h3 class="font-extrabold text-slate-800">{{ $assessment->penilai === 'Industri' ? 'Pembimbing DUDI' : 'Guru pembimbing' }}</h3>
                        <p class="mt-2 text-slate-700">Teknis {{ $assessment->nilai_teknis }} · Nonteknis {{ $assessment->nilai_non_teknis }}</p>
                    </article>
                @endforeach
            </div>
        @endif
        <a href="{{ route('orangtua.penilaian') }}" class="mt-4 inline-flex items-center gap-2 text-xs font-extrabold text-sky-800 underline decoration-sky-300 underline-offset-4">Buka halaman penilaian</a>
    </section>
</div>
@endsection
