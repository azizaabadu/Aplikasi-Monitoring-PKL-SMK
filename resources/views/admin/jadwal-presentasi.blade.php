@extends('layouts.admin')

@section('title', 'Jadwal Presentasi PKL - PKL.ID')

@section('content')
<div class="space-y-5">
    <header>
        <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-sky-700">Laporan &amp; Rekapitulasi</p>
        <h1 class="mt-1 text-2xl font-black tracking-tight text-slate-900">Jadwal Presentasi PKL</h1>
        <p class="mt-1 max-w-3xl text-sm text-slate-600">Atur satu jadwal bersama untuk seluruh siswa pada periode yang sama. Siswa akan melihat pembaruan ini di halaman Laporan &amp; Rekapitulasi.</p>
    </header>

    @if (session('status'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if ($selectedPeriod)
        <section aria-labelledby="bab1-progress-title" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <p class="text-[10px] font-extrabold uppercase tracking-[0.14em] text-cyan-700">Progres Penyusunan</p>
                <h2 id="bab1-progress-title" class="mt-1 text-base font-black text-slate-900">Status mulai Bab I · {{ $selectedPeriod->tahun_ajaran }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Siswa</th>
                            <th class="px-5 py-3">NIS</th>
                            <th class="px-5 py-3">Status Bab I</th>
                            <th class="px-5 py-3">Waktu mulai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($studentPlacements as $studentPlacement)
                            <tr>
                                <td class="px-5 py-3 font-semibold text-slate-800">{{ $studentPlacement->siswa?->nama ?? 'Profil siswa tidak tersedia' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $studentPlacement->siswa?->nis ?? '—' }}</td>
                                <td class="px-5 py-3">
                                    @if ($studentPlacement->bab1_started_at)
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700">Sudah dimulai</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">Belum dimulai</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $studentPlacement->bab1_started_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada siswa dengan penempatan yang disetujui pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="space-y-3">
        <h2 class="text-sm font-extrabold text-slate-800">Jadwal per periode</h2>
        @forelse ($periodes as $periode)
            @php
                $isSubmittedPeriod = (string) old('periode_pkl_id') === (string) $periode->id;
                $presentasiAt = $isSubmittedPeriod
                    ? old('presentasi_at')
                    : $periode->presentasi_at?->format('Y-m-d\TH:i');
                $presentasiLokasi = $isSubmittedPeriod
                    ? old('presentasi_lokasi')
                    : $periode->presentasi_lokasi;
                $catatanPresentasi = $isSubmittedPeriod
                    ? old('catatan_presentasi')
                    : $periode->catatan_presentasi;
            @endphp
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Periode {{ $periode->tahun_ajaran }}</h3>
                        <p class="mt-1 text-xs text-slate-500">{{ $periode->tanggal_mulai->format('d/m/Y') }} – {{ $periode->tanggal_selesai->format('d/m/Y') }}</p>
                    </div>
                    @if ($periode->presentasi_at)
                        <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-extrabold text-emerald-700">Jadwal tersedia</span>
                    @else
                        <span class="rounded-full bg-amber-50 px-3 py-1.5 text-xs font-extrabold text-amber-800">Belum dijadwalkan</span>
                    @endif
                </div>

                <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-3 py-2.5">
                    <p class="text-xs font-semibold text-slate-600">
                        Bab I dimulai oleh <span class="font-extrabold text-slate-900">{{ $periode->bab1_started_count }} dari {{ $periode->penempatan_disetujui_count }}</span> siswa berpenempatan.
                    </p>
                    <a href="{{ route('admin.jadwal-presentasi', ['periode_id' => $periode->id]) }}" class="text-xs font-extrabold text-sky-700 hover:underline">Lihat progres Bab I</a>
                </div>

                <form method="POST" action="{{ route('admin.jadwal-presentasi.update') }}" class="grid gap-4 md:grid-cols-2">
                    @csrf
                    <input type="hidden" name="periode_pkl_id" value="{{ $periode->id }}">
                    <label class="text-xs font-bold text-slate-700">
                        Tanggal dan waktu presentasi
                        <input type="datetime-local" name="presentasi_at" value="{{ $presentasiAt }}" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/15">
                    </label>
                    <label class="text-xs font-bold text-slate-700">
                        Lokasi
                        <input name="presentasi_lokasi" value="{{ $presentasiLokasi }}" maxlength="255" placeholder="Contoh: Aula sekolah" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/15">
                    </label>
                    <label class="text-xs font-bold text-slate-700 md:col-span-2">
                        Catatan untuk siswa
                        <textarea name="catatan_presentasi" rows="2" maxlength="1000" class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/15" placeholder="Opsional">{{ $catatanPresentasi }}</textarea>
                    </label>
                    <div class="flex flex-wrap items-center justify-between gap-3 md:col-span-2">
                        <p class="text-xs text-slate-500">Kosongkan tanggal untuk menghapus jadwal dan menyinkronkan status siswa kembali.</p>
                        <button class="rounded-xl bg-[#13294B] px-4 py-2.5 text-sm font-extrabold text-white transition hover:bg-[#1E3F73]">Simpan jadwal</button>
                    </div>
                </form>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Belum ada periode PKL untuk dijadwalkan.</div>
        @endforelse
    </section>
</div>
@endsection
