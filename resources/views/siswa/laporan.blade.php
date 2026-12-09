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
@endsection
