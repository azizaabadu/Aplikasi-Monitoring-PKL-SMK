@extends('layouts.student')


@section('title', 'Laporan Akhir & Rekapitulasi PKL - PKL.ID')

@section('content')
<div class="mx-auto max-w-[1600px] space-y-4 text-xs text-slate-800">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="font-semibold text-slate-500">Beranda <span class="px-1">/</span> Laporan &amp; Rekapitulasi PKL</p>
            <h1 class="mt-1 text-xl font-black tracking-tight text-slate-950 sm:text-2xl">Laporan Akhir &amp; Rekapitulasi PKL</h1>
            <p class="mt-1 max-w-3xl text-[11px] leading-relaxed text-slate-500">Pantau pengesahan kegiatan, penilaian pembimbing, dan ketersediaan rekap akhir PKL Anda.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($periodePkl)
                <span class="inline-flex items-center gap-1.5 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-[10px] font-extrabold text-sky-800"><i class="fa-regular fa-calendar" aria-hidden="true"></i> TA {{ $periodePkl->tahun_ajaran }}</span>
            @endif
            <a href="{{ route('siswa.logbook') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[10px] font-bold text-slate-700 shadow-sm transition hover:bg-slate-50"><i class="fa-solid fa-book-open text-sky-700" aria-hidden="true"></i> Buka Logbook</a>
        </div>
    </header>

    @if (! $siswa)
        <div role="alert" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">Profil siswa belum terhubung ke akun ini. Hubungi admin sekolah agar data dapat ditautkan.</div>
    @endif

    <section aria-labelledby="progress-laporan-title" class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 id="progress-laporan-title" class="text-xs font-black text-slate-900">Status Alur Pengesahan Berkas Akhir</h2>
                <p class="mt-1 text-[10px] text-slate-500">Progres diperbarui dari aktivitas dan data yang tercatat di sistem.</p>
            </div>
            <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-[9px] font-extrabold text-indigo-700">4 Tahapan</span>
        </div>

        <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($statusCards as $index => $card)
                @php
                    $cardStyle = match ($card['status']) {
                        'selesai' => ['surface' => 'border-emerald-200 bg-emerald-50/40', 'badge' => 'bg-emerald-100 text-emerald-800', 'icon' => 'fa-circle-check', 'label' => 'Selesai', 'bar' => 'bg-emerald-500'],
                        'proses' => ['surface' => 'border-amber-200 bg-amber-50/50', 'badge' => 'bg-amber-100 text-amber-900', 'icon' => 'fa-clock', 'label' => 'Dalam Proses', 'bar' => 'bg-amber-500'],
                        default => ['surface' => 'border-slate-200 bg-slate-50/70', 'badge' => 'bg-slate-100 text-slate-500', 'icon' => 'fa-circle', 'label' => 'Terjadwal', 'bar' => 'bg-slate-300'],
                    };
                @endphp
                <a href="{{ $card['href'] }}" aria-label="{{ $card['title'] }} — {{ $cardStyle['label'] }}. {{ $card['description'] }}" class="group rounded-xl border p-3 transition hover:-translate-y-0.5 hover:shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-700 {{ $cardStyle['surface'] }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white text-[11px] text-slate-700 shadow-xs"><i class="fa-solid {{ $cardStyle['icon'] }}" aria-hidden="true"></i></span>
                            <h3 class="truncate text-[10px] font-black text-slate-900">{{ $index + 1 }}. {{ $card['title'] }}</h3>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[8px] font-extrabold {{ $cardStyle['badge'] }}">{{ $cardStyle['label'] }}</span>
                    </div>
                    <p class="mt-2 min-h-7 text-[9px] leading-relaxed text-slate-500">{{ $card['description'] }}</p>
                    <div class="mt-2 flex items-center gap-2">
                        <div class="h-1 flex-1 overflow-hidden rounded-full bg-white/90"><div class="h-full rounded-full {{ $cardStyle['bar'] }} transition-[width]" style="width: {{ $card['progress'] }}%"></div></div>
                        <span class="text-[8px] font-bold text-slate-500">{{ $card['progress'] }}%</span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    @if (! $periodePkl)
        <div role="status" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] text-amber-900">Belum ada penempatan yang disetujui. Logbook dan rekap nilai akan tersedia setelah penempatan disahkan.</div>
    @endif

    <div class="grid items-start gap-4 xl:grid-cols-12">
        <div class="space-y-4 xl:col-span-7">
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="flex items-center gap-2 text-xs font-black text-slate-900"><i class="fa-regular fa-file-lines text-sky-700" aria-hidden="true"></i> Berkas Laporan Terdaftar</h2>
                        <p class="mt-1 text-[10px] text-slate-500">Berkas ekspor dibuat dari data PKL yang telah tersimpan dan disahkan.</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[9px] font-bold text-slate-600">{{ ($logbooks->isNotEmpty() ? 1 : 0) + ($nilaiDirilis && $nilaiAkhir !== null ? 1 : 0) }} berkas tersedia</span>
                </div>

                <div class="mt-3 space-y-2">
                    <article class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-rose-100 bg-white text-rose-600"><i class="fa-regular fa-file-lines" aria-hidden="true"></i></span>
                            <div class="min-w-0">
                                <h3 class="truncate text-[10px] font-extrabold text-slate-800">Rekap Logbook PKL</h3>
                                <p class="mt-0.5 text-[9px] text-slate-500">{{ $periodePkl?->tahun_ajaran ?? 'Periode belum tersedia' }} · {{ $logbooks->count() }} logbook disetujui</p>
                            </div>
                        </div>
                        @if ($logbooks->isNotEmpty())
                            <span class="rounded-full bg-emerald-100 px-2 py-1 text-[8px] font-extrabold text-emerald-800"><i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i>Terverifikasi</span>
                        @else
                            <span class="rounded-full bg-slate-200 px-2 py-1 text-[8px] font-extrabold text-slate-600">Belum tersedia</span>
                        @endif
                    </article>

                    <article class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-sky-100 bg-white text-sky-700"><i class="fa-solid fa-award" aria-hidden="true"></i></span>
                            <div class="min-w-0">
                                <h3 class="truncate text-[10px] font-extrabold text-slate-800">Unduhan Rekap Nilai (CSV)</h3>
                                <p class="mt-0.5 text-[9px] text-slate-500">{{ $nilaiDirilis && $nilaiAkhir !== null ? 'File rekap nilai final tersedia' : 'File tersedia setelah nilai dirilis admin' }}</p>
                            </div>
                        </div>
                        @if ($nilaiDirilis && $nilaiAkhir !== null)
                            <span class="rounded-full bg-emerald-100 px-2 py-1 text-[8px] font-extrabold text-emerald-800"><i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i>Siap diunduh</span>
                        @else
                            <span class="rounded-full bg-amber-100 px-2 py-1 text-[8px] font-extrabold text-amber-900"><i class="fa-regular fa-clock mr-1" aria-hidden="true"></i>Menunggu</span>
                        @endif
                    </article>
                </div>

                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    @if ($logbooks->isNotEmpty())
                        <a href="{{ route('siswa.laporan.logbook') }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[9px] font-bold text-slate-700 transition hover:bg-slate-50"><i class="fa-solid fa-download" aria-hidden="true"></i> Unduh Logbook CSV</a>
                    @else
                        <span class="inline-flex min-h-9 cursor-not-allowed items-center justify-center gap-1.5 rounded-lg border border-slate-100 bg-slate-100 px-3 py-2 text-[9px] font-bold text-slate-400"><i class="fa-solid fa-download" aria-hidden="true"></i> Logbook belum tersedia</span>
                    @endif
                    @if ($nilaiDirilis && $nilaiAkhir !== null)
                        <a href="{{ route('siswa.laporan.nilai') }}" class="inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg bg-[#0F1E38] px-3 py-2 text-[9px] font-bold text-white transition hover:bg-[#1E3A6D]"><i class="fa-solid fa-file-csv" aria-hidden="true"></i> Unduh Rekap Nilai</a>
                    @else
                        <span class="inline-flex min-h-9 cursor-not-allowed items-center justify-center gap-1.5 rounded-lg bg-slate-100 px-3 py-2 text-[9px] font-bold text-slate-400"><i class="fa-solid fa-file-csv" aria-hidden="true"></i> Nilai menunggu rilis</span>
                    @endif
                </div>

                <div class="mt-3 rounded-xl border border-slate-200 bg-white p-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-[9px] font-extrabold text-slate-700"><i class="fa-solid fa-comment-dots mr-1 text-indigo-600" aria-hidden="true"></i> Catatan Terakhir Pembimbing</h3>
                        @if ($latestSupervisorNote)
                            <span class="text-[8px] text-slate-400">{{ $latestSupervisorNote->tanggal?->translatedFormat('d M Y') }}</span>
                        @endif
                    </div>
                    <p class="mt-1 text-[9px] leading-relaxed text-slate-600">{{ $latestSupervisorNote?->catatan_pembimbing ?? 'Belum ada catatan pembimbing pada logbook yang disetujui.' }}</p>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-xs font-black text-slate-900">Kelengkapan Pendukung Wajib</h2>
                        <p class="mt-1 text-[10px] text-slate-500">Daftar ini mengikuti kelengkapan proses PKL Anda.</p>
                    </div>
                    <span class="text-[9px] font-bold text-emerald-700">{{ $logbooks->isNotEmpty() ? 'Logbook tersedia' : 'Belum ada berkas lengkap' }}</span>
                </div>
                <div class="mt-2 divide-y divide-slate-100">
                    @foreach ($requirements as $requirement)
                        <a href="{{ $requirement['href'] }}" class="flex items-center gap-3 py-2.5 transition hover:bg-slate-50">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-50 text-[10px] text-sky-700"><i class="fa-solid {{ $requirement['icon'] }}" aria-hidden="true"></i></span>
                            <span class="min-w-0 flex-1"><span class="block text-[9px] font-extrabold text-slate-700">{{ $requirement['title'] }}</span><span class="mt-0.5 block text-[8px] text-slate-400">{{ $requirement['detail'] }}</span></span>
                            <span class="shrink-0 text-[8px] font-extrabold {{ $requirement['tone'] }}">{{ $requirement['status'] }}</span>
                            <i class="fa-solid fa-chevron-right text-[8px] text-slate-400" aria-hidden="true"></i>
                        </a>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="space-y-4 xl:col-span-5">
            <section id="rekap-nilai" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-xs font-black text-slate-900">Rekapitulasi Kinerja Siswa</h2>
                        <p class="mt-1 text-[9px] text-slate-500">{{ $periodePkl ? 'Periode '.$periodePkl->tahun_ajaran : 'Periode PKL belum tersedia' }}</p>
                    </div>
                    @if ($nilaiDirilis && $nilaiAkhir !== null)
                        <span class="rounded-full bg-sky-100 px-2 py-1 text-[8px] font-extrabold text-sky-800">Nilai Final Tersedia</span>
                    @else
                        <span class="rounded-full bg-amber-100 px-2 py-1 text-[8px] font-extrabold text-amber-900">Menunggu Rilis</span>
                    @endif
                </div>

                <div class="mt-3 rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <div class="flex items-end justify-between gap-3">
                        <div>
                            <p class="text-[8px] font-extrabold uppercase tracking-wide text-slate-500">Nilai akhir berbobot</p>
                            @if ($nilaiDirilis && $nilaiAkhir !== null)
                                <p class="mt-1 text-3xl font-black leading-none text-slate-950">{{ number_format($nilaiAkhir, 2, ',', '.') }} <span class="text-[10px] font-bold text-slate-400">/ 100</span></p>
                            @else
                                <p class="mt-1 text-3xl font-black leading-none text-slate-300">— <span class="text-[10px] font-bold text-slate-400">/ 100</span></p>
                            @endif
                        </div>
                        <span class="rounded-lg bg-white px-2 py-1 text-[8px] font-bold text-slate-500">{{ $nilaiAkhir !== null ? 'Nilai PKL' : 'Belum dirilis' }}</span>
                    </div>
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-200"><div class="h-full rounded-full bg-[#0F1E38] transition-[width]" style="width: {{ $nilaiDirilis && $nilaiAkhir !== null ? max(0, min(100, $nilaiAkhir)) : 0 }}%"></div></div>
                    <p class="mt-1 text-right text-[8px] text-slate-400">{{ $nilaiDirilis && $nilaiAkhir !== null ? number_format($nilaiAkhir, 2, ',', '.').' / 100 poin' : 'Rincian nilai disembunyikan sampai dirilis admin' }}</p>
                </div>

                <div class="mt-3 grid grid-cols-3 gap-2">
                    @foreach ($scoreCards as $scoreCard)
                        <article class="rounded-xl border border-slate-200 bg-white p-2.5">
                            <p class="text-[8px] font-bold text-slate-500">{{ $scoreCard['label'] }}</p>
                            @if ($nilaiDirilis)
                                <p class="mt-1 text-lg font-black text-slate-900">{{ $scoreCard['score'] ?? '—' }}<span class="ml-0.5 text-[8px] font-bold text-slate-400">/100</span></p>
                            @else
                                <p class="mt-1 text-[9px] font-bold text-slate-400">Menunggu rilis</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>

            <section class="rounded-2xl bg-gradient-to-br from-[#10264A] to-[#17446C] p-4 text-white shadow-sm sm:p-5">
                <div class="flex items-center gap-2"><span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white/10 text-sky-200"><i class="fa-solid fa-box-archive" aria-hidden="true"></i></span><h2 class="text-[10px] font-black">Bundling Berkas Cetak</h2></div>
                <p class="mt-2 text-[9px] leading-relaxed text-sky-100">Cetak atau simpan halaman ringkasan dan nilai yang telah dirilis sebagai PDF melalui dialog cetak browser.</p>
                <button type="button" onclick="window.print()" class="mt-3 inline-flex min-h-9 w-full items-center justify-center gap-2 rounded-lg bg-white px-3 py-2 text-[9px] font-extrabold text-[#10264A] transition hover:bg-sky-50"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i> Cetak / Simpan Laporan sebagai PDF</button>
                <p class="mt-2 text-center text-[8px] text-sky-200">Nilai yang belum dirilis tetap tidak ditampilkan.</p>
            </section>

        </div>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
            <div><h2 class="text-xs font-black text-slate-900">Riwayat Logbook &amp; Progres Pengesahan</h2><p class="mt-1 text-[9px] text-slate-500">Aktivitas logbook terbaru pada periode PKL yang dipilih.</p></div>
            <span class="text-[8px] font-semibold text-slate-400">{{ $recentLogbooks->count() }} aktivitas terakhir</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left">
                <thead class="bg-slate-50 text-[8px] font-extrabold uppercase tracking-wide text-slate-400"><tr><th class="px-4 py-2.5">Tanggal</th><th class="px-4 py-2.5">Kegiatan / Berkas</th><th class="px-4 py-2.5">Status Terkini</th><th class="px-4 py-2.5">Dokumentasi</th><th class="px-4 py-2.5 text-right">Tindakan</th></tr></thead>
                <tbody class="divide-y divide-slate-100 text-[9px]">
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
                            <td class="max-w-[32rem] px-4 py-2.5"><p class="truncate font-bold text-slate-800">{{ $logbook->kegiatan }}</p><p class="mt-0.5 text-[8px] text-slate-400">{{ $periodePkl?->tahun_ajaran ?? 'Periode tidak tersedia' }}</p></td>
                            <td class="px-4 py-2.5"><span class="rounded-full px-2 py-1 text-[8px] font-extrabold {{ $logbookStatusStyle }}">{{ $logbookStatus }}</span></td>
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

@section('title', 'Laporan Akhir & Rekapitulasi PKL — PKL.ID')

@section('content')
    <div class="space-y-5">
        <header class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <div class="space-y-1.5">
                <div class="flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                    <a href="{{ route('siswa.dashboard') }}" class="hover:text-slate-600"><i class="fa-solid fa-house mr-1"></i>Beranda</a><span>/</span><span class="text-slate-700">Laporan &amp; Rekapitulasi</span>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Laporan Akhir &amp; Rekapitulasi PKL</h1>
                    @if ($periodePkl)<span class="rounded-full bg-sky-100 px-3 py-1 text-[11px] font-extrabold text-sky-700">TA {{ $periodePkl->tahun_ajaran }}</span>@endif
                </div>
                <p class="max-w-2xl text-xs text-slate-500">Ringkasan logbook yang disetujui, progres pengesahan nilai, serta unduhan rekap data PKL Anda.</p>
            </div>
            <button type="button" onclick="window.print()" class="inline-flex items-center justify-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 shadow-sm transition hover:bg-slate-50 lg:self-center"><i class="fa-solid fa-print text-slate-500"></i>Cetak Ringkasan</button>
        </header>

        @if (! $siswa)
            <section class="rounded-3xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Profil siswa belum terhubung ke akun ini. Hubungi admin sekolah agar data dapat ditautkan.</section>
        @elseif (! $periodePkl)
            <section class="rounded-3xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Belum ada penempatan yang disetujui. Laporan dan rekap nilai akan tersedia setelah penempatan Anda disahkan.</section>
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

            <div class="grid grid-cols-1 gap-4 xl:grid-cols-12">
                <div class="space-y-4 xl:col-span-7">
                    <section class="space-y-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div><h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><i class="fa-regular fa-folder-open text-sky-700"></i>Arsip Logbook Terdaftar</h2><p class="mt-1 text-[11px] text-slate-500">Logbook yang sudah disetujui pembimbing pada periode ini.</p></div>
                            <span class="rounded-full bg-sky-50 px-3 py-1 text-[10px] font-extrabold text-sky-700">{{ $logbooks->total() }} Catatan</span>
                        </div>
                        <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-center gap-3"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600"><i class="fa-solid fa-file-pdf"></i></span><div class="min-w-0"><h3 class="truncate text-xs font-extrabold text-slate-900">Arsip Logbook PKL {{ $siswa->nama }}</h3><p class="mt-1 text-[10px] text-slate-500">{{ $periodePkl->tahun_ajaran }} · Hanya data yang telah disetujui</p></div></div>
                            @if ($logbooks->total() > 0)<a href="{{ route('siswa.laporan.logbook') }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-[#0F2442] px-4 py-2.5 text-[11px] font-bold text-white transition hover:bg-[#193763]"><i class="fa-solid fa-download text-sky-300"></i>Unduh CSV</a>@else<button type="button" disabled class="cursor-not-allowed rounded-xl bg-slate-200 px-4 py-2.5 text-[11px] font-bold text-slate-500">Belum Ada Data</button>@endif
                        </div>
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-4">
                            <div class="flex items-start gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><i class="fa-solid fa-circle-info text-xs"></i></span><div><h3 class="text-[11px] font-extrabold text-slate-800">Informasi Arsip</h3><p class="mt-1 text-[10px] leading-relaxed text-slate-500">Data unduhan disusun dari uraian kegiatan, hasil, kendala, dan catatan pembimbing. Isi rekap akan mengikuti logbook yang disetujui selama periode PKL.</p></div></div>
                        </div>
                    </section>

                    <section class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2"><div><h2 class="text-base font-extrabold text-slate-900">Rincian Penilaian</h2><p class="mt-1 text-[11px] text-slate-500">Komponen nilai setelah sekolah merilis hasil periode.</p></div><span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-500">{{ $nilaiDirilis ? $penilaians->count().' Penilai' : 'Belum Dirilis' }}</span></div>
                        @if ($nilaiDirilis)
                            <div class="space-y-2.5">
                                @forelse ($penilaians as $penilaian)
                                    <article class="flex flex-col justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-3 sm:flex-row sm:items-center"><div class="flex min-w-0 items-center gap-3"><span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700"><i class="fa-solid {{ $penilaian->penilai === 'Industri' ? 'fa-industry' : 'fa-chalkboard-user' }} text-xs"></i></span><div class="min-w-0"><h3 class="truncate text-xs font-extrabold text-slate-900">Pembimbing {{ $penilaian->penilai === 'Industri' ? 'DUDI' : 'Sekolah' }}</h3><p class="mt-1 text-[10px] text-slate-500">Teknis {{ $penilaian->nilai_teknis }} · Nonteknis {{ $penilaian->nilai_non_teknis }}</p></div></div><span class="shrink-0 rounded-lg bg-emerald-50 px-2.5 py-1 text-[10px] font-extrabold text-emerald-700">Terkirim</span></article>
                                @empty
                                    <p class="rounded-xl border border-dashed border-slate-300 p-5 text-center text-xs text-slate-500">Belum ada rincian penilaian untuk periode ini.</p>
                                @endforelse
                            </div>
                        @else
                            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs leading-relaxed text-amber-800"><i class="fa-regular fa-clock mr-1.5"></i>Nilai belum dirilis oleh sekolah. Rincian nilai pembimbing akan muncul setelah rilis resmi.</div>
                        @endif
                    </section>

                    <section class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
                        <div class="flex min-w-0 items-center gap-3"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700"><i class="fa-regular fa-building"></i></span><div class="min-w-0"><p class="text-[9px] font-extrabold uppercase tracking-wider text-slate-400">Mitra Industri</p><p class="mt-0.5 truncate text-xs font-extrabold text-slate-900">{{ $penempatan->dudi?->nama_dudi ?? 'Mitra tidak tersedia' }}</p><p class="mt-0.5 truncate text-[10px] text-slate-500">{{ $siswa->jurusan }} · {{ $periodePkl->tahun_ajaran }}</p></div></div><i class="fa-solid fa-circle-check shrink-0 text-emerald-500"></i>
                    </section>
                </div>

                <aside class="space-y-4 xl:col-span-5">
                    <section class="space-y-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                        <div class="flex items-center justify-between gap-2"><h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900"><i class="fa-solid fa-chart-simple text-slate-700"></i>Rekapitulasi Kinerja</h2><span class="rounded-lg bg-slate-100 px-2.5 py-1 text-[9px] font-bold text-slate-500">Periode Aktif</span></div>
                        <div class="space-y-2 rounded-2xl border border-slate-100 bg-slate-50/90 p-4">
                            <div class="flex items-start justify-between gap-2"><div><p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Logbook Disetujui</p><p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $logbooks->total() }} <span class="text-xs font-semibold text-slate-400">catatan</span></p></div><span class="rounded-xl bg-sky-100 px-2.5 py-1 text-[10px] font-extrabold text-sky-700">Terverifikasi</span></div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-200"><div class="h-full rounded-full bg-[#172B4D]" style="width: {{ $logbooks->total() > 0 ? '100%' : '0%' }}"></div></div>
                            <p class="text-[10px] text-slate-500">Jumlah catatan yang sudah mendapat persetujuan pembimbing.</p>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="space-y-2 rounded-2xl border border-slate-100 bg-slate-50/80 p-4 text-[10px]"><div class="flex items-center justify-between font-extrabold uppercase text-slate-400"><span>Penilaian</span><i class="fa-solid fa-award text-emerald-500"></i></div><p class="text-2xl font-extrabold text-slate-900">{{ $nilaiDirilis ? $penilaians->count() : '—' }}</p><p class="text-slate-500">Penilaian pembimbing dirilis</p><div class="space-y-1 border-t border-slate-200/70 pt-2"><div class="flex justify-between"><span class="text-slate-500">DUDI</span><span class="font-bold text-slate-700">{{ $nilaiDirilis && $penilaians->firstWhere('penilai', 'Industri') ? 'Tersedia' : 'Menunggu' }}</span></div><div class="flex justify-between"><span class="text-slate-500">Guru</span><span class="font-bold text-slate-700">{{ $nilaiDirilis && $penilaians->firstWhere('penilai', 'Guru') ? 'Tersedia' : 'Menunggu' }}</span></div></div></div>
                            <div class="space-y-2 rounded-2xl border border-slate-100 bg-slate-50/80 p-4 text-[10px]"><div class="flex items-center justify-between font-extrabold uppercase text-slate-400"><span>Nilai Akhir</span><i class="fa-solid fa-chart-line text-indigo-500"></i></div><p class="text-2xl font-extrabold text-slate-900">{{ $nilaiDirilis && $nilaiAkhir !== null ? number_format($nilaiAkhir, 2, ',', '.') : '—' }}</p><p class="text-slate-500">Skor resmi periode PKL</p><div class="border-t border-slate-200/70 pt-2 text-slate-500">{{ $nilaiDirilis ? 'Dihitung dari komponen nilai pembimbing.' : 'Menunggu rilis resmi dari sekolah.' }}</div></div>
                        </div>
                    </section>

                    <section class="space-y-3 rounded-2xl bg-gradient-to-br from-[#0F2442] to-[#1A3B68] p-5 text-white shadow-md">
                        <div class="flex items-center gap-2"><i class="fa-solid fa-file-csv text-sky-200"></i><h2 class="text-sm font-extrabold">Unduh Rekap Nilai</h2></div>
                        <p class="text-[10px] leading-relaxed text-sky-100">Simpan rekap nilai resmi yang telah diterbitkan untuk dokumentasi PKL Anda.</p>
                        @if ($nilaiDirilis && $nilaiAkhir !== null)<a href="{{ route('siswa.laporan.nilai') }}" class="flex items-center justify-center gap-2 rounded-xl bg-sky-100 px-4 py-2.5 text-[10px] font-extrabold text-[#0F2442] transition hover:bg-white"><i class="fa-solid fa-download"></i>Unduh Nilai (CSV)</a>@else<button type="button" disabled class="flex w-full cursor-not-allowed items-center justify-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-[10px] font-bold text-white/60"><i class="fa-solid fa-lock"></i>Menunggu Rilis Nilai</button>@endif
                    </section>

                </aside>
            </div>

            <section class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 p-5"><div><h2 class="text-base font-extrabold text-slate-900">Riwayat Logbook Disetujui</h2><p class="mt-1 text-[11px] text-slate-500">Daftar kegiatan yang tercatat dan disahkan selama periode PKL.</p></div><span class="text-[10px] font-bold text-slate-500">{{ $logbooks->total() }} Catatan Tersimpan</span></div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] border-collapse text-left">
                        <thead><tr class="border-y border-slate-100 bg-slate-50 text-[10px] font-extrabold uppercase tracking-wider text-slate-500"><th class="px-5 py-3">Tanggal &amp; Waktu</th><th class="px-5 py-3">Uraian Kegiatan Teknis</th><th class="px-5 py-3">Hasil Kegiatan</th><th class="px-5 py-3">Catatan Pembimbing</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse ($logbooks as $logbook)
                                <tr class="align-top transition hover:bg-slate-50/70"><td class="whitespace-nowrap px-5 py-4 font-extrabold text-slate-900">{{ $logbook->tanggal?->translatedFormat('d M Y') ?? '—' }}<span class="mt-1 block font-normal text-slate-500">{{ $logbook->jam_mulai ?: '—' }}{{ $logbook->jam_selesai ? '–'.$logbook->jam_selesai : '' }}</span></td><td class="min-w-56 px-5 py-4 leading-relaxed text-slate-700">{{ $logbook->kegiatan }}</td><td class="min-w-40 px-5 py-4 leading-relaxed text-slate-600">{{ $logbook->hasil ?: '—' }}</td><td class="min-w-48 px-5 py-4 leading-relaxed text-slate-600">{{ $logbook->catatan_pembimbing ?: '—' }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-10 text-center text-xs text-slate-500">Belum ada logbook yang disetujui pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($logbooks->hasPages())
                    <div class="border-t border-slate-100 p-4">{{ $logbooks->links('shared.partials.numbered-pagination') }}</div>
                @endif
            </section>
        @endif
    </div>

@endsection
