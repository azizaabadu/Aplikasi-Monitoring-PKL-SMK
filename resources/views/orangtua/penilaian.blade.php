@extends('layouts.orangtua')

@section('title', 'Penilaian PKL Ananda - Portal Orang Tua')

@section('content')
<div class="mx-auto max-w-6xl space-y-4">
    <section class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-semibold text-slate-500">
                <a href="{{ route('orangtua.dashboard') }}" class="hover:text-sky-700">Beranda</a>
                <span class="px-1">/</span> Evaluasi & Nilai
            </p>
            <h1 class="mt-1 text-xl font-black text-slate-950 sm:text-2xl">Penilaian PKL Ananda</h1>
            <p class="mt-1 text-xs text-slate-600">Periode {{ $periodeAktif?->tahun_ajaran ?? 'belum tersedia' }}</p>
        </div>
        <button type="button" onclick="window.print()" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
            <i class="fa-solid fa-print" aria-hidden="true"></i> Cetak halaman
        </button>
    </section>

    @forelse ($anakAnak as $anak)
        @php
            $siswa = $anak['student'];
            $assessments = $anak['assessments'];
        @endphp
        <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-950">{{ $siswa->nama }}</h2>
                    <p class="mt-1 text-xs text-slate-600">{{ $siswa->kelas }} · {{ $siswa->jurusan }} · {{ $anak['dudi']?->nama_dudi ?? 'Belum ada penempatan yang disetujui' }}</p>
                </div>
                <span class="rounded-full px-3 py-1 text-[10px] font-bold {{ $anak['nilai_dirilis'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $anak['nilai_dirilis'] ? 'Nilai dirilis' : 'Nilai belum dirilis' }}
                </span>
            </div>

            @if (! $anak['nilai_dirilis'])
                <p class="rounded-xl bg-amber-50 p-4 text-xs leading-relaxed text-amber-900">
                    Nilai ditampilkan setelah admin merilis penilaian kepada siswa dan orang tua.
                </p>
            @elseif ($assessments->isEmpty())
                <p class="rounded-xl bg-slate-50 p-4 text-xs text-slate-700">Belum ada penilaian yang tersimpan untuk periode ini.</p>
            @else
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ([['Industri', 'Pembimbing DUDI'], ['Guru', 'Guru Pembimbing']] as [$assessor, $label])
                        @php
                            $assessment = $assessments->firstWhere('penilai', $assessor);
                        @endphp
                        <article class="rounded-xl border border-slate-200 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-xs font-extrabold text-slate-800">{{ $label }}</h3>
                                <span class="text-[10px] text-slate-500">{{ $assessment?->updated_at?->translatedFormat('d M Y') ?? 'Belum dinilai' }}</span>
                            </div>
                            @if ($assessment)
                                <div class="mt-4 grid grid-cols-2 gap-3">
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-[10px] font-semibold text-slate-500">Teknis</p>
                                        <p class="mt-1 text-lg font-black text-slate-900">{{ $assessment->nilai_teknis }} <span class="text-[10px] font-semibold text-slate-400">/ 100</span></p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-[10px] font-semibold text-slate-500">Nonteknis</p>
                                        <p class="mt-1 text-lg font-black text-slate-900">{{ $assessment->nilai_non_teknis }} <span class="text-[10px] font-semibold text-slate-400">/ 100</span></p>
                                    </div>
                                </div>
                                @if ($assessment->catatan)
                                    <p class="mt-3 text-xs leading-relaxed text-slate-700"><strong>Catatan penilaian:</strong> {{ $assessment->catatan }}</p>
                                @endif
                            @else
                                <p class="mt-4 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">Penilaian dari {{ strtolower($label) }} belum tersedia.</p>
                            @endif
                        </article>
                    @endforeach
                </div>
                @if ($anak['nilai_akhir'] !== null)
                    <p class="rounded-xl bg-sky-50 p-4 text-xs font-bold text-sky-950">Nilai akhir: {{ number_format($anak['nilai_akhir'], 2, ',', '.') }} (rata-rata komponen teknis dan nonteknis yang sudah diisi).</p>
                @endif
            @endif
        </section>
    @empty
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="text-xs font-bold text-slate-800">Belum ada profil siswa yang terhubung.</p>
            <p class="mt-1 text-xs text-slate-500">Hubungi administrator sekolah untuk memperbarui hubungan akun orang tua dan siswa.</p>
        </section>
    @endforelse
</div>
@endsection
