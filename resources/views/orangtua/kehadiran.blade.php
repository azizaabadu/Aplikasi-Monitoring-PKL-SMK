@extends('layouts.orangtua')

@section('title', 'Presensi & Kehadiran Ananda - Portal Orang Tua')

@section('content')
<div class="space-y-6">
    @forelse ($anakAnak as $anak)
        @php
            $siswa = $anak['student'];
            $todayCheckin = $anak['today_checkin'];
            $allAttendance = $anak['all_attendance'];
            $calendarWeekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        @endphp

        <section class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-slate-500">
                    <a href="{{ route('orangtua.dashboard') }}" class="hover:text-sky-700">Beranda</a>
                    <span class="px-1">/</span> Presensi & Kehadiran
                </p>
                <h1 class="mt-1 text-xl font-black text-slate-950 sm:text-2xl">Kehadiran {{ $siswa->nama }}</h1>
                <p class="mt-1 text-xs text-slate-600">
                    Periode {{ $periodeAktif?->tahun_ajaran ?? 'belum tersedia' }}
                    · {{ $anak['dudi']?->nama_dudi ?? 'Belum ada penempatan yang disetujui' }}
                </p>
            </div>
            <button type="button" onclick="window.print()" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                <i class="fa-solid fa-print" aria-hidden="true"></i> Cetak presensi
            </button>
        </section>

        <section aria-label="Ringkasan kehadiran" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Tingkat kehadiran</p>
                <p class="mt-2 text-2xl font-black text-slate-950">{{ $anak['attendance_rate'] }}%</p>
                <p class="mt-1 text-[11px] text-slate-500">dari {{ $anak['workdays_elapsed'] }} hari kerja berjalan</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Hadir</p>
                <p class="mt-2 text-2xl font-black text-emerald-700">{{ $anak['present_count'] }}</p>
                <p class="mt-1 text-[11px] text-slate-500">presensi berstatus hadir</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Izin / sakit</p>
                <p class="mt-2 text-2xl font-black text-amber-700">{{ $anak['permit_count'] }}</p>
                <p class="mt-1 text-[11px] text-slate-500">presensi berstatus izin atau sakit</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Tidak hadir (Alfa)</p>
                <p class="mt-2 text-2xl font-black text-rose-700">{{ $anak['absent_count'] }}</p>
                <p class="mt-1 text-[11px] text-slate-500">sesuai catatan presensi</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Presensi tercatat</p>
                <p class="mt-2 text-2xl font-black text-slate-950">{{ $anak['checkin_count'] }}</p>
                <p class="mt-1 text-[11px] text-slate-500">pada periode yang dipilih</p>
            </article>
        </section>

        <section aria-labelledby="status-presensi-hari-ini" class="rounded-2xl border p-5 sm:p-6 {{ $todayCheckin ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-white' }}">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">{{ now()->translatedFormat('l, d F Y') }}</p>
            <h2 id="status-presensi-hari-ini" class="mt-1 text-base font-extrabold text-slate-950">
                {{ $todayCheckin ? 'Presensi hari ini: '.$todayCheckin->status : 'Belum ada presensi hari ini pada periode terpilih' }}
            </h2>
            @if ($todayCheckin)
                <p class="mt-1 text-xs text-slate-700">
                    {{ $todayCheckin->jam_masuk ? 'Dicatat pukul '.substr($todayCheckin->jam_masuk, 0, 5) : 'Waktu masuk tidak tercatat' }}
                    · Kondisi: {{ $todayCheckin->kondisi ? ucfirst(str_replace('_', ' ', $todayCheckin->kondisi)) : 'Tidak dilaporkan' }}
                </p>
            @else
                <p class="mt-1 text-xs text-slate-600">Tidak ada catatan presensi hari ini dalam periode yang dipilih.</p>
            @endif
        </section>

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:col-span-2">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-950">Riwayat presensi</h2>
                        <p class="mt-1 text-xs text-slate-600">Menampilkan tanggal, status, waktu masuk, dan kondisi umum.</p>
                    </div>
                    <span class="text-xs font-semibold text-slate-500">{{ $anak['month_label'] }}</span>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[36rem] text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-3 py-3">Tanggal</th>
                                <th class="px-3 py-3">Jam masuk</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3">Kondisi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($allAttendance as $attendance)
                                @php
                                    $statusClass = match ($attendance->status) {
                                        'Hadir' => 'bg-emerald-50 text-emerald-800',
                                        'Izin', 'Sakit' => 'bg-amber-50 text-amber-800',
                                        'Alfa' => 'bg-rose-50 text-rose-800',
                                        default => 'bg-slate-100 text-slate-700',
                                    };
                                @endphp
                                <tr>
                                    <td class="px-3 py-3 font-semibold text-slate-900">{{ $attendance->tanggal->translatedFormat('l, d M Y') }}</td>
                                    <td class="px-3 py-3 text-slate-700">{{ $attendance->jam_masuk ? substr($attendance->jam_masuk, 0, 5) : '—' }}</td>
                                    <td class="px-3 py-3"><span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $statusClass }}">{{ $attendance->status }}</span></td>
                                    <td class="px-3 py-3 text-slate-700">{{ $attendance->kondisi ? ucfirst(str_replace('_', ' ', $attendance->kondisi)) : '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-3 py-8 text-center text-slate-500">Belum ada catatan presensi pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-sm font-extrabold text-slate-950">Kalender kehadiran</h2>
                <p class="mt-1 text-xs text-slate-500">{{ $anak['month_label'] }}</p>
                <div class="mt-4 grid grid-cols-7 gap-1.5 text-center text-[10px] font-bold text-slate-500">
                    @foreach ($calendarWeekdays as $weekday)
                        <span>{{ $weekday }}</span>
                    @endforeach
                </div>
                <div class="mt-2 grid grid-cols-7 gap-1.5">
                    @foreach ($anak['attendance_days'] as $dayInfo)
                        @if ($dayInfo === null)
                            <span aria-hidden="true" class="h-8 rounded-lg bg-slate-50"></span>
                        @else
                            @php
                                $dayClass = match ($dayInfo['status']) {
                                    'Hadir' => 'border border-emerald-200 bg-emerald-50 text-emerald-800',
                                    'Izin', 'Sakit' => 'border border-amber-200 bg-amber-50 text-amber-800',
                                    'Alfa' => 'border border-rose-200 bg-rose-50 text-rose-800',
                                    default => 'bg-slate-50 text-slate-600',
                                };
                            @endphp
                            <span title="{{ $dayInfo['status'] ?? 'Belum ada catatan' }}" class="flex h-8 items-center justify-center rounded-lg text-[11px] font-semibold {{ $dayClass }} {{ $dayInfo['is_today'] ? 'ring-2 ring-sky-500' : '' }}">{{ $dayInfo['day'] }}</span>
                        @endif
                    @endforeach
                </div>
                <div class="mt-4 flex flex-wrap gap-3 text-[10px] text-slate-600">
                    <span><i class="fa-solid fa-circle text-emerald-600" aria-hidden="true"></i> Hadir</span>
                    <span><i class="fa-solid fa-circle text-amber-600" aria-hidden="true"></i> Izin/sakit</span>
                    <span><i class="fa-solid fa-circle text-rose-600" aria-hidden="true"></i> Alfa</span>
                </div>
            </section>
        </div>
    @empty
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-8 text-center">
            <h1 class="text-base font-extrabold text-slate-950">Data ananda belum terhubung</h1>
            <p class="mt-2 text-xs text-slate-700">Hubungi administrator sekolah agar akun orang tua dihubungkan dengan profil siswa.</p>
        </section>
    @endforelse
</div>
@endsection
