@extends('layouts.kepsek')

@section('title', 'Dashboard Eksekutif - Portal Kepala Sekolah')

@section('content')
@php
    $kuotaTerisi = $kuotaTerisi ?? $penempatanDisetujui;
    $persenKuota = ($totalKuotaDudi ?? 0) > 0 ? min(100, round(($kuotaTerisi / $totalKuotaDudi) * 100)) : 0;

    $kepatuhanLogbookPersen = $kepatuhanLogbookPersen ?? 0;
    $pelanggaranBaruCount = $pelanggaranBaruCount ?? 0;
    $pelanggaranRingan = $pelanggaranRingan ?? 0;
    $pelanggaranSedang = $pelanggaranSedang ?? 0;
    $pelanggaranBerat = $pelanggaranBerat ?? 0;
    $totalPelanggaran = $pelanggaranRingan + $pelanggaranSedang + $pelanggaranBerat;
    $totalPerluPerhatian = ($kendalaToday->count() ?? 0) + $pelanggaranBaruCount;

    $siswaPerluPerhatian = $siswaPerluPerhatian ?? collect();
@endphp

<div class="mx-auto w-full max-w-[1600px] space-y-5 text-xs sm:text-sm">

    <!-- 1. HEADER PUTIH BERSIH (Sederhana & Serasi) -->
    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-md bg-sky-50 px-2.5 py-1 text-[11px] font-bold text-sky-700">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    Panel Pimpinan Satuan Pendidikan
                </span>
                <span class="inline-flex items-center rounded-md bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                    Periode {{ $periodeAktif->tahun_ajaran ?? config('app.academic_year') }}
                </span>
            </div>
            <h1 class="text-lg font-black tracking-tight text-slate-900 sm:text-2xl">
                Selamat Datang, {{ auth()->user()->name ?? 'Bapak Kepala Sekolah' }}
            </h1>
            <p class="text-xs text-slate-500">
                Ringkasan pemantauan PKL seluruh kompetensi keahlian SMKN 1 Batam.
            </p>
        </div>

        <a href="{{ route('kepsek.penempatan') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0F1E38] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#1A335E] shrink-0">
            <i class="fa-solid fa-stamp text-sky-400" aria-hidden="true"></i>
            <span>Pengesahan Penempatan (T6)</span>
        </a>
    </div>

    @if (session('status'))
        <div role="status" class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">
            <i class="fa-solid fa-circle-check text-sm text-emerald-600" aria-hidden="true"></i>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($penempatanMenunggu > 0)
        <div class="flex flex-col justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50/80 p-4 text-amber-950 sm:flex-row sm:items-center">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-triangle-exclamation text-base text-amber-600 shrink-0" aria-hidden="true"></i>
                <p class="text-xs font-semibold">
                    <strong>{{ $penempatanMenunggu }} penempatan</strong> menunggu pengesahan Anda agar tampil ke siswa dan orang tua.
                </p>
            </div>
            <a href="{{ route('kepsek.penempatan') }}" class="rounded-xl bg-amber-600 px-3.5 py-2 text-center text-xs font-bold text-white transition hover:bg-amber-700 shrink-0">
                Sahkan Sekarang &rsaquo;
            </a>
        </div>
    @endif

    <!-- 2. 4 KARTU RINGKASAN UTAMA -->
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase text-slate-400">
                <span>Total Siswa PKL</span>
                <i class="fa-solid fa-users text-sky-600" aria-hidden="true"></i>
            </div>
            <p class="mt-2 text-2xl font-black text-slate-900">{{ $totalSiswa }}</p>
            <p class="mt-1 text-[11px] text-slate-500">Resmi: <strong>{{ $penempatanDisetujui }}</strong> · Kepatuhan logbook: <strong>{{ $kepatuhanLogbookPersen }}%</strong></p>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase text-slate-400">
                <span>Kuota Mitra Terisi</span>
                <i class="fa-solid fa-building text-indigo-600" aria-hidden="true"></i>
            </div>
            <p class="mt-2 text-2xl font-black text-slate-900">
                {{ $kuotaTerisi }} <span class="text-sm font-bold text-slate-400">/ {{ $totalKuotaDudi }}</span>
            </p>
            <p class="mt-1 text-[11px] text-slate-500">{{ $persenKuota }}% dari {{ $totalDudi }} mitra aktif</p>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase text-slate-400">
                <span>Hadir Hari Ini</span>
                <i class="fa-solid fa-calendar-check text-emerald-600" aria-hidden="true"></i>
            </div>
            <p class="mt-2 text-2xl font-black text-emerald-700">{{ $hadirToday }}</p>
            <p class="mt-1 text-[11px] text-slate-500">Izin: {{ $izinToday }} · Sakit: {{ $sakitToday }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase text-slate-400">
                <span>Perlu Perhatian</span>
                <i class="fa-solid fa-triangle-exclamation text-rose-600" aria-hidden="true"></i>
            </div>
            <p class="mt-2 text-2xl font-black {{ $totalPerluPerhatian > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                {{ $totalPerluPerhatian }}
            </p>
            <p class="mt-1 text-[11px] text-slate-500">Kendala: {{ $kendalaToday->count() }} · Pelanggaran baru: {{ $pelanggaranBaruCount }}</p>
        </div>
    </div>

    <!-- 3. KETERCAPAIAN PER JURUSAN & RINGKASAN KONDISI / PELANGGARAN -->
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <section class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6 lg:col-span-7">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-xs font-extrabold text-slate-900 sm:text-sm">Ketercapaian Penempatan per Jurusan</h2>
                <span class="text-[11px] font-bold text-slate-400">TARGET 100%</span>
            </div>

            <div class="space-y-4">
                @forelse ($rekapJurusan as $jur)
                    @php
                        $persen = min(100, max(0, (int) ($jur['persen'] ?? 0)));
                        $widthClass = match (true) {
                            $persen >= 100 => 'w-full',
                            $persen >= 75 => 'w-3/4',
                            $persen >= 50 => 'w-1/2',
                            $persen >= 25 => 'w-1/4',
                            $persen > 0 => 'w-1/12',
                            default => 'w-0',
                        };
                    @endphp
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-800">{{ $jur['nama'] }}</span>
                            <span class="font-bold text-slate-600">{{ $jur['ditempatkan'] }} / {{ $jur['total_siswa'] }} Siswa ({{ $persen }}%)</span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-[#0F1E38] {{ $widthClass }}"></div>
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-slate-400">Belum ada data jurusan pada periode ini.</p>
                @endforelse
            </div>
        </section>

        <section class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6 lg:col-span-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-xs font-extrabold text-slate-900 sm:text-sm">Pelanggaran &amp; Perhatian Khusus</h2>
                <span class="text-[11px] text-slate-400">Total: {{ $totalPelanggaran }}</span>
            </div>

            <div class="grid grid-cols-3 gap-2.5 text-center">
                <div class="rounded-xl bg-amber-50/80 p-2.5">
                    <span class="block text-[10px] font-bold uppercase text-amber-800">Ringan</span>
                    <span class="mt-0.5 block text-lg font-black text-amber-900">{{ $pelanggaranRingan }}</span>
                </div>
                <div class="rounded-xl bg-orange-50/80 p-2.5">
                    <span class="block text-[10px] font-bold uppercase text-orange-800">Sedang</span>
                    <span class="mt-0.5 block text-lg font-black text-orange-900">{{ $pelanggaranSedang }}</span>
                </div>
                <div class="rounded-xl bg-rose-50/80 p-2.5">
                    <span class="block text-[10px] font-bold uppercase text-rose-800">Berat</span>
                    <span class="mt-0.5 block text-lg font-black text-rose-900">{{ $pelanggaranBerat }}</span>
                </div>
            </div>

            <div class="space-y-2 border-t border-slate-100 pt-3">
                <span class="block text-xs font-bold text-slate-700">Siswa Butuh Perhatian Khusus</span>

                @if ($siswaPerluPerhatian->isNotEmpty())
                    @foreach ($siswaPerluPerhatian->take(3) as $item)
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-slate-50/70 px-3 py-2 text-xs">
                            <div class="min-w-0">
                                <p class="truncate font-bold text-slate-900">{{ $item['nama'] ?? 'Siswa' }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ $item['catatan'] ?? '-' }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-rose-100 px-2.5 py-0.5 text-[10px] font-bold text-rose-800">
                                {{ $item['label'] ?? 'Perlu Cek' }}
                            </span>
                        </div>
                    @endforeach
                @elseif ($kendalaToday->isNotEmpty())
                    @foreach ($kendalaToday->take(3) as $absen)
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-slate-50/70 px-3 py-2 text-xs">
                            <div class="min-w-0">
                                <p class="truncate font-bold text-slate-900">{{ $absen->siswa->nama ?? 'Siswa' }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ $absen->catatan ?? 'Perlu tindak lanjut' }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-rose-100 px-2.5 py-0.5 text-[10px] font-bold text-rose-800">
                                {{ ucfirst(str_replace('_', ' ', $absen->kondisi)) }}
                            </span>
                        </div>
                    @endforeach
                @else
                    <div class="rounded-xl border border-emerald-200/70 bg-emerald-50/60 px-3.5 py-3 text-center text-xs font-semibold text-emerald-800">
                        <i class="fa-solid fa-circle-check mr-1 text-emerald-600" aria-hidden="true"></i>
                        Seluruh siswa dalam kondisi aman dan siap kerja.
                    </div>
                @endif
            </div>
        </section>
    </div>

    <!-- 4. DAFTAR PENEMPATAN TERBARU -->
    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
            <div>
                <h2 class="text-xs font-extrabold text-slate-900 sm:text-sm">Daftar Penempatan Terbaru</h2>
                <p class="mt-0.5 text-[11px] text-slate-500">Penetapan siswa ke mitra industri PKL</p>
            </div>
            <a href="{{ route('kepsek.penempatan') }}" class="text-xs font-bold text-sky-700 hover:underline">
                Lihat Semua &rsaquo;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                        <th class="px-5 py-3">Nama Siswa</th>
                        <th class="px-5 py-3">Jurusan</th>
                        <th class="px-5 py-3">Mitra DUDI</th>
                        <th class="px-5 py-3 text-right">Status (T6)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($recentPenempatans as $pen)
                        <tr class="transition hover:bg-slate-50/60">
                            <td class="px-5 py-3 font-bold text-slate-900">{{ $pen->siswa->nama ?? 'Siswa' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $pen->siswa->jurusan ?? 'PPLG' }}</td>
                            <td class="px-5 py-3 text-slate-800">{{ $pen->dudi->nama_dudi ?? 'Mitra DUDI' }}</td>
                            <td class="px-5 py-3 text-right">
                                @if ($pen->status === 'disetujui')
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700">
                                        <i class="fa-solid fa-check text-[9px]" aria-hidden="true"></i> Disahkan
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-[10px] font-bold text-amber-800">
                                        <i class="fa-solid fa-clock text-[9px]" aria-hidden="true"></i> Menunggu
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-slate-400">Belum ada data penempatan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>
@endsection