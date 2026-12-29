@if (($attendanceWarnings ?? collect())->isNotEmpty())
    <section aria-label="Peringatan presensi" class="mb-4 space-y-3">
        @foreach ($attendanceWarnings as $warning)
            @php
                $isUrgent = $warning->tingkat === 'urgent';
                $alertClasses = $isUrgent
                    ? 'border-rose-300 bg-rose-50 text-rose-950'
                    : 'border-amber-300 bg-amber-50 text-amber-950';
                $iconClasses = $isUrgent ? 'text-rose-700' : 'text-amber-700';
                $actionUrl = match (auth()->user()?->peran) {
                    'siswa' => route('siswa.checkin'),
                    'orang_tua' => route('orangtua.kehadiran'),
                    'guru' => route('guru.presensi'),
                    default => route('notifications'),
                };
            @endphp
            <div role="alert" class="flex flex-col gap-3 rounded-2xl border p-4 sm:flex-row sm:items-center sm:justify-between {{ $alertClasses }}">
                <div class="flex items-start gap-3">
                    <i class="fa-solid {{ $isUrgent ? 'fa-triangle-exclamation' : 'fa-bell' }} mt-0.5 {{ $iconClasses }}" aria-hidden="true"></i>
                    <div>
                        <p class="text-sm font-extrabold">{{ $warning->judul }}</p>
                        <p class="mt-1 text-xs leading-relaxed">{{ $warning->pesan }}</p>
                    </div>
                </div>
                <a href="{{ $actionUrl }}" class="shrink-0 text-xs font-bold underline underline-offset-4">Buka presensi</a>
            </div>
        @endforeach
    </section>
@endif
