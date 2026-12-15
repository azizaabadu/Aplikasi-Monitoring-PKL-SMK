@extends('layouts.dudi')

@section('title', 'Dashboard Pembimbing DUDI - PKL.ID')

@section('content')
    <div class="mx-auto w-full max-w-[1600px] space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold text-slate-500">Beranda <span class="px-1">/</span> Dashboard</p>
                <h1 class="mt-1 text-2xl font-black tracking-tight text-slate-900">Dashboard Pembimbing DUDI</h1>
            </div>
            @if ($dudi)
                <span class="inline-flex items-center gap-2 rounded-full border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-800">
                    <i class="fa-solid fa-building" aria-hidden="true"></i>{{ $dudi->nama_dudi }}
                </span>
            @endif
        </div>  
        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
        @endif

        <form method="GET" action="{{ route('dudi.dashboard') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-3">
            <div>
                <label for="sekolah_id" class="mb-1 block text-[11px] font-bold text-slate-600">Sekolah mitra</label>
                <select id="sekolah_id" name="sekolah_id" class="min-w-52 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs" onchange="this.form.submit()">
                    <option value="">Semua sekolah mitra</option>
                    @foreach ($partnerSchools as $school)
                        <option value="{{ $school->id }}" @selected($selectedSchoolId === $school->id)>{{ $school->nama_sekolah }}</option>
                    @endforeach
                </select>
            </div>
            <noscript><button type="submit" class="rounded-lg bg-slate-800 px-3 py-2 text-xs font-bold text-white">Terapkan</button></noscript>
        </form>

        @if ($pendingPartnershipRequest)
            <section aria-labelledby="partnership-request-title" class="space-y-3 rounded-2xl border border-sky-200 bg-sky-50 p-5 shadow-sm">
                <div>
                    <h2 id="partnership-request-title" class="text-sm font-black text-sky-950">Pengajuan Kerja Sama PKL</h2>
                    <p class="mt-1 text-xs text-sky-900">Admin/tata usaha mengajukan kerja sama dengan {{ $dudi->nama_dudi }}. Tinjau informasi mitra berikut sebelum memilih tindakan.</p>
                </div>
                <div class="grid gap-2 rounded-xl border border-sky-100 bg-white/80 p-3 text-xs text-slate-700 sm:grid-cols-2">
                    <p><span class="font-bold">Bidang usaha:</span> {{ $dudi->bidang_usaha ?? 'Belum diisi' }}</p>
                    <p><span class="font-bold">Kontak:</span> {{ $dudi->kontak ?? 'Belum diisi' }}</p>
                    <p class="sm:col-span-2"><span class="font-bold">Alamat:</span> {{ $dudi->alamat }}</p>
                    <p><span class="font-bold">Sekolah pengaju:</span> {{ $pendingPartnershipRequest->sekolah?->nama_sekolah ?? '—' }}</p>
                    <p><span class="font-bold">Diajukan oleh:</span> {{ $pendingPartnershipRequest->requester?->name ?? 'Admin/tata usaha' }}</p>
                </div>
                <p class="text-[11px] text-sky-800">Diajukan {{ $pendingPartnershipRequest->requested_at->translatedFormat('d M Y, H:i') }}. Mitra baru aktif setelah pengajuan diterima.</p>
                <form method="POST" action="{{ route('dudi.partnership.respond', $pendingPartnershipRequest) }}" class="flex flex-wrap justify-end gap-2">
                    @csrf
                    <button type="submit" name="response" value="ditolak" onclick="return confirm('Tolak pengajuan kerja sama ini? Mitra tidak akan diaktifkan.')" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50">Tolak kerja sama</button>
                    <button type="submit" name="response" value="dikonfirmasi" onclick="return confirm('Terima pengajuan kerja sama ini? Mitra akan diaktifkan.')" class="rounded-xl bg-sky-800 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-sky-900">Terima kerja sama</button>
                </form>
            </section>
        @endif

        @if ($pendingCancellationRequest)
            <section aria-labelledby="cancellation-request-title" class="space-y-3 rounded-2xl border border-rose-200 bg-rose-50 p-5 shadow-sm">
                <div>
                    <h2 id="cancellation-request-title" class="text-sm font-black text-rose-900">Permintaan Pembatalan Kerja Sama</h2>
                    <p class="mt-1 text-xs text-rose-800">Admin/tata usaha mengajukan pembatalan kerja sama untuk {{ $dudi->nama_dudi }}. Tinjau alasan berikut sebelum memilih tindakan.</p>
                </div>
                <div class="rounded-xl border border-rose-100 bg-white/80 p-3 text-xs leading-relaxed text-slate-700">{{ $pendingCancellationRequest->reason }}</div>
                <p class="text-[11px] text-rose-700">Diajukan oleh {{ $pendingCancellationRequest->requester?->name ?? 'Admin/tata usaha' }} · {{ $pendingCancellationRequest->requested_at->translatedFormat('d M Y, H:i') }}</p>
                <form method="POST" action="{{ route('dudi.cancellation.respond', $pendingCancellationRequest) }}" class="flex flex-wrap justify-end gap-2">
                    @csrf
                    <button type="submit" name="response" value="ditolak" onclick="return confirm('Tolak permintaan pembatalan ini? Mitra tetap aktif.')" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50">Tolak permintaan</button>
                    <button type="submit" name="response" value="dikonfirmasi" onclick="return confirm('Konfirmasi pembatalan kemitraan untuk sekolah ini?')" class="rounded-xl bg-rose-700 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-rose-800">Konfirmasi pembatalan</button>
                </form>
            </section>
        @endif
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 p-6 text-slate-900 sm:p-8">
            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div class="max-w-2xl space-y-3">
                    <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-600">
                        <i class="fa-solid fa-user-tie" aria-hidden="true"></i> Pembimbing Lapangan
                    </span>
                    <h2 class="text-2xl font-black tracking-tight sm:text-3xl">Selamat datang, {{ auth()->user()->name }}</h2>
                    <p class="max-w-xl text-sm leading-relaxed text-slate-600">Pantau kehadiran dan aktivitas siswa, sahkan logbook, sampaikan umpan balik, serta isi penilaian lapangan dari satu tempat.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('dudi.logbook') }}" class="inline-flex items-center gap-2 rounded-xl bg-sky-800 px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-sky-900"><i class="fa-solid fa-book-open" aria-hidden="true"></i>Periksa logbook</a>
                    <a href="{{ route('dudi.feedback') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100"><i class="fa-solid fa-message" aria-hidden="true"></i>Tulis umpan balik</a>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan PKL">
            @foreach ([
                ['Siswa Bimbingan', $siswas->count(), 'Siswa terdaftar di mitra', 'fa-users', 'sky', route('dudi.penilaian')],
                ['Logbook Menunggu', $pendingCount, 'Perlu diperiksa', 'fa-clock', 'amber', route('dudi.logbook')],
                ['Nilai Belum Diisi', $unassessedCount, 'Perlu diisi oleh pihak industri', 'fa-award', 'indigo', route('dudi.penilaian')],
                ['Hadir Hari Ini', $attendanceToday, 'Siswa tercatat hadir', 'fa-calendar-check', 'emerald', route('dudi.kehadiran')],
            ] as [$label, $value, $description, $icon, $color, $href])
                <a href="{{ $href }}" aria-label="{{ $label }}: {{ $value }}" class="group block rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-xs font-bold text-slate-500">{{ $label }}</p>
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-{{ $color }}-50 text-{{ $color }}-600"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span>
                    </div>
                    <p class="mt-3 text-3xl font-black text-slate-900">{{ $value }}</p>
                    <p class="mt-1 flex items-center justify-between gap-2 text-[11px] text-slate-500">
                        <span>{{ $description }}</span>
                        <i class="fa-solid fa-arrow-right shrink-0 text-slate-400 transition group-hover:translate-x-1 group-hover:text-sky-700" aria-hidden="true"></i>
                    </p>
                </a>
            @endforeach
        </section>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-5">
            <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-3">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-black text-slate-900">Logbook Menunggu Pengesahan</h2>
                        <p class="mt-1 text-[11px] text-slate-500">Aktivitas siswa yang menunggu pemeriksaan Anda.</p>
                    </div>
                    <a href="{{ route('dudi.logbook') }}" class="shrink-0 text-xs font-bold text-sky-700 hover:text-sky-900">Lihat semua <i class="fa-solid fa-arrow-right ml-1" aria-hidden="true"></i></a>
                </div>
                <div class="space-y-3">
                    @forelse ($logbooks as $logbook)
                        <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="text-xs font-extrabold text-slate-900">{{ $logbook->siswa?->nama ?? $logbook->siswa?->user?->name ?? 'Siswa' }}</p>
                                    <p class="mt-1 text-[10px] text-slate-500">{{ $logbook->sekolah?->nama_sekolah }} · {{ $logbook->tanggal?->translatedFormat('d M Y') }} · {{ $logbook->siswa?->kelas }} {{ $logbook->siswa?->jurusan }}</p>
                                </div>
                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold text-amber-800">Menunggu</span>
                            </div>
                            <p class="mt-3 line-clamp-3 text-xs leading-relaxed text-slate-600">{{ $logbook->kegiatan }}</p>
                        </article>
                    @empty
                        <div class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center">
                            <i class="fa-regular fa-circle-check text-2xl text-emerald-500" aria-hidden="true"></i>
                            <p class="mt-2 text-sm font-bold text-slate-700">Tidak ada logbook tertunda</p>
                            <p class="mt-1 text-xs text-slate-500">Logbook baru akan muncul di bagian ini.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-2">
                <div>
                    <h2 class="text-sm font-black text-slate-900">Siswa di Mitra</h2>
                    <p class="mt-1 text-[11px] text-slate-500">Daftar siswa yang ditempatkan di {{ $dudi?->nama_dudi ?? 'mitra Anda' }}.</p>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($siswas->take(6) as $siswa)
                        <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-extrabold text-slate-800">{{ $siswa->nama ?: $siswa->user?->name }}</p>
                                <p class="mt-1 truncate text-[10px] text-slate-500">{{ $siswa->sekolah?->nama_sekolah }} · {{ $siswa->kelas }} · {{ $siswa->jurusan }}</p>
                            </div>
                            <a href="{{ route('dudi.penilaian') }}" class="shrink-0 rounded-lg border border-slate-200 px-2.5 py-1.5 text-[10px] font-bold text-slate-700 hover:bg-slate-50">Nilai</a>
                        </div>
                    @empty
                        <p class="py-8 text-center text-xs text-slate-500">Belum ada siswa yang terhubung dengan akun DUDI ini.</p>
                    @endforelse
                </div>
                @if ($feedbackCount > 0)
                    <a href="{{ route('dudi.feedback') }}" class="flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-xs font-bold text-amber-900">
                        <span><i class="fa-solid fa-circle-exclamation mr-2" aria-hidden="true"></i>Umpan balik baru</span><span>{{ $feedbackCount }}</span>
                    </a>
                @endif
            </section>
        </div>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
            <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-black text-slate-900">Penempatan Menunggu Konfirmasi</h2>
                        <p class="mt-1 text-[11px] text-slate-500">Terima untuk diteruskan ke Kepala Sekolah, atau tolak dengan alasan.</p>
                    </div>
                    <a href="{{ route('dudi.penempatan') }}" class="shrink-0 text-xs font-bold text-sky-700 hover:text-sky-900">Riwayat</a>
                </div>
                @forelse ($pendingPlacements as $placement)
                    <article class="rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="text-xs font-extrabold text-slate-900">{{ $placement->siswa?->nama ?? 'Siswa' }}</p>
                            <p class="mt-1 text-[10px] text-slate-500">{{ $placement->sekolah?->nama_sekolah }} · NIS {{ $placement->siswa?->nis ?? '—' }} · {{ $placement->siswa?->kelas ?? '—' }}</p>
                            </div>
                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold text-amber-800">Menunggu DUDI</span>
                        </div>
                        <div class="mt-3 flex flex-wrap items-end gap-2">
                            <a href="{{ route('dudi.penempatan.process', $placement) }}" class="rounded-lg bg-emerald-700 px-3 py-2 text-[11px] font-bold text-white hover:bg-emerald-800">Proses / Setujui</a>
                            <form method="POST" action="{{ route('dudi.penempatan.reject', $placement) }}" data-disable-on-submit class="flex min-w-0 flex-1 gap-2">
                                @csrf
                                <label class="sr-only" for="alasan-{{ $placement->id }}">Alasan penolakan</label>
                                <input id="alasan-{{ $placement->id }}" name="catatan_penolakan" required minlength="5" maxlength="2000" class="min-w-0 flex-1 rounded-lg border border-slate-200 px-3 py-2 text-[11px]" placeholder="Alasan penolakan wajib diisi">
                                <button type="submit" class="shrink-0 rounded-lg bg-rose-600 px-3 py-2 text-[11px] font-bold text-white hover:bg-rose-700">Tolak</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-xs text-slate-500">Tidak ada pengajuan penempatan yang menunggu konfirmasi.</p>
                @endforelse
            </section>

            <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <h2 class="text-sm font-black text-slate-900">Check-in Siswa Hari Ini</h2>
                    <p class="mt-1 text-[11px] text-slate-500">Kehadiran dan lokasi check-in siswa di mitra Anda.</p>
                </div>
                <a href="{{ route('dudi.kehadiran') }}" class="inline-flex rounded-lg border border-slate-200 px-3 py-2 text-[11px] font-bold text-sky-700 hover:bg-slate-50">Buka riwayat check-in</a>
                <div class="divide-y divide-slate-100">
                    @forelse ($attendanceRecords as $attendance)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div>
                                <p class="text-xs font-extrabold text-slate-800">{{ $attendance->siswa?->nama ?? 'Siswa' }}</p>
                                <p class="mt-1 text-[10px] text-slate-500">{{ $attendance->sekolah?->nama_sekolah }} · {{ $attendance->siswa?->kelas }} · Check-in {{ $attendance->jam_masuk ?: '—' }}</p>
                                @if ($attendance->lokasi)
                                    <p class="mt-1 text-[10px] text-slate-500"><i class="fa-solid fa-location-dot mr-1" aria-hidden="true"></i>{{ $attendance->lokasi }}</p>
                                @endif
                            </div>
                            <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $attendance->status === 'Hadir' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $attendance->status }}</span>
                        </div>
                    @empty
                        <p class="py-8 text-center text-xs text-slate-500">Belum ada data check-in hari ini.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
