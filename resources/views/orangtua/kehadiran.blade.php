@extends('layouts.orangtua')

@section('title', 'Presensi & Kehadiran Anak - Portal Orang Tua')

@section('content')
<div class="space-y-4">
    @if (($childOptions ?? collect())->count() > 1)
        <nav aria-label="Pilih anak" class="flex flex-wrap items-center gap-2 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
            <span class="px-1 text-[11px] font-bold uppercase tracking-wide text-slate-500">Pilih anak</span>
            <a href="{{ route('orangtua.kehadiran', array_filter(['bulan' => $selectedMonth, 'periode_id' => request()->query('periode_id')])) }}" @if ($selectedChildId === null) aria-current="page" @endif class="rounded-full border px-3.5 py-2 text-xs font-bold {{ $selectedChildId === null ? 'border-sky-700 bg-sky-700 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">Semua anak</a>
            @foreach ($childOptions as $childOption)
                <a href="{{ route('orangtua.kehadiran', array_filter(['siswa_id' => $childOption['id'], 'bulan' => $selectedMonth, 'periode_id' => request()->query('periode_id')])) }}" @if ($selectedChildId === $childOption['id']) aria-current="page" @endif class="rounded-full border px-3.5 py-2 text-xs font-bold {{ $selectedChildId === $childOption['id'] ? 'border-sky-700 bg-sky-700 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">{{ $childOption['nama'] }}</a>
            @endforeach
        </nav>
    @endif
    @forelse ($anakAnak as $anak)
        @php
            $siswa = $anak['student'];
            $todayCheckin = $anak['today_checkin'];
            $monthAttendance = $anak['attendance_month_records'];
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

        @if ($selectedMonth === today()->format('Y-m'))
            <section aria-labelledby="status-presensi-hari-ini" class="rounded-2xl border p-5 sm:p-6 {{ $todayCheckin ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-white' }}">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">{{ now()->translatedFormat('l, d F Y') }}</p>
                <h2 id="status-presensi-hari-ini" class="mt-1 text-base font-extrabold text-slate-950">
                    {{ $todayCheckin ? 'Presensi hari ini: '.$todayCheckin->status : 'Belum ada presensi hari ini pada periode terpilih' }}
                </h2>
                @if ($todayCheckin)
                    <p class="mt-1 text-xs text-slate-700">
                        {{ $todayCheckin->jam_masuk ? 'Dicatat pukul '.substr($todayCheckin->jam_masuk, 0, 5) : 'Waktu masuk tidak tercatat' }}
                        · Kondisi: @include('shared.partials.attendance-condition', ['attendance' => $todayCheckin])
                    </p>
                @else
                    <p class="mt-1 text-xs text-slate-600">Tidak ada catatan presensi hari ini dalam periode yang dipilih.</p>
                @endif
            </section>
        @endif

        <div class="grid items-start gap-5 xl:grid-cols-3 xl:gap-6">
            <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6 xl:col-span-2">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-950">Riwayat presensi</h2>
                        <p class="mt-1 text-xs text-slate-600">Menampilkan tanggal, status, waktu masuk, dan kondisi umum.</p>
                    </div>
                    <span class="text-xs font-semibold text-slate-500">{{ $anak['month_label'] }}</span>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[44rem] text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-3 py-3">Tanggal</th>
                                <th class="px-3 py-3">Jam masuk</th>
                                <th class="px-3 py-3">Ketepatan jam</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3">Kondisi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($monthAttendance as $attendance)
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
                                    <td class="px-3 py-3">@include('shared.partials.attendance-timeliness', ['attendance' => $attendance, 'placements' => $anak['student']->penempatans])</td>
                                    <td class="px-3 py-3"><span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $statusClass }}">{{ $attendance->status }}</span></td>
                                    <td class="px-3 py-3 text-slate-700">@include('shared.partials.attendance-condition', ['attendance' => $attendance])</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-3 py-8 text-center text-slate-500">Belum ada catatan presensi untuk bulan ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-950">Kalender kehadiran</h2>
                        <p class="mt-1 text-xs text-slate-500">{{ $anak['month_label'] }}</p>
                    </div>
                    <nav aria-label="Navigasi bulan kehadiran" class="flex gap-2">
                        @if ($previousMonth)
                            <a aria-label="Bulan sebelumnya" href="{{ route('orangtua.kehadiran', array_filter(['bulan' => $previousMonth, 'periode_id' => request()->query('periode_id'), 'siswa_id' => request()->query('siswa_id')])) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-700 transition hover:bg-slate-50">
                                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                            </a>
                        @endif
                        @if ($nextMonth)
                            <a aria-label="Bulan berikutnya" href="{{ route('orangtua.kehadiran', array_filter(['bulan' => $nextMonth, 'periode_id' => request()->query('periode_id'), 'siswa_id' => request()->query('siswa_id')])) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-700 transition hover:bg-slate-50">
                                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                            </a>
                        @endif
                    </nav>
                </div>
                <form action="{{ route('orangtua.kehadiran') }}" method="GET" class="mt-3 flex flex-wrap items-end gap-2">
                    @if (request()->query->has('periode_id'))
                        <input type="hidden" name="periode_id" value="{{ request()->query('periode_id') }}">
                    @endif
                    @if (request()->query->has('siswa_id'))
                        <input type="hidden" name="siswa_id" value="{{ request()->query('siswa_id') }}">
                    @endif
                    <div class="min-w-0 flex-1">
                        <label for="attendance-month-{{ $siswa->id }}" class="mb-1 block text-[11px] font-semibold text-slate-600">Pilih bulan dan tahun</label>
                        <input id="attendance-month-{{ $siswa->id }}" type="month" name="bulan" value="{{ $selectedMonth }}" min="{{ $firstAvailableMonth }}" max="{{ $lastAvailableMonth }}" required class="min-h-10 w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-600/20">
                    </div>
                    <button type="submit" aria-label="Tampilkan bulan yang dipilih" class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-[#0F1E38] text-white transition hover:bg-[#1E3A6D]">
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>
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
                                    default => match ($dayInfo['status_label']) {
                                        'Belum check-in' => 'border border-orange-200 bg-orange-50 text-orange-800',
                                        'Menunggu check-in hari ini' => 'border border-amber-200 bg-amber-50 text-amber-800',
                                        'Jadwal kerja mendatang' => 'border border-sky-100 bg-sky-50 text-sky-700',
                                        default => 'bg-slate-50 text-slate-600',
                                    },
                                };
                                $selectedDayClass = $dayInfo['is_selected'] ? 'ring-2 ring-sky-500' : '';
                                $todayDayClass = $dayInfo['is_today'] ? 'ring-2 ring-sky-500' : '';
                            @endphp
                            @if ($dayInfo['is_available'])
                                <a
                                    href="{{ route('orangtua.kehadiran', array_filter(['bulan' => $selectedMonth, 'tanggal' => $dayInfo['date'], 'periode_id' => request()->query('periode_id'), 'siswa_id' => request()->query('siswa_id')])) }}"
                                    aria-label="{{ $dayInfo['date'] }}: {{ $dayInfo['status_label'] }}"
                                    @if ($dayInfo['is_selected']) aria-current="date" @endif
                                    title="{{ $dayInfo['status_label'] }}"
                                    class="flex h-8 items-center justify-center rounded-lg text-[11px] font-semibold transition hover:ring-2 hover:ring-sky-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700 {{ $dayClass }} {{ $selectedDayClass ?: $todayDayClass }}"
                                >{{ $dayInfo['day'] }}</a>
                            @else
                                <span aria-disabled="true" class="flex h-8 items-center justify-center rounded-lg bg-slate-50 text-[11px] text-slate-400">{{ $dayInfo['day'] }}</span>
                            @endif
                        @endif
                    @endforeach
                </div>
                <div class="mt-4 flex flex-wrap gap-3 text-[10px] text-slate-600">
                    <span><i class="fa-solid fa-circle text-emerald-600" aria-hidden="true"></i> Hadir</span>
                    <span><i class="fa-solid fa-circle text-amber-600" aria-hidden="true"></i> Izin/sakit</span>
                    <span><i class="fa-solid fa-circle text-rose-600" aria-hidden="true"></i> Alfa</span>
                    <span><i class="fa-solid fa-circle text-orange-600" aria-hidden="true"></i> Belum check-in (hari kerja)</span>
                </div>
                @if ($anak['selected_date'])
                    <section aria-live="polite" class="mt-4 rounded-xl border border-sky-200 bg-sky-50 p-4">
                        <h3 class="text-xs font-extrabold text-sky-950">Presensi {{ $anak['selected_date']->translatedFormat('l, d F Y') }}</h3>
                        @if ($anak['selected_day_attendance'])
                            <p class="mt-2 text-xs font-bold text-slate-900">Status: {{ $anak['selected_day_attendance']->status }}</p>
                            <p class="mt-1 text-xs text-slate-700">
                                Jam masuk: {{ $anak['selected_day_attendance']->jam_masuk ? substr($anak['selected_day_attendance']->jam_masuk, 0, 5) : 'Tidak tercatat' }}
                                · Kondisi: @include('shared.partials.attendance-condition', ['attendance' => $anak['selected_day_attendance']])
                            </p>
                        @else
                            @if ($anak['selected_date_is_workday'])
                                @if ($anak['selected_date_is_today'])
                                    <p class="mt-2 text-xs leading-relaxed text-slate-700">Check-in hari ini belum tercatat. Status hari ini belum otomatis ditetapkan sebagai Alfa.</p>
                                @elseif ($anak['selected_date']->isFuture())
                                    <p class="mt-2 text-xs leading-relaxed text-slate-700">Jadwal kerja untuk tanggal ini belum tiba.</p>
                                @else
                                    <p class="mt-2 text-xs leading-relaxed text-slate-700">Belum ada check-in tercatat pada jadwal hari kerja ini. Status ini belum otomatis ditetapkan sebagai Alfa.</p>
                                @endif
                            @elseif ($anak['penempatan_aktif'])
                                <p class="mt-2 text-xs leading-relaxed text-slate-700">Tanggal ini bukan jadwal masuk PKL anak.</p>
                            @else
                                <p class="mt-2 text-xs leading-relaxed text-slate-700">Belum ada catatan presensi atau penempatan PKL yang disetujui untuk tanggal ini.</p>
                            @endif
                        @endif
                    </section>
                @else
                    <p class="mt-4 text-[11px] text-slate-500">Pilih tanggal pada kalender untuk melihat status presensi hari tersebut.</p>
                @endif
            </section>
        </div>
    @empty
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-8 text-center">
            <h1 class="text-base font-extrabold text-slate-950">Data anak belum terhubung</h1>
            <p class="mt-2 text-xs text-slate-700">Hubungi administrator sekolah agar akun orang tua dihubungkan dengan profil siswa.</p>
        </section>
    @endforelse
</div>
@endsection
