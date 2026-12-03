@extends('layouts.orangtua')

@section('title', 'Ringkasan Magang Ananda - Portal Orang Tua')

@section('content')
<div class="mx-auto w-full max-w-7xl space-y-4 text-xs">
    @forelse ($anakAnak as $anak)
        @php
            $siswa = $anak['student'];
            $dudi = $anak['dudi'];
            $guru = $anak['teacher'];
            $mentor = $anak['mentor'];
            $todayCheckin = $anak['today_checkin'];
            $penempatan = $anak['penempatan_aktif'];
            $lastCheckin = $anak['last_checkin'];
            $namaHariMagang = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        @endphp

        <section class="relative overflow-hidden rounded-3xl border border-sky-900/10 bg-gradient-to-br from-[#0F1E38] via-[#17355f] to-sky-700 p-5 text-white shadow-lg sm:p-7">
            <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-12 h-48 w-48 rounded-full bg-white/10 blur-2xl"></div>
            <div class="relative flex items-start justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-wider text-sky-200">Ringkasan magang ananda</p>
                    <p class="mt-3 text-sm font-semibold text-sky-100">Halo, {{ $namaOrangTua }}!</p>
                    <h1 class="mt-1 text-xl font-extrabold leading-tight sm:text-2xl">{{ $siswa->nama }}</h1>
                    <p class="mt-2 max-w-2xl text-xs leading-relaxed text-slate-100">
                        Pantau kehadiran dan kegiatan magang ananda dengan mudah dari portal ini.
                    </p>
                </div>
                <span aria-hidden="true" class="hidden h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-white/20 bg-white/10 text-2xl text-sky-100 sm:flex">
                    <i class="fa-solid fa-graduation-cap"></i>
                </span>
            </div>
            <div class="relative mt-4 flex flex-wrap gap-2 text-xs">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 font-semibold text-white">
                    <i class="fa-solid fa-school text-sky-200" aria-hidden="true"></i>
                    {{ $siswa->kelas }} {{ $siswa->jurusan }}
                </span>
                <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 font-semibold text-white">
                    <i class="fa-solid fa-building text-sky-200" aria-hidden="true"></i>
                    Mitra: {{ $dudi?->nama_dudi ?? 'Belum ditetapkan' }}
                </span>
            </div>
            @if ($penempatan?->periodePkl)
                <div class="relative mt-4 flex flex-wrap gap-x-5 gap-y-2 border-t border-white/20 pt-4 text-xs text-sky-100">
                    <p>
                        <span class="font-semibold text-white">Masa magang:</span>
                        {{ $penempatan->periodePkl->tanggal_mulai->translatedFormat('d M Y') }} – {{ $penempatan->periodePkl->tanggal_selesai->translatedFormat('d M Y') }}
                    </p>
                    <p>
                        <span class="font-semibold text-white">Hari kerja:</span>
                        {{ collect($anak['hari_kerja'])->map(fn ($hari) => $namaHariMagang[$hari] ?? '')->filter()->implode(', ') }}
                        ({{ count($anak['hari_kerja']) }} hari)
                    </p>
                </div>
            @endif
            <div class="relative mt-5 flex flex-wrap gap-2">
                <a href="{{ route('orangtua.kehadiran') }}" class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-white px-4 py-2 text-xs font-extrabold text-[#0F1E38] transition hover:bg-sky-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    <i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
                    Lihat presensi
                </a>
                <a href="{{ route('orangtua.logbook') }}" class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-white/30 bg-white/10 px-4 py-2 text-xs font-bold text-white transition hover:bg-white/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                    Buka logbook
                </a>
            </div>
        </section>

        <section aria-labelledby="status-hari-ini" class="rounded-2xl border p-5 sm:p-6 {{ $todayCheckin ? 'border-emerald-200 bg-emerald-50' : 'border-amber-200 bg-amber-50' }}">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-700">{{ now()->translatedFormat('l, d F Y') }}</p>
                    <h2 id="status-hari-ini" class="mt-1 text-base font-extrabold text-slate-950">
                        @if ($todayCheckin)
                            Presensi hari ini: {{ $todayCheckin->status }}
                        @else
                            Belum ada presensi hari ini
                        @endif
                    </h2>
                    <p class="mt-1 text-xs text-slate-700">
                        @if ($todayCheckin)
                            Dicatat pukul {{ $todayCheckin->jam_masuk ? substr($todayCheckin->jam_masuk, 0, 5).' WIB' : '—' }} · Kondisi: {{ ucfirst(str_replace('_', ' ', $todayCheckin->kondisi ?? 'belum dilaporkan')) }}
                        @else
                            Belum ada catatan presensi hari ini pada periode terpilih.
                        @endif
                    </p>
                </div>
                <a href="{{ route('orangtua.kehadiran') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-[#0F1E38] px-5 py-3 text-xs font-bold text-white transition hover:bg-[#1E3A6D] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                    Lihat kehadiran <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </section>

        <section aria-label="Ringkasan capaian" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('orangtua.kehadiran') }}" aria-label="Lihat detail presensi {{ $siswa->nama }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-slate-700">Kehadiran pada periode ini</p>
                        <p class="mt-2 text-2xl font-extrabold text-slate-950">{{ $anak['attendance_rate'] }}%</p>
                        <p class="mt-1 text-sm leading-relaxed text-slate-700">{{ $anak['present_count'] }} hari hadir · {{ $anak['permit_count'] }} izin atau sakit</p>
                    </div>
                    <i class="fa-solid fa-arrow-up-right-from-square mt-1 text-sm text-sky-700 opacity-70 transition group-hover:opacity-100" aria-hidden="true"></i>
                </div>
            </a>
            <a href="{{ route('orangtua.logbook') }}" aria-label="Lihat detail logbook {{ $siswa->nama }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-slate-700">Logbook disetujui</p>
                        <p class="mt-2 text-2xl font-extrabold text-slate-950">{{ $anak['approved_journal_count'] }} <span class="text-sm font-semibold text-slate-700">dari {{ $anak['journal_count'] }} catatan</span></p>
                        <p class="mt-1 text-sm leading-relaxed text-slate-700">{{ $anak['approved_journal_rate'] }}% disahkan · {{ $anak['pending_journal_count'] }} menunggu pemeriksaan</p>
                    </div>
                    <i class="fa-solid fa-arrow-up-right-from-square mt-1 text-sm text-sky-700 opacity-70 transition group-hover:opacity-100" aria-hidden="true"></i>
                </div>
            </a>
            <a href="{{ route('orangtua.kehadiran') }}" aria-label="Lihat riwayat presensi {{ $siswa->nama }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-slate-700">Check-in terakhir</p>
                        @if ($lastCheckin)
                            <p class="mt-2 text-lg font-extrabold text-slate-950">{{ $lastCheckin->tanggal->translatedFormat('d M Y') }}</p>
                            <p class="mt-1 text-sm leading-relaxed text-slate-700">{{ $lastCheckin->status }}{{ $lastCheckin->jam_masuk ? ' · '.substr($lastCheckin->jam_masuk, 0, 5) : '' }}</p>
                        @else
                            <p class="mt-2 text-sm text-slate-700">Belum ada presensi pada periode ini.</p>
                        @endif
                    </div>
                    <i class="fa-solid fa-arrow-up-right-from-square mt-1 text-sm text-sky-700 opacity-70 transition group-hover:opacity-100" aria-hidden="true"></i>
                </div>
            </a>
            <a href="{{ route('orangtua.penilaian') }}" aria-label="Lihat detail penilaian {{ $siswa->nama }}" class="group rounded-2xl border border-sky-200 bg-sky-50 p-5 transition hover:-translate-y-0.5 hover:border-sky-400 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-sky-950">Nilai PKL</p>
                @if ($anak['nilai_dirilis'] && $anak['assessments']->isNotEmpty())
                    <div class="mt-2 space-y-1">
                        @foreach ($anak['assessments'] as $assessment)
                            <p class="text-sm text-sky-950">
                                {{ $assessment->penilai === 'Industri' ? 'DUDI' : 'Guru' }}:
                                teknis {{ $assessment->nilai_teknis }} · nonteknis {{ $assessment->nilai_non_teknis }}
                            </p>
                        @endforeach
                    </div>
                @elseif ($anak['nilai_dirilis'])
                    <p class="mt-2 text-sm text-sky-950">Belum ada nilai tersimpan untuk periode ini.</p>
                @else
                    <p class="mt-2 text-sm text-sky-950">Nilai ditampilkan setelah periode PKL dinyatakan selesai.</p>
                @endif
                        <span class="mt-3 inline-flex items-center gap-2 text-sm font-extrabold text-sky-950 underline decoration-sky-300 underline-offset-4">
                            Detail penilaian <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </span>
                    </div>
                    <i class="fa-solid fa-arrow-up-right-from-square mt-1 text-sm text-sky-700 opacity-70 transition group-hover:opacity-100" aria-hidden="true"></i>
                </div>
            </a>
        </section>

        <section aria-labelledby="butuh-bantuan" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 id="butuh-bantuan" class="text-base font-extrabold text-slate-950">Informasi dan bantuan</h2>
                <p class="mt-1 text-sm leading-relaxed text-slate-700">Hubungi pembimbing bila Bapak/Ibu ingin menanyakan perkembangan magang.</p>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-sm font-semibold text-slate-700">Guru pembimbing</p>
                        <p class="mt-1 text-sm font-bold text-slate-950">{{ $guru?->name ?? 'Belum ditetapkan' }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-sm font-semibold text-slate-700">Pembimbing tempat magang</p>
                        <p class="mt-1 text-sm font-bold text-slate-950">{{ $mentor?->name ?? $dudi?->pimpinan ?? 'Belum ditetapkan' }}</p>
                        <p class="text-sm text-slate-700">{{ $dudi?->nama_dudi ?? 'Mitra belum ditetapkan' }}</p>
                    </div>
                </div>
                    <a href="{{ route('orangtua.mitra') }}" class="mt-3 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl border-2 border-slate-300 px-4 py-3 text-sm font-bold text-slate-900 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                        Lihat informasi mitra dan pembimbing <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
        </section>

        <section aria-labelledby="umpan-balik-anak" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 id="umpan-balik-anak" class="text-base font-extrabold text-slate-950">Umpan balik DUDI</h2>
                    <p class="mt-1 text-xs text-slate-600">Hanya apresiasi dan catatan yang sudah ditindaklanjuti yang ditampilkan.</p>
                </div>
            </div>
            <div class="mt-4 space-y-3">
                @forelse ($anak['feedback'] as $feedback)
                    <article class="rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <h3 class="text-xs font-bold text-slate-950">{{ $feedback->judul }}</h3>
                            <span class="rounded-full bg-sky-50 px-2.5 py-1 text-[10px] font-bold text-sky-800">{{ $feedback->kategori }}</span>
                        </div>
                        <p class="mt-2 text-xs leading-relaxed text-slate-700">{{ $feedback->deskripsi }}</p>
                        <p class="mt-2 text-[11px] text-slate-500">
                            {{ $feedback->dudi?->nama_dudi ?? 'DUDI' }} · {{ $feedback->created_at?->translatedFormat('d M Y') }}
                        </p>
                    </article>
                @empty
                    <p class="rounded-xl bg-slate-50 p-4 text-xs text-slate-700">Belum ada umpan balik yang dapat ditampilkan.</p>
                @endforelse
            </div>
        </section>
    @empty
        <section class="mx-auto max-w-2xl rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center sm:p-8">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-amber-700" aria-hidden="true">
                <i class="fa-solid fa-user-group text-lg"></i>
            </span>
            <h1 class="mt-4 text-base font-extrabold text-slate-950">Data ananda belum terhubung</h1>
            <p class="mt-2 text-xs leading-relaxed text-slate-700">Silakan hubungi Tata Usaha atau administrator PKL sekolah agar akun Bapak/Ibu dihubungkan dengan data siswa.</p>
        </section>
    @endforelse
</div>
@endsection
