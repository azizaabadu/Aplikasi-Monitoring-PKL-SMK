@extends('layouts.dudi')

@section('title', 'Dashboard Pembimbing DUDI - PKL.ID')

@section('content')
<div class="mx-auto w-full max-w-[1600px] space-y-6 text-xs sm:text-sm">

    <!-- 1. HEADER -->
    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-md bg-sky-50 px-2.5 py-1 text-[11px] font-bold text-sky-700">
                    <i class="fa-solid fa-user-tie" aria-hidden="true"></i> Pembimbing Lapangan
                </span>
                @if ($dudi)
                    <span class="inline-flex items-center gap-1.5 rounded-md bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-700">
                        <i class="fa-solid fa-building" aria-hidden="true"></i> {{ $dudi->nama_dudi }}
                    </span>
                @endif
            </div>
            <h1 class="text-lg font-black tracking-tight text-slate-900 sm:text-2xl">
                Selamat datang, {{ auth()->user()->name }} 👋
            </h1>
            <p class="text-xs text-slate-500">
                Pantau kehadiran dan aktivitas siswa, sahkan logbook, sampaikan umpan balik, serta isi penilaian lapangan dari satu tempat.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('dudi.logbook') }}" class="inline-flex items-center gap-2 rounded-xl bg-[#0F1E38] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#1A335E]">
                <i class="fa-solid fa-book-open text-sky-400" aria-hidden="true"></i>
                <span>Periksa logbook</span>
            </a>
            <a href="{{ route('dudi.feedback') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
                <i class="fa-solid fa-message text-slate-500" aria-hidden="true"></i>
                <span>Tulis umpan balik</span>
            </a>
        </div>
    </div>

    @if (session('status'))
        <div role="status" class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 shadow-sm">
            <i class="fa-solid fa-circle-check text-base text-emerald-600" aria-hidden="true"></i>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <!-- NOTIFIKASI KERJA SAMA / PEMBATALAN -->
    @if ($pendingPartnershipRequest)
        <section aria-labelledby="partnership-request-title" class="space-y-3 rounded-2xl border border-sky-200 bg-sky-50/70 p-5 shadow-sm">
            <div>
                <h2 id="partnership-request-title" class="text-sm font-black text-sky-950">Pengajuan Kerja Sama PKL</h2>
                <p class="mt-1 text-xs text-sky-900">Admin/tata usaha mengajukan kerja sama dengan {{ $dudi->nama_dudi }}. Tinjau informasi mitra berikut sebelum memilih tindakan.</p>
            </div>
            <div class="grid gap-2 rounded-xl border border-sky-100 bg-white p-3.5 text-xs text-slate-700 sm:grid-cols-2">
                <p><span class="font-bold">Bidang usaha:</span> {{ $dudi->bidang_usaha ?? 'Belum diisi' }}</p>
                <p><span class="font-bold">Kontak:</span> {{ $dudi->kontak ?? 'Belum diisi' }}</p>
                <p class="sm:col-span-2"><span class="font-bold">Alamat:</span> {{ $dudi->alamat }}</p>
                <p><span class="font-bold">Jurusan dan kuota awal:</span> {{ $dudi->jurusan }} · {{ $dudi->kuota }} siswa</p>
                <p><span class="font-bold">Diajukan oleh:</span> {{ $pendingPartnershipRequest->requester?->name ?? 'Admin/tata usaha' }}</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[11px] text-sky-800">Diajukan {{ $pendingPartnershipRequest->requested_at->translatedFormat('d M Y, H:i') }}. Mitra baru aktif setelah pengajuan diterima.</p>
                <form method="POST" action="{{ route('dudi.partnership.respond', $pendingPartnershipRequest) }}" class="flex flex-wrap justify-end gap-2">
                    @csrf
                    <button type="submit" name="response" value="ditolak" onclick="return confirm('Tolak pengajuan kerja sama ini? Mitra tidak akan diaktifkan.')" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">Tolak kerja sama</button>
                    <button type="submit" name="response" value="dikonfirmasi" onclick="return confirm('Terima pengajuan kerja sama ini? Mitra akan diaktifkan.')" class="rounded-xl bg-sky-800 px-4 py-2 text-xs font-extrabold text-white hover:bg-sky-900">Terima kerja sama</button>
                </form>
            </div>
        </section>
    @endif

    @if ($pendingCancellationRequest)
        <section aria-labelledby="cancellation-request-title" class="space-y-3 rounded-2xl border border-rose-200 bg-rose-50/70 p-5 shadow-sm">
            <div>
                <h2 id="cancellation-request-title" class="text-sm font-black text-rose-900">Permintaan Pembatalan Kerja Sama</h2>
                <p class="mt-1 text-xs text-rose-800">Admin/tata usaha mengajukan pembatalan kerja sama untuk {{ $dudi->nama_dudi }}. Tinjau alasan berikut sebelum memilih tindakan.</p>
            </div>
            <div class="rounded-xl border border-rose-100 bg-white p-3.5 text-xs leading-relaxed text-slate-700">{{ $pendingCancellationRequest->reason }}</div>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[11px] text-rose-700">Diajukan oleh {{ $pendingCancellationRequest->requester?->name ?? 'Admin/tata usaha' }} · {{ $pendingCancellationRequest->requested_at->translatedFormat('d M Y, H:i') }}</p>
                <form method="POST" action="{{ route('dudi.cancellation.respond', $pendingCancellationRequest) }}" class="flex flex-wrap justify-end gap-2">
                    @csrf
                    <button type="submit" name="response" value="ditolak" onclick="return confirm('Tolak permintaan pembatalan ini? Mitra tetap aktif.')" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">Tolak permintaan</button>
                    <button type="submit" name="response" value="dikonfirmasi" onclick="return confirm('Konfirmasi pembatalan? Mitra dan akun pembimbingnya akan dinonaktifkan.')" class="rounded-xl bg-rose-700 px-4 py-2 text-xs font-extrabold text-white hover:bg-rose-800">Konfirmasi pembatalan</button>
                </form>
            </div>
        </section>
    @endif

    <!-- 2. RINGKASAN STATISTIK UTAMA (4 Kolom Bersih) -->
    <section class="grid grid-cols-2 gap-4 lg:grid-cols-4" aria-label="Ringkasan PKL">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase text-slate-400">
                <span>Siswa Bimbingan</span>
                <i class="fa-solid fa-users text-sky-600" aria-hidden="true"></i>
            </div>
            <p class="mt-2 text-2xl font-black text-slate-900">{{ $siswas->count() }}</p>
            <p class="mt-1 text-[11px] text-slate-500">Siswa terdaftar di mitra</p>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase text-slate-400">
                <span>Logbook Menunggu</span>
                <i class="fa-solid fa-clock text-amber-600" aria-hidden="true"></i>
            </div>
            <p class="mt-2 text-2xl font-black text-slate-900">{{ $pendingCount }}</p>
            <p class="mt-1 text-[11px] text-slate-500">Perlu diperiksa</p>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase text-slate-400">
                <span>Sudah Dinilai</span>
                <i class="fa-solid fa-award text-indigo-600" aria-hidden="true"></i>
            </div>
            <p class="mt-2 text-2xl font-black text-slate-900">{{ $assessedCount }} / {{ $siswas->count() }}</p>
            <p class="mt-1 text-[11px] text-slate-500">Penilaian dari pihak industri</p>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase text-slate-400">
                <span>Hadir Hari Ini</span>
                <i class="fa-solid fa-calendar-check text-emerald-600" aria-hidden="true"></i>
            </div>
            <p class="mt-2 text-2xl font-black text-emerald-700">{{ $attendanceToday }}</p>
            <p class="mt-1 text-[11px] text-slate-500">Siswa tercatat hadir</p>
        </div>
    </section>

    <!-- 3. LOGBOOK MENUNGGU & SISWA DI MITRA -->
    <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
        <section class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6 xl:col-span-7">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-xs font-extrabold text-slate-900 sm:text-sm">Logbook Menunggu Pengesahan</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">Aktivitas siswa yang menunggu pemeriksaan Anda.</p>
                </div>
                <a href="{{ route('dudi.logbook') }}" class="shrink-0 text-xs font-bold text-sky-700 hover:underline">
                    Lihat semua &rsaquo;
                </a>
            </div>

            <div class="space-y-3">
                @forelse ($logbooks as $logbook)
                    <article class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="text-xs font-extrabold text-slate-900">{{ $logbook->siswa?->nama ?? $logbook->siswa?->user?->name ?? 'Siswa' }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">{{ $logbook->tanggal?->translatedFormat('d M Y') }} · {{ $logbook->siswa?->kelas }} {{ $logbook->siswa?->jurusan }}</p>
                            </div>
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-bold text-amber-800">Menunggu</span>
                        </div>
                        <p class="mt-2.5 line-clamp-3 text-xs leading-relaxed text-slate-600">{{ $logbook->kegiatan }}</p>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-200 px-4 py-8 text-center">
                        <i class="fa-regular fa-circle-check text-2xl text-emerald-500" aria-hidden="true"></i>
                        <p class="mt-2 text-xs font-bold text-slate-800">Tidak ada logbook tertunda</p>
                        <p class="mt-1 text-[11px] text-slate-500">Logbook baru akan muncul di bagian ini.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6 xl:col-span-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-xs font-extrabold text-slate-900 sm:text-sm">Siswa di Mitra</h2>
                <p class="mt-0.5 text-[11px] text-slate-500">Daftar siswa yang ditempatkan di {{ $dudi?->nama_dudi ?? 'mitra Anda' }}.</p>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($siswas->take(6) as $siswa)
                    <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-slate-900">{{ $siswa->nama ?: $siswa->user?->name }}</p>
                            <p class="mt-0.5 truncate text-[11px] text-slate-500">{{ $siswa->kelas }} · {{ $siswa->jurusan }}</p>
                        </div>
                        <a href="{{ route('dudi.penilaian') }}" class="shrink-0 rounded-lg border border-slate-200 px-3 py-1.5 text-[11px] font-bold text-slate-700 transition hover:bg-slate-50">
                            Nilai
                        </a>
                    </div>
                @empty
                    <p class="py-8 text-center text-xs text-slate-400">Belum ada siswa yang terhubung dengan akun DUDI ini.</p>
                @endforelse
            </div>

            @if ($feedbackCount > 0)
                <a href="{{ route('dudi.feedback') }}" class="flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-bold text-amber-900">
                    <span><i class="fa-solid fa-circle-exclamation mr-2 text-amber-600" aria-hidden="true"></i>Umpan balik baru</span>
                    <span class="rounded-full bg-amber-200/80 px-2.5 py-0.5 text-[11px] font-extrabold">{{ $feedbackCount }}</span>
                </a>
            @endif
        </section>
    </div>

    <!-- 4. PENEMPATAN MENUNGGU KONFIRMASI & CHECK-IN HARI INI -->
    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
        <section class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-xs font-extrabold text-slate-900 sm:text-sm">Penempatan Menunggu Konfirmasi</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">Terima untuk diteruskan ke Kepala Sekolah, atau tolak dengan alasan.</p>
                </div>
                <a href="{{ route('dudi.penempatan') }}" class="shrink-0 text-xs font-bold text-sky-700 hover:underline">
                    Riwayat &rsaquo;
                </a>
            </div>

            <div class="space-y-3">
                @forelse ($pendingPlacements as $placement)
                    <article class="rounded-xl border border-slate-200/80 bg-slate-50/50 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="text-xs font-extrabold text-slate-900">{{ $placement->siswa?->nama ?? 'Siswa' }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">NIS {{ $placement->siswa?->nis ?? '—' }} · {{ $placement->siswa?->kelas ?? '—' }} · Asal sekolah: {{ $placement->siswa?->asal_sekolah ?: 'Belum diisi' }}</p>
                            </div>
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-bold text-amber-800">Menunggu DUDI</span>
                        </div>
                        <div class="mt-3 flex flex-wrap items-end gap-2">
                            <form method="POST" action="{{ route('dudi.penempatan.accept', $placement) }}" data-disable-on-submit>
                                @csrf
                                <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-2 text-[11px] font-bold text-white hover:bg-emerald-800">Terima penempatan</button>
                            </form>
                            <form method="POST" action="{{ route('dudi.penempatan.reject', $placement) }}" data-disable-on-submit class="flex min-w-0 flex-1 gap-2">
                                @csrf
                                <label class="sr-only" for="alasan-{{ $placement->id }}">Alasan penolakan</label>
                                <input id="alasan-{{ $placement->id }}" name="catatan_penolakan" required minlength="5" maxlength="2000" class="min-w-0 flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[11px]" placeholder="Alasan penolakan wajib diisi">
                                <button type="submit" class="shrink-0 rounded-lg bg-rose-600 px-3 py-2 text-[11px] font-bold text-white hover:bg-rose-700">Tolak</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-200 px-4 py-8 text-center text-xs text-slate-400">Tidak ada pengajuan penempatan yang menunggu konfirmasi.</p>
                @endforelse
            </div>
        </section>

        <section class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-xs font-extrabold text-slate-900 sm:text-sm">Check-in Siswa Hari Ini</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">Kehadiran dan lokasi check-in siswa di mitra Anda.</p>
                </div>
                <a href="{{ route('dudi.kehadiran') }}" class="shrink-0 text-xs font-bold text-sky-700 hover:underline">
                    Riwayat check-in &rsaquo;
                </a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($attendanceRecords as $attendance)
                    <div class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <div>
                            <p class="text-xs font-bold text-slate-900">{{ $attendance->siswa?->nama ?? 'Siswa' }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-500">{{ $attendance->siswa?->kelas }} · Check-in {{ $attendance->jam_masuk ?: '—' }}</p>
                            @if ($attendance->lokasi)
                                <p class="mt-0.5 text-[11px] text-slate-500"><i class="fa-solid fa-location-dot mr-1 text-slate-400" aria-hidden="true"></i>{{ $attendance->lokasi }}</p>
                            @endif
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $attendance->status === 'Hadir' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $attendance->status }}</span>
                    </div>
                @empty
                    <p class="py-8 text-center text-xs text-slate-400">Belum ada data check-in hari ini.</p>
                @endforelse
            </div>
        </section>
    </div>

</div>
@endsection