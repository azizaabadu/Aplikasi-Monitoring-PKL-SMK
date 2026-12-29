@extends('layouts.student')

@section('title', 'Laporan Akhir & Rekapitulasi PKL - PKL.ID')

@section('content')
<div class="mx-auto max-w-[1600px] space-y-5 text-sm text-slate-800">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="font-semibold text-slate-500">Beranda <span class="px-1">/</span> Laporan &amp; Rekapitulasi PKL</p>
            <h1 class="mt-1 text-2xl font-black tracking-tight text-slate-950 sm:text-3xl">Laporan Akhir &amp; Rekapitulasi PKL</h1>
            <p class="mt-1 max-w-3xl text-sm leading-relaxed text-slate-500">Pantau pengesahan kegiatan, penilaian pembimbing, dan ketersediaan rekap akhir PKL Anda.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($periodePkl)
                <span class="inline-flex items-center gap-1.5 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-xs font-extrabold text-sky-800"><i class="fa-regular fa-calendar" aria-hidden="true"></i> TA {{ $periodePkl->tahun_ajaran }}</span>
            @endif
            <a href="{{ route('siswa.logbook') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 shadow-sm transition hover:bg-slate-50"><i class="fa-solid fa-book-open text-sky-700" aria-hidden="true"></i> Buka Logbook</a>
        </div>
    </header>

    @if (! $siswa)
        <div role="alert" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">Profil siswa belum terhubung ke akun ini. Hubungi admin sekolah agar data dapat ditautkan.</div>
    @endif

    <section aria-labelledby="bab1-title" class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-cyan-100 bg-cyan-50/60 p-4 shadow-sm sm:p-5">
        <div class="flex min-w-0 items-start gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-cyan-700 shadow-sm" aria-hidden="true"><i class="fa-solid fa-file-pen"></i></span>
            <div>
                <h2 id="bab1-title" class="text-sm font-black text-slate-900">Pelacakan Penyusunan Bab I</h2>
                @if ($penempatan?->bab1_started_at)
                    <p class="mt-1 text-xs text-slate-600">Mulai dicatat pada <time datetime="{{ $penempatan->bab1_started_at->toIso8601String() }}" class="font-extrabold text-slate-800">{{ $penempatan->bab1_started_at->format('d/m/Y H:i') }} WIB</time>.</p>
                @elseif ($penempatan)
                    <p class="mt-1 text-xs text-slate-600">Waktu mulai akan tercatat saat Anda menekan tombol.</p>
                @else
                    <p class="mt-1 text-xs text-slate-600">Pelacakan tersedia setelah penempatan PKL disetujui.</p>
                @endif
            </div>
        </div>
        @if ($penempatan && ! $penempatan->bab1_started_at)
            <form method="POST" action="{{ route('siswa.laporan.bab1.start') }}">
                @csrf
                <button class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-[#13294B] px-4 py-2 text-xs font-extrabold text-white transition hover:bg-[#1E3F73]">
                    <i class="fa-solid fa-play" aria-hidden="true"></i>
                    Mulai menyusun Bab I
                </button>
            </form>
        @elseif (! $penempatan)
            <span class="rounded-full bg-amber-100 px-3 py-1.5 text-xs font-extrabold text-amber-800">Menunggu penempatan</span>
        @else
            <span class="rounded-full bg-emerald-100 px-3 py-1.5 text-xs font-extrabold text-emerald-800">Sudah dimulai</span>
        @endif
    </section>

    @php
        $activeStage = collect($statusCards)->search(fn (array $card): bool => $card['status'] !== 'selesai');
        $currentStage = $activeStage === false ? count($statusCards) : $activeStage + 1;
    @endphp
    <section aria-labelledby="progress-laporan-title" class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="flex items-center gap-2 text-[11px] font-extrabold uppercase tracking-[0.14em] text-cyan-700">
                    Progres PKL
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                </p>
                <h2 id="progress-laporan-title" class="mt-1 text-lg font-black tracking-tight text-slate-900">Alur Laporan Akhir &amp; Rekapitulasi PKL</h2>
                <p class="mt-1 text-sm text-slate-500">Progres mengikuti logbook, penilaian pembimbing, dan jadwal presentasi yang tersedia.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-2 rounded-full bg-indigo-100 px-3 py-2 text-xs font-bold text-indigo-900">
                    <i class="fa-solid fa-chart-line text-cyan-700" aria-hidden="true"></i>
                    Tahap {{ $currentStage }} dari {{ count($statusCards) }}
                </span>
                <span class="rounded-full border border-emerald-100 bg-emerald-50 px-3 py-2 text-xs font-extrabold text-emerald-700">{{ $overallProgress }}% keseluruhan</span>
            </div>
        </div>

        <div class="grid items-stretch gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($statusCards as $index => $card)
                @php
                    $isCurrentStage = $index + 1 === $currentStage;
                    $cardStyle = match (true) {
                        $card['status'] === 'selesai' => [
                            'badge' => 'bg-emerald-50 text-emerald-700',
                            'icon' => 'bg-emerald-50 text-emerald-600',
                            'surface' => 'border-slate-100 bg-white hover:border-emerald-200',
                            'bar' => 'bg-emerald-600',
                        ],
                        $isCurrentStage => [
                            'badge' => $card['status'] === 'proses' ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-800',
                            'icon' => 'bg-amber-100 text-amber-700',
                            'surface' => 'border-indigo-100 bg-indigo-50/90 ring-1 ring-indigo-100',
                            'bar' => $card['status'] === 'proses' ? 'bg-emerald-600' : 'bg-slate-300',
                        ],
                        $card['status'] === 'proses' => [
                            'badge' => 'bg-amber-50 text-amber-700',
                            'icon' => 'bg-slate-100 text-slate-500',
                            'surface' => 'border-slate-100 bg-white',
                            'bar' => 'bg-slate-300',
                        ],
                        default => [
                            'badge' => 'bg-slate-100 text-slate-500',
                            'icon' => 'bg-indigo-50 text-indigo-400',
                            'surface' => 'border-slate-100 bg-white',
                            'bar' => 'bg-slate-300',
                        ],
                    };
                    $cardProgress = min(100, max(0, (float) ($card['progress'] ?? 0)));
                @endphp
                @if ($card['href'])
                    <a href="{{ $card['href'] }}" aria-label="{{ $card['title'] }} — {{ $card['status_label'] }}. {{ $card['description'] }}" class="group flex min-h-60 flex-col rounded-2xl border p-4 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700 sm:p-5 {{ $cardStyle['surface'] }}">
                @else
                    <article aria-label="{{ $card['title'] }} — {{ $card['status_label'] }}. {{ $card['description'] }}" class="flex min-h-60 flex-col rounded-2xl border p-4 shadow-sm sm:p-5 {{ $cardStyle['surface'] }}">
                @endif
                    <div class="flex items-center justify-between gap-2">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $cardStyle['icon'] }}" aria-hidden="true"><i class="fa-solid {{ $card['icon'] }} text-base"></i></span>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ $cardStyle['badge'] }}">{{ $card['status_label'] }}</span>
                    </div>
                    <p class="mt-4 text-[10px] font-extrabold uppercase tracking-[0.12em] text-slate-500">Tahap {{ $index + 1 }}</p>
                    <h3 class="mt-1 text-sm font-black leading-5 text-slate-900">{{ $card['title'] }}</h3>
                    <p class="mt-2 text-xs font-extrabold leading-5 text-slate-800">{{ $card['metric'] }}</p>
                    <p class="mt-1 line-clamp-2 min-h-10 text-xs leading-5 text-slate-500">{{ $card['description'] }}</p>
                    <div class="mt-auto pt-4">
                        <div class="mb-1.5 flex items-center justify-between gap-2 text-xs">
                            <span class="font-medium text-slate-500">Kelengkapan</span>
                            <span class="font-extrabold text-slate-700">{{ $card['progress'] }}%</span>
                        </div>
                        <div role="progressbar" aria-label="Progres {{ $card['title'] }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $cardProgress }}" class="h-1.5 overflow-hidden rounded-full bg-slate-200">
                            <div data-progress-width="{{ $cardProgress }}" class="h-full rounded-full {{ $cardStyle['bar'] }} transition-[width]"></div>
                        </div>
                    </div>
                @if ($card['href'])
                    </a>
                @else
                    </article>
                @endif
            @endforeach
        </div>
    </section>

    @if (! $periodePkl)
        <div role="status" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Belum ada penempatan yang disetujui. Logbook dan rekap nilai akan tersedia setelah penempatan disahkan.</div>
    @endif

    <div class="grid items-start gap-4 xl:grid-cols-12">
        <div class="space-y-4 xl:col-span-7">
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="flex items-center gap-2 text-base font-black text-slate-900"><i class="fa-regular fa-file-lines text-sky-700" aria-hidden="true"></i> Berkas Laporan Terdaftar</h2>
                        <p class="mt-1 text-xs text-slate-500">Berkas ekspor dibuat dari data PKL yang telah tersimpan dan disahkan.</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ ($approvedLogbooksCount > 0 ? 1 : 0) + ($nilaiFinalTersedia ? 1 : 0) }} berkas tersedia</span>
                </div>

                <div class="mt-3 space-y-2">
                    <article class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-rose-100 bg-white text-rose-600"><i class="fa-regular fa-file-lines" aria-hidden="true"></i></span>
                            <div class="min-w-0">
                                <h3 class="truncate text-xs font-extrabold text-slate-800">Rekap Logbook PKL</h3>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $periodePkl?->tahun_ajaran ?? 'Periode belum tersedia' }} · {{ $approvedLogbooksCount }} logbook disetujui</p>
                            </div>
                        </div>
                        @if ($approvedLogbooksCount > 0)
                            <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-extrabold text-emerald-800"><i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i>Terverifikasi</span>
                        @else
                            <span class="rounded-full bg-slate-200 px-2 py-1 text-xs font-extrabold text-slate-600">Belum tersedia</span>
                        @endif
                    </article>

                    <article class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-sky-100 bg-white text-sky-700"><i class="fa-solid fa-award" aria-hidden="true"></i></span>
                            <div class="min-w-0">
                                <h3 class="truncate text-xs font-extrabold text-slate-800">Unduhan Rekap Nilai (CSV)</h3>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $nilaiFinalTersedia ? 'File rekap nilai final tersedia' : 'File tersedia setelah nilai dirilis admin' }}</p>
                            </div>
                        </div>
                        @if ($nilaiFinalTersedia)
                            <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-extrabold text-emerald-800"><i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i>Siap diunduh</span>
                        @else
                            <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-extrabold text-amber-900"><i class="fa-regular fa-clock mr-1" aria-hidden="true"></i>Menunggu</span>
                        @endif
                    </article>
                </div>

                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    @if ($approvedLogbooksCount > 0)
                        <a href="{{ route('siswa.laporan.logbook') }}" class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-50"><i class="fa-solid fa-download" aria-hidden="true"></i> Unduh Logbook CSV</a>
                    @else
                        <span class="inline-flex min-h-11 cursor-not-allowed items-center justify-center gap-1.5 rounded-lg border border-slate-100 bg-slate-100 px-3 py-2 text-xs font-bold text-slate-400"><i class="fa-solid fa-download" aria-hidden="true"></i> Logbook belum tersedia</span>
                    @endif
                    @if ($nilaiFinalTersedia)
                        <a href="{{ route('siswa.laporan.nilai') }}" class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-[#0F1E38] px-3 py-2 text-xs font-bold text-white transition hover:bg-[#1E3A6D]"><i class="fa-solid fa-file-csv" aria-hidden="true"></i> Unduh Rekap Nilai</a>
                    @else
                        <span class="inline-flex min-h-11 cursor-not-allowed items-center justify-center gap-1.5 rounded-lg bg-slate-100 px-3 py-2 text-xs font-bold text-slate-400"><i class="fa-solid fa-file-csv" aria-hidden="true"></i> Nilai menunggu rilis</span>
                    @endif
                </div>

                <div class="mt-3 rounded-xl border border-slate-200 bg-white p-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-extrabold text-slate-700"><i class="fa-solid fa-comment-dots mr-1 text-indigo-600" aria-hidden="true"></i> Catatan Terakhir Pembimbing</h3>
                        @if ($latestSupervisorNote)
                            <span class="text-xs text-slate-400">{{ $latestSupervisorNote->tanggal?->translatedFormat('d M Y') }}</span>
                        @endif
                    </div>
                    <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $latestSupervisorNote?->catatan_pembimbing ?? 'Belum ada catatan pembimbing pada logbook yang disetujui.' }}</p>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-black text-slate-900">Kelengkapan Pendukung Wajib</h2>
                        <p class="mt-1 text-xs text-slate-500">Daftar ini mengikuti kelengkapan proses PKL Anda.</p>
                    </div>
                    <span class="text-xs font-bold text-emerald-700">{{ $approvedLogbooksCount > 0 ? 'Logbook tersedia' : 'Belum ada berkas lengkap' }}</span>
                </div>
                <div class="mt-2 divide-y divide-slate-100">
                    @foreach ($requirements as $requirement)
                        <a href="{{ $requirement['href'] }}" class="flex items-center gap-3 py-2.5 transition hover:bg-slate-50">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-50 text-xs text-sky-700"><i class="fa-solid {{ $requirement['icon'] }}" aria-hidden="true"></i></span>
                            <span class="min-w-0 flex-1"><span class="block text-sm font-extrabold text-slate-700">{{ $requirement['title'] }}</span><span class="mt-0.5 block text-xs text-slate-400">{{ $requirement['detail'] }}</span></span>
                            <span class="shrink-0 text-xs font-extrabold {{ $requirement['tone'] }}">{{ $requirement['status'] }}</span>
                            <i class="fa-solid fa-chevron-right text-xs text-slate-400" aria-hidden="true"></i>
                        </a>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="space-y-4 xl:col-span-5">
            <section id="rekap-nilai" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-extrabold uppercase tracking-[0.14em] text-cyan-700">Rekapitulasi</p>
                        <h2 class="mt-1 text-base font-black text-slate-900">Rekap Nilai Akhir</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $periodePkl ? 'Periode '.$periodePkl->tahun_ajaran : 'Periode PKL belum tersedia' }}</p>
                    </div>
                    @if ($nilaiFinalTersedia)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1.5 text-xs font-extrabold text-emerald-700"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Nilai Final Tersedia</span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1.5 text-xs font-extrabold text-amber-800"><i class="fa-regular fa-clock" aria-hidden="true"></i> Menunggu Rilis</span>
                    @endif
                </div>

                @php
                    $nilaiBarWidth = $nilaiFinalTersedia ? min(100, max(0, (float) ($nilaiAkhir ?? 0))) : 0;
                @endphp
                <div class="mt-4 rounded-2xl border border-indigo-100 bg-gradient-to-br from-indigo-50 via-white to-cyan-50 p-4">
                    <div class="flex items-end justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-extrabold uppercase tracking-[0.12em] text-slate-500">Nilai Akhir Berbobot</p>
                            @if ($nilaiFinalTersedia)
                                <p class="mt-2 text-4xl font-black leading-none tracking-tight text-slate-950">{{ number_format($nilaiAkhir, 2, ',', '.') }} <span class="text-sm font-bold text-slate-400">/ 100</span></p>
                            @else
                                <p class="mt-2 text-4xl font-black leading-none tracking-tight text-slate-300">— <span class="text-sm font-bold text-slate-400">/ 100</span></p>
                            @endif
                        </div>
                        <span class="rounded-lg border border-white bg-white/80 px-2.5 py-1.5 text-xs font-bold text-slate-500">{{ $nilaiAkhir !== null ? 'Nilai PKL' : 'Belum dirilis' }}</span>
                    </div>
                    <div role="progressbar" aria-label="Nilai akhir PKL" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $nilaiBarWidth }}" class="mt-4 h-2 overflow-hidden rounded-full bg-white">
                        <div data-progress-width="{{ $nilaiBarWidth }}" class="h-full rounded-full bg-emerald-600 transition-[width]"></div>
                    </div>
                    <p class="mt-1.5 text-right text-xs text-slate-500">{{ $nilaiFinalTersedia ? number_format($nilaiAkhir, 2, ',', '.').' / 100 poin' : 'Rincian nilai disembunyikan sampai dirilis admin' }}</p>
                </div>

                <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-3">
                    @foreach ($scoreCards as $scoreIndex => $scoreCard)
                        @php
                            $scoreIcon = match ($scoreIndex) {
                                0 => 'fa-screwdriver-wrench',
                                1 => 'fa-handshake',
                                default => 'fa-file-lines',
                            };
                        @endphp
                        <article class="rounded-xl border border-slate-100 bg-white p-3 shadow-sm">
                            <div class="flex items-center gap-2">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-xs text-indigo-600" aria-hidden="true"><i class="fa-solid {{ $scoreIcon }}"></i></span>
                                <p class="text-xs font-bold text-slate-600">{{ $scoreCard['label'] }}</p>
                            </div>
                            @if ($nilaiFinalTersedia)
                                <p class="mt-3 text-lg font-black text-slate-900">{{ $scoreCard['score'] ?? '—' }}<span class="ml-0.5 text-xs font-bold text-slate-400">/100</span></p>
                            @else
                                <p class="mt-3 text-sm font-bold text-slate-400">Menunggu rilis</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>

            <section class="rounded-2xl bg-gradient-to-br from-[#10264A] to-[#17446C] p-4 text-white shadow-sm sm:p-5">
                <div class="flex items-center gap-2"><span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white/10 text-sky-200"><i class="fa-solid fa-box-archive" aria-hidden="true"></i></span><h2 class="text-sm font-black">Bundling Berkas Cetak</h2></div>
                <p class="mt-2 text-sm leading-relaxed text-sky-100">Cetak atau simpan halaman ringkasan dan nilai yang telah dirilis sebagai PDF melalui dialog cetak browser.</p>
                <button type="button" onclick="window.print()" class="mt-3 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-white px-3 py-2 text-xs font-extrabold text-[#10264A] transition hover:bg-sky-50"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i> Cetak / Simpan Laporan sebagai PDF</button>
                <p class="mt-2 text-center text-xs text-sky-200">Nilai yang belum dirilis tetap tidak ditampilkan.</p>
            </section>

        </div>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
            <div><h2 class="text-base font-black text-slate-900">Riwayat Logbook &amp; Progres Pengesahan</h2><p class="mt-1 text-sm text-slate-500">Aktivitas logbook terbaru pada periode PKL yang dipilih.</p></div>
            <span class="text-xs font-semibold text-slate-400">{{ $recentLogbooks->count() }} aktivitas terakhir</span>
        </div>
        <div class="space-y-2 p-3 sm:hidden">
            @forelse ($recentLogbooks as $logbook)
                @php
                    $logbookStatus = $logbook->is_draft ? 'Draf Mandiri' : match ($logbook->status) {
                        'Disetujui' => 'Disetujui Pembimbing',
                        'Ditolak' => 'Perlu Revisi',
                        default => 'Menunggu Pengesahan',
                    };
                    $logbookStatusStyle = $logbook->is_draft ? 'bg-slate-100 text-slate-600' : match ($logbook->status) {
                        'Disetujui' => 'bg-emerald-100 text-emerald-800',
                        'Ditolak' => 'bg-amber-100 text-amber-900',
                        default => 'bg-sky-100 text-sky-800',
                    };
                @endphp
                <article class="rounded-xl border border-slate-200 p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-bold text-slate-500">{{ $logbook->tanggal?->translatedFormat('d M Y') }}</p>
                        <span class="rounded-full px-2 py-1 text-xs font-extrabold {{ $logbookStatusStyle }}">{{ $logbookStatus }}</span>
                    </div>
                    <p class="mt-2 text-sm font-bold leading-relaxed text-slate-800">{{ $logbook->kegiatan }}</p>
                    <div class="mt-3 flex items-center justify-between gap-3">
                        <span class="text-sm text-slate-500">{{ $logbook->foto ? 'Foto terlampir' : 'Tanpa foto' }}</span>
                        <a href="{{ route('siswa.logbook', ['status' => $logbook->is_draft ? 'draft' : ($logbook->status === 'Ditolak' ? 'ditolak' : ($logbook->status === 'Disetujui' ? 'disetujui' : 'pending'))]) }}" class="inline-flex min-h-10 items-center font-bold text-sky-700">Lihat logbook</a>
                    </div>
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500">Belum ada aktivitas logbook pada periode ini.</p>
            @endforelse
        </div>
        <div class="hidden overflow-x-auto sm:block">
            <table class="w-full min-w-[700px] text-left">
                <thead class="bg-slate-50 text-xs font-extrabold uppercase tracking-wide text-slate-400"><tr><th class="px-4 py-2.5">Tanggal</th><th class="px-4 py-2.5">Kegiatan / Berkas</th><th class="px-4 py-2.5">Status Terkini</th><th class="px-4 py-2.5">Dokumentasi</th><th class="px-4 py-2.5 text-right">Tindakan</th></tr></thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($recentLogbooks as $logbook)
                        @php
                            $logbookStatus = $logbook->is_draft ? 'Draf Mandiri' : match ($logbook->status) {
                                'Disetujui' => 'Disetujui Pembimbing',
                                'Ditolak' => 'Perlu Revisi',
                                default => 'Menunggu Pengesahan',
                            };
                            $logbookStatusStyle = $logbook->is_draft ? 'bg-slate-100 text-slate-600' : match ($logbook->status) {
                                'Disetujui' => 'bg-emerald-100 text-emerald-800',
                                'Ditolak' => 'bg-amber-100 text-amber-900',
                                default => 'bg-sky-100 text-sky-800',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="whitespace-nowrap px-4 py-2.5 text-slate-500">{{ $logbook->tanggal?->translatedFormat('d M Y') }}</td>
                            <td class="max-w-[32rem] px-4 py-2.5"><p class="truncate font-bold text-slate-800">{{ $logbook->kegiatan }}</p><p class="mt-0.5 text-xs text-slate-400">{{ $periodePkl?->tahun_ajaran ?? 'Periode tidak tersedia' }}</p></td>
                            <td class="px-4 py-2.5"><span class="rounded-full px-2 py-1 text-xs font-extrabold {{ $logbookStatusStyle }}">{{ $logbookStatus }}</span></td>
                            <td class="px-4 py-2.5 text-slate-500">{{ $logbook->foto ? 'Foto terlampir' : 'Tidak ada foto' }}</td>
                            <td class="px-4 py-2.5 text-right"><a href="{{ route('siswa.logbook', ['status' => $logbook->is_draft ? 'draft' : ($logbook->status === 'Ditolak' ? 'ditolak' : ($logbook->status === 'Disetujui' ? 'disetujui' : 'pending'))]) }}" class="font-extrabold text-sky-700 hover:underline">Lihat</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada aktivitas logbook pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
(() => {
    document.querySelectorAll('[data-progress-width]').forEach((el) => {
        const val = Number(el.dataset.progressWidth);
        if (Number.isFinite(val)) {
            el.style.width = `${Math.min(100, Math.max(0, val))}%`;
        }
    });
})();
</script>
@endsection