@extends('layouts.orangtua')
@section('title', 'Ringkasan Anak - Portal Orang Tua')

@section('content')
<div class="space-y-5">
    <header>
        <p class="text-xs font-semibold text-slate-500">Ringkasan PKL keluarga</p>
        <h1 class="mt-1 text-xl font-extrabold text-slate-900">Halo, {{ $namaOrangTua ?? 'Bapak/Ibu' }}</h1>
        <p class="mt-1 text-xs text-slate-600">Informasi utama tentang kehadiran dan kegiatan anak.</p>
    </header>

    @forelse ($anakAnak as $anak)
        @php
            $siswa = $anak['student'];
            $checkin = $anak['today_checkin'];
        @endphp
        <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div><h2 class="text-base font-bold text-slate-900">{{ $siswa->nama }}</h2><p class="mt-1 text-xs text-slate-600">{{ $siswa->kelas ?? 'Kelas belum diisi' }} · {{ $siswa->jurusan ?? 'Jurusan belum diisi' }}</p></div>
                <span class="rounded-full px-3 py-1 text-[10px] font-bold {{ $checkin ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">{{ $checkin ? 'Presensi '.$checkin->status : 'Belum check-in hari ini' }}</span>
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-slate-50 p-3"><p class="text-[10px] font-bold uppercase text-slate-500">Mitra magang</p><p class="mt-1 text-xs font-bold text-slate-900">{{ $anak['dudi']?->nama_dudi ?? 'Belum ditetapkan' }}</p></div>
                <div class="rounded-xl bg-slate-50 p-3"><p class="text-[10px] font-bold uppercase text-slate-500">Waktu masuk</p><p class="mt-1 text-xs font-bold text-slate-900">{{ $checkin?->jam_masuk ? substr($checkin->jam_masuk, 0, 5) : 'Belum tercatat' }}</p><p class="text-[10px] text-slate-500">{{ $checkin?->jam_pulang ? 'Pulang '.substr($checkin->jam_pulang, 0, 5) : '' }}</p></div>
                <div class="rounded-xl bg-slate-50 p-3"><p class="text-[10px] font-bold uppercase text-slate-500">Logbook menunggu</p><p class="mt-1 text-xs font-bold text-slate-900">{{ $anak['pending_journal_count'] }} catatan</p></div>
            </div>

            <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                <a href="{{ route('orangtua.kehadiran') }}" class="rounded-lg bg-sky-50 px-3 py-2 text-[11px] font-bold text-sky-800 hover:bg-sky-100">Lihat kehadiran</a>
                <a href="{{ route('orangtua.logbook') }}" class="rounded-lg bg-slate-100 px-3 py-2 text-[11px] font-bold text-slate-700 hover:bg-slate-200">Lihat kegiatan</a>
                <a href="{{ route('orangtua.penilaian') }}" class="rounded-lg bg-slate-100 px-3 py-2 text-[11px] font-bold text-slate-700 hover:bg-slate-200">Lihat nilai</a>
            </div>
        </section>
    @empty
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Belum ada profil anak yang terhubung ke akun ini. Hubungi administrator sekolah.</section>
@section('title', 'Ringkasan Magang Ananda - Portal Orang Tua')

