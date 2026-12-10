@extends('layouts.orangtua')

@section('title', 'Logbook Ananda - Portal Orang Tua')

@section('content')
<div class="space-y-4">
    @forelse ($anakAnak as $anak)
        @php
            $siswa = $anak['student'];
        @endphp

        <section class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-slate-500">
                    <a href="{{ route('orangtua.dashboard') }}" class="hover:text-sky-700">Beranda</a>
                    <span class="px-1">/</span> Catatan kegiatan
                </p>
                <h1 class="mt-1 text-xl font-black text-slate-950 sm:text-2xl">Catatan kegiatan {{ $siswa->nama }}</h1>
                <p class="mt-1 text-sm text-slate-600">Periode {{ $periodeAktif?->tahun_ajaran ?? 'belum tersedia' }} · draf dan catatan internal pembimbing tidak ditampilkan.</p>
            </div>
            <button type="button" onclick="window.print()" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                <i class="fa-solid fa-print" aria-hidden="true"></i> Cetak halaman
            </button>
        </section>

        <section aria-label="Ringkasan logbook" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Catatan terkirim</p>
                <p class="mt-2 text-2xl font-black text-slate-950">{{ $anak['journal_count'] }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Disetujui</p>
                <p class="mt-2 text-2xl font-black text-emerald-700">{{ $anak['approved_journal_count'] }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Menunggu pengesahan</p>
                <p class="mt-2 text-2xl font-black text-amber-700">{{ $anak['pending_journal_count'] }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Perlu revisi</p>
                <p class="mt-2 text-2xl font-black text-orange-700">{{ $anak['revision_journal_count'] }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold text-slate-600">Persentase disetujui</p>
                <p class="mt-2 text-2xl font-black text-slate-950">{{ $anak['approved_journal_rate'] }}%</p>
                <p class="mt-1 text-[11px] text-slate-500">dari catatan terkirim pada periode ini</p>
            </article>
        </section>

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="space-y-4 lg:col-span-2">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-950">Catatan kegiatan ananda</h2>
                    <p class="mt-1 text-sm text-slate-600">Catatan terkirim dapat menunggu pengesahan, disahkan, atau perlu revisi. Draf dan catatan internal pembimbing tidak ditampilkan.</p>
                </div>
                @forelse ($anak['recent_journals'] as $journal)
                    @php
                        $statusClass = match ($journal->status) {
                            'Disetujui' => 'bg-emerald-50 text-emerald-800',
                            'Pending' => 'bg-amber-50 text-amber-800',
                            'Ditolak' => 'bg-orange-50 text-orange-800',
                            default => 'bg-slate-100 text-slate-700',
                        };
                        $statusLabel = match ($journal->status) {
                            'Disetujui' => 'Disahkan',
                            'Pending' => 'Menunggu pengesahan',
                            'Ditolak' => 'Perlu revisi',
                            default => $journal->status,
                        };
                    @endphp
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                            <div>
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $statusClass }}">{{ $statusLabel }}</span>
                                <time class="ml-2 text-xs font-semibold text-slate-700">{{ $journal->tanggal->translatedFormat('l, d M Y') }}</time>
                            </div>
                            @if ($journal->jam_mulai || $journal->jam_selesai)
                                <p class="text-[11px] text-slate-600">
                                    {{ $journal->jam_mulai ? substr($journal->jam_mulai, 0, 5) : '—' }}
                                    – {{ $journal->jam_selesai ? substr($journal->jam_selesai, 0, 5) : '—' }}
                                </p>
                            @endif
                        </div>
                        <h3 class="mt-4 text-sm font-bold text-slate-950">{{ $journal->kegiatan }}</h3>
                        @if ($journal->hasil)
                            <p class="mt-2 text-xs leading-relaxed text-slate-700"><span class="font-semibold">Hasil:</span> {{ $journal->hasil }}</p>
                        @endif
                        @if ($journal->kendala)
                            <p class="mt-2 text-xs leading-relaxed text-slate-700"><span class="font-semibold">Kendala:</span> {{ $journal->kendala }}</p>
                        @endif
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
                        <p class="text-sm font-bold text-slate-800">Belum ada catatan kegiatan terkirim pada periode ini.</p>
                    </div>
                @endforelse
            </section>

            <aside class="space-y-4">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-extrabold text-slate-950">Pembimbing dan mitra</h2>
                    <dl class="mt-4 space-y-3 text-xs">
                        <div>
                            <dt class="text-slate-500">Guru pembimbing</dt>
                            <dd class="mt-1 font-semibold text-slate-900">{{ $anak['teacher']?->name ?? 'Belum ditetapkan' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Mitra penempatan disetujui</dt>
                            <dd class="mt-1 font-semibold text-slate-900">{{ $anak['dudi']?->nama_dudi ?? 'Belum ditetapkan' }}</dd>
                        </div>
                    </dl>
                </section>
                <section class="rounded-2xl border border-sky-200 bg-sky-50 p-5">
                    <h2 class="text-xs font-extrabold text-sky-950">Informasi privasi</h2>
                    <p class="mt-2 text-xs leading-relaxed text-sky-900">Draf hanya terlihat oleh siswa. Catatan pembimbing tidak ditampilkan. Kegiatan, hasil, dan kendala dari logbook terkirim dapat dilihat orang tua.</p>
                </section>
            </aside>
        </div>
    @empty
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-8 text-center">
            <h1 class="text-base font-extrabold text-slate-950">Data ananda belum terhubung</h1>
            <p class="mt-2 text-xs text-slate-700">Hubungi administrator sekolah agar akun orang tua dihubungkan dengan profil siswa.</p>
        </section>
    @endforelse
</div>
@endsection
