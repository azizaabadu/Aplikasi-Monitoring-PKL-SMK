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

    <section aria-labelledby="progress-laporan-title" class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 id="progress-laporan-title" class="text-base font-black text-slate-900">Alur Tahapan Laporan Akhir PKL</h2>
                <p class="mt-1 text-xs text-slate-500">Progres mengikuti logbook dan penilaian yang tercatat untuk periode Anda.</p>
            </div>

            <button type="button" onclick="window.print()" class="inline-flex items-center justify-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 shadow-sm transition hover:bg-slate-50 lg:self-center"><i class="fa-solid fa-print text-slate-500"></i>Cetak Ringkasan</button>
        </header>

        @if (! $siswa)
            <section class="rounded-3xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Profil siswa belum terhubung ke akun ini. Hubungi admin sekolah agar data dapat ditautkan.</section>
        @else
            <section class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="timeline-title">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-wider text-sky-700"><span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span>Progres PKL</p>
                        <h2 id="timeline-title" class="mt-1 text-base font-extrabold text-slate-900">Tahapan Laporan &amp; Rekapitulasi</h2>
                    </div>
                    @if ($periodePkl)
                        <span class="rounded-full bg-sky-50 px-3 py-1 text-[10px] font-extrabold text-sky-700">TA {{ $periodePkl->tahun_ajaran }}</span>
                    @endif
                </div>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($statusCards as $statusCard)
                        @php
                            $statusTone = match ($statusCard['status']) {
                                'selesai' => ['card' => 'border-emerald-200 bg-emerald-50/60', 'badge' => 'bg-emerald-100 text-emerald-800', 'bar' => 'bg-emerald-500'],
                                'proses' => ['card' => 'border-amber-200 bg-amber-50/60', 'badge' => 'bg-amber-100 text-amber-800', 'bar' => 'bg-amber-500'],
                                default => ['card' => 'border-slate-200 bg-slate-50/80', 'badge' => 'bg-slate-200 text-slate-700', 'bar' => 'bg-slate-400'],
                            };
                            $statusLabel = match ($statusCard['status']) {
                                'selesai' => 'Selesai',
                                'proses' => 'Dalam proses',
                                default => 'Belum dimulai',
                            };
                        @endphp
                        <a href="{{ $statusCard['href'] }}" class="flex min-h-36 flex-col justify-between gap-3 rounded-2xl border p-4 transition hover:-translate-y-0.5 hover:shadow-sm {{ $statusTone['card'] }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/80 text-slate-700"><i class="fa-solid {{ $statusCard['status'] === 'selesai' ? 'fa-circle-check' : ($statusCard['status'] === 'proses' ? 'fa-clock' : 'fa-circle') }} text-sm" aria-hidden="true"></i></span>
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ $statusTone['badge'] }}">{{ $statusLabel }}</span>
                            </div>
                            <div>
                                <h3 class="text-sm font-extrabold text-slate-900">{{ $statusCard['title'] }}</h3>
                                <p class="mt-1 min-h-8 text-xs leading-relaxed text-slate-600">{{ $statusCard['description'] }}</p>
                                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-white/80"><div class="h-full rounded-full {{ $statusTone['bar'] }}" style="width: {{ max(0, min(100, (int) $statusCard['progress'])) }}%"></div></div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>

            @if (! $periodePkl)
                <section class="rounded-3xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Belum ada penempatan yang disetujui. Isi rekap logbook dan nilai akan tersedia setelah penempatan Anda disahkan.</section>
            @else
            <section class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div><p class="flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-wider text-amber-600"><span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>Progres Data PKL</p><h2 class="mt-1 text-base font-extrabold text-slate-900">Status Logbook &amp; Rekap Nilai</h2></div>
                    <span class="rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1 text-[10px] font-bold text-indigo-700"><i class="fa-solid fa-chart-line mr-1"></i>{{ $nilaiDirilis ? 'Nilai sudah dirilis' : 'Menunggu rilis nilai' }}</span>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ([
                        ['title' => 'Logbook Disetujui', 'icon' => 'fa-book-open', 'complete' => $logbooks->total() > 0, 'detail' => $logbooks->total().' catatan'],
                        ['title' => 'Penilaian DUDI', 'icon' => 'fa-industry', 'complete' => $nilaiDirilis && $penilaians->firstWhere('penilai', 'Industri') !== null, 'detail' => $nilaiDirilis ? 'Data penilaian dirilis' : 'Menunggu rilis nilai'],
                        ['title' => 'Penilaian Guru', 'icon' => 'fa-chalkboard-user', 'complete' => $nilaiDirilis && $penilaians->firstWhere('penilai', 'Guru') !== null, 'detail' => $nilaiDirilis ? 'Data penilaian dirilis' : 'Menunggu rilis nilai'],
                        ['title' => 'Rekap Nilai Akhir', 'icon' => 'fa-award', 'complete' => $nilaiDirilis && $nilaiAkhir !== null, 'detail' => $nilaiAkhir !== null ? number_format($nilaiAkhir, 2, ',', '.').' / 100' : 'Belum tersedia'],
                    ] as $stage)
                        <article class="flex min-h-32 flex-col justify-between gap-3 rounded-2xl border p-4 {{ $stage['complete'] ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50/70' }}">
                            <div class="flex items-center justify-between gap-2"><span class="flex h-8 w-8 items-center justify-center rounded-xl {{ $stage['complete'] ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200/70 text-slate-500' }}"><i class="fa-solid {{ $stage['icon'] }} text-xs"></i></span><span class="rounded-full px-2 py-1 text-[9px] font-extrabold {{ $stage['complete'] ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ $stage['complete'] ? 'Tersedia' : 'Menunggu' }}</span></div>
                            <div><h3 class="text-xs font-extrabold text-slate-900">{{ $stage['title'] }}</h3><p class="mt-1 text-[10px] text-slate-500">{{ $stage['detail'] }}</p></div>
                        </article>
                    @endforeach
                </div>
            </section>

            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-extrabold text-emerald-700">Progres {{ $siswa?->nama ?? 'Siswa' }}</span>
        </div>


        <div class="grid items-stretch gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($statusCards as $index => $card)
                @php
                    $cardStyle = match ($card['status']) {
                        'selesai' => ['badge' => 'bg-emerald-100 text-emerald-800', 'label' => $card['status_label'], 'bar' => 'bg-emerald-600'],
                        'proses' => ['badge' => 'bg-amber-100 text-amber-900', 'label' => $card['status_label'], 'bar' => 'bg-amber-600'],
                        default => ['badge' => 'bg-slate-100 text-slate-600', 'label' => $card['status_label'], 'bar' => 'bg-slate-400'],
                    };
                    $cardSurface = match ($index) {
                        0 => 'border-emerald-100 bg-emerald-50/40',
                        1 => 'border-amber-100 bg-amber-50/40',
                        2 => 'border-cyan-100 bg-cyan-50/40',
                        default => 'border-indigo-100 bg-indigo-50/40',
                    };
                @endphp
                @if ($card['href'])
                    <a href="{{ $card['href'] }}" aria-label="{{ $card['title'] }} — {{ $cardStyle['label'] }}. {{ $card['description'] }}" class="group flex min-h-52 flex-col rounded-xl border p-4 transition hover:-translate-y-0.5 hover:shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700 {{ $cardSurface }}">
                @else
                    <article aria-label="{{ $card['title'] }} — {{ $cardStyle['label'] }}. {{ $card['description'] }}" class="flex min-h-52 flex-col rounded-xl border p-4 {{ $cardSurface }}">
                @endif
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
                            <i class="fa-solid {{ $card['icon'] }} text-sm text-slate-700" aria-hidden="true"></i>
                            <span>Tahap {{ sprintf('%02d', $index + 1) }}</span>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-1 text-[10px] font-extrabold {{ $cardStyle['badge'] }}">{{ $cardStyle['label'] }}</span>
                    </div>
                    <h3 class="mt-3 min-h-10 text-sm font-black leading-snug text-slate-900">{{ $card['title'] }}</h3>
                    <p class="mt-2 line-clamp-2 min-h-10 text-sm font-black leading-snug text-slate-900">{{ $card['metric'] }}</p>
                    <p class="line-clamp-2 min-h-9 text-xs leading-relaxed text-slate-500">{{ $card['description'] }}</p>
                    <div class="mt-auto flex items-center gap-2 pt-4">
                        <div class="h-1 flex-1 overflow-hidden rounded-full bg-white/90"><div class="h-full rounded-full {{ $cardStyle['bar'] }} transition-[width]" style="width: {{ $card['progress'] }}%"></div></div>
                        <span class="text-xs font-bold text-slate-500">{{ $card['progress'] }}%</span>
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
                        <h2 class="text-base font-black text-slate-900">Rekapitulasi Kinerja Siswa</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $periodePkl ? 'Periode '.$periodePkl->tahun_ajaran : 'Periode PKL belum tersedia' }}</p>
                    </div>
                    @if ($nilaiFinalTersedia)
                        <span class="rounded-full bg-sky-100 px-2 py-1 text-xs font-extrabold text-sky-800">Nilai Final Tersedia</span>
                    @else
                        <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-extrabold text-amber-900">Menunggu Rilis</span>
                    @endif
                </div>

                <div class="mt-3 rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <div class="flex items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-extrabold uppercase tracking-wide text-slate-500">Nilai akhir berbobot</p>
                            @if ($nilaiFinalTersedia)
                                <p class="mt-1 text-3xl font-black leading-none text-slate-950">{{ number_format($nilaiAkhir, 2, ',', '.') }} <span class="text-xs font-bold text-slate-400">/ 100</span></p>
                            @else
                                <p class="mt-1 text-3xl font-black leading-none text-slate-300">— <span class="text-xs font-bold text-slate-400">/ 100</span></p>
                            @endif
                        </div>
                        <span class="rounded-lg bg-white px-2 py-1 text-xs font-bold text-slate-500">{{ $nilaiAkhir !== null ? 'Nilai PKL' : 'Belum dirilis' }}</span>
                    </div>
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-200"><div class="h-full rounded-full bg-[#0F1E38] transition-[width]" style="width: {{ $nilaiFinalTersedia ? max(0, min(100, $nilaiAkhir)) : 0 }}%"></div></div>
                    <p class="mt-1 text-right text-xs text-slate-400">{{ $nilaiFinalTersedia ? number_format($nilaiAkhir, 2, ',', '.').' / 100 poin' : 'Rincian nilai disembunyikan sampai dirilis admin' }}</p>
                </div>

                <div class="mt-3 grid grid-cols-1 gap-2 min-[400px]:grid-cols-3">
                    @foreach ($scoreCards as $scoreCard)
                        <article class="rounded-xl border border-slate-200 bg-white p-2.5">
                            <p class="text-xs font-bold text-slate-500">{{ $scoreCard['label'] }}</p>
                            @if ($nilaiFinalTersedia)
                                <p class="mt-1 text-lg font-black text-slate-900">{{ $scoreCard['score'] ?? '—' }}<span class="ml-0.5 text-xs font-bold text-slate-400">/100</span></p>
                            @else
                                <p class="mt-1 text-sm font-bold text-slate-400">Menunggu rilis</p>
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

            @endif
        @endif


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

@endsection
