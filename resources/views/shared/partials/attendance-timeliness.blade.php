@php
    $timeliness = \App\Support\AttendancePunctuality::statusFor($attendance, $placements);
    [$timelinessLabel, $timelinessClasses] = match ($timeliness) {
        'on_time' => ['Tepat waktu', 'border-emerald-200 bg-emerald-50 text-emerald-700'],
        'late' => ['Terlambat', 'border-rose-200 bg-rose-50 text-rose-700'],
        'off_schedule' => ['Di luar jadwal kerja', 'border-slate-200 bg-slate-50 text-slate-600'],
        'missing_time' => ['Jam masuk tidak tercatat', 'border-amber-200 bg-amber-50 text-amber-700'],
        'missing_schedule' => ['Jadwal belum tersedia', 'border-slate-200 bg-slate-50 text-slate-600'],
        default => ['—', 'border-slate-200 bg-slate-50 text-slate-600'],
    };
@endphp

<span class="inline-flex whitespace-nowrap rounded-full border px-2.5 py-1 text-[10px] font-bold {{ $timelinessClasses }}">
    {{ $timelinessLabel }}
</span>