@section('content')
<div class="mx-auto w-full max-w-[1600px] space-y-4 text-xs">
    @forelse ($anakAnak as $anak)
        @php
            $siswa = $anak['student'];
            $dudi = $anak['dudi'];
            $guru = $anak['teacher'];
            $mentor = $anak['mentor'];
            $todayCheckin = $anak['today_checkin'];
            $penempatan = $anak['penempatan_aktif'];
            $namaHariMagang = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        @endphp

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <p class="text-xs font-bold text-sky-700">Ringkasan magang ananda</p>
            <h1 class="mt-1 text-lg font-extrabold leading-tight text-slate-950">{{ $siswa->nama }}</h1>
            <p class="mt-2 text-xs leading-relaxed text-slate-700">
                Halo, {{ $namaOrangTua }}. Di sini Bapak/Ibu dapat melihat kehadiran dan kegiatan magang ananda.
            </p>
            <p class="mt-2 text-xs text-slate-600">
                {{ $siswa->kelas }} {{ $siswa->jurusan }} · Mitra: {{ $dudi?->nama_dudi ?? 'Belum ditetapkan' }}
            </p>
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
                            Status akan diperbarui setelah ananda mengisi presensi.
                        @endif
                    </p>
                </div>
                <a href="{{ route('orangtua.kehadiran') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-[#0F1E38] px-5 py-3 text-xs font-bold text-white transition hover:bg-[#1E3A6D] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                    Lihat kehadiran <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </section>

        @if ($penempatan?->periodePkl)
            <section aria-labelledby="jadwal-magang" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 id="jadwal-magang" class="text-base font-extrabold text-slate-950">Jadwal magang</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-semibold text-slate-600">Masa magang</p>
                        <p class="mt-1 text-xs font-bold text-slate-950">
                            {{ $penempatan->periodePkl->tanggal_mulai->translatedFormat('d M Y') }} – {{ $penempatan->periodePkl->tanggal_selesai->translatedFormat('d M Y') }}
                        </p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-semibold text-slate-600">Hari masuk per minggu</p>
                        <p class="mt-1 text-xs font-bold leading-relaxed text-slate-950">
                            {{ collect($anak['hari_kerja'])->map(fn ($hari) => $namaHariMagang[$hari] ?? '')->filter()->implode(', ') }}
                            <span class="font-normal text-slate-700">({{ count($anak['hari_kerja']) }} hari)</span>
                        </p>
                    </div>
                </div>
            </section>
        @endif

        <section aria-label="Ringkasan capaian" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Kehadiran pada periode ini</p>
                <p class="mt-2 text-xl font-extrabold text-slate-950">{{ $anak['attendance_rate'] }}%</p>
                <p class="mt-1 text-xs leading-relaxed text-slate-700">{{ $anak['present_count'] }} hari hadir · {{ $anak['permit_count'] }} izin atau sakit</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Logbook disetujui</p>
                <p class="mt-2 text-xl font-extrabold text-slate-950">{{ $anak['approved_journal_count'] }} <span class="text-xs font-semibold text-slate-600">dari {{ $anak['journal_count'] }} catatan</span></p>
                <p class="mt-1 text-xs leading-relaxed text-slate-700">{{ $anak['pending_journal_count'] }} catatan menunggu pemeriksaan</p>
            </article>
            <a href="{{ route('orangtua.penilaian') }}" class="group rounded-2xl border border-sky-200 bg-sky-50 p-5 transition hover:border-sky-400 hover:bg-sky-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                <p class="text-xs font-semibold text-sky-900">Penilaian magang</p>
                <span class="mt-3 inline-flex items-center gap-2 text-xs font-extrabold text-sky-950">Lihat hasil penilaian <i class="fa-solid fa-arrow-right transition group-hover:translate-x-1" aria-hidden="true"></i></span>
            </a>
        </section>

        <div class="grid gap-4 lg:grid-cols-2">
            <section aria-labelledby="aktivitas-terbaru" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 id="aktivitas-terbaru" class="text-base font-extrabold text-slate-950">Aktivitas terbaru</h2>
                        <p class="mt-1 text-xs text-slate-600">Presensi dan logbook yang tercatat.</p>
                    </div>
                    <a href="{{ route('orangtua.logbook') }}" class="text-xs font-bold text-sky-800 underline decoration-sky-300 underline-offset-4 hover:text-sky-950">Buka logbook</a>
                </div>
                <div class="mt-4 space-y-3">
                    @forelse ($anak['activities'] as $activity)
                        <article class="rounded-xl border border-slate-200 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <h3 class="text-xs font-bold text-slate-950">{{ $activity['title'] }}</h3>
                                <time class="text-xs text-slate-600">{{ $activity['date'] }}{{ $activity['time'] ? ' · '.$activity['time'] : '' }}</time>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-slate-700">{{ $activity['description'] }}</p>
                        </article>
                    @empty
                        <p class="rounded-xl bg-slate-50 p-4 text-xs text-slate-700">Belum ada aktivitas yang tercatat.</p>
                    @endforelse
                </div>
            </section>

            <section aria-labelledby="butuh-bantuan" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 id="butuh-bantuan" class="text-base font-extrabold text-slate-950">Informasi dan bantuan</h2>
                <p class="mt-1 text-xs leading-relaxed text-slate-600">Hubungi pembimbing bila Bapak/Ibu ingin menanyakan perkembangan magang.</p>
                <div class="mt-4 space-y-3">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-semibold text-slate-600">Guru pembimbing</p>
                        <p class="mt-1 text-xs font-bold text-slate-950">{{ $guru?->name ?? 'Belum ditetapkan' }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-semibold text-slate-600">Pembimbing tempat magang</p>
                        <p class="mt-1 text-xs font-bold text-slate-950">{{ $mentor?->name ?? $dudi?->pimpinan ?? 'Belum ditetapkan' }}</p>
                        <p class="text-xs text-slate-700">{{ $dudi?->nama_dudi ?? 'Mitra belum ditetapkan' }}</p>
                    </div>
                    <a href="{{ route('orangtua.mitra') }}" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl border-2 border-slate-300 px-4 py-3 text-xs font-bold text-slate-900 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                        Lihat informasi mitra dan pembimbing <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </section>
        </div>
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
