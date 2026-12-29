@extends('layouts.dudi')

@section('title', 'Jadwal Penempatan Siswa - PKL.ID')

@section('content')
    @php
        $hariKerjaTerpilih = old('hari_kerja', $penempatan->hari_kerja ?? [1, 2, 3, 4, 5]);
        $hariKerjaOptions = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat'];
    @endphp

    <div class="mx-auto max-w-4xl space-y-5">
        <a href="{{ route('dudi.penempatan') }}" class="inline-flex items-center gap-2 text-sm font-bold text-sky-800 underline underline-offset-4">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke daftar penempatan
        </a>

        <header>
            <p class="text-xs font-semibold text-slate-500">DUDI <span class="px-1">/</span> Proses Penempatan</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">{{ $needsScheduleBackfill ? 'Lengkapi Jadwal Kerja Siswa' : 'Tentukan Jadwal Kerja Siswa' }}</h1>
            <p class="mt-1 text-sm text-slate-600">
                @if ($needsScheduleBackfill)
                    Penempatan ini sudah disetujui. Lengkapi jadwal agar peringatan absensi dapat dihitung dengan benar.
                @else
                    Setelah jadwal disimpan, pengajuan diteruskan ke Kepala Sekolah untuk persetujuan akhir.
                @endif
            </p>
        </header>

        <section class="rounded-2xl border border-sky-200 bg-sky-50 p-5">
            <h2 class="text-sm font-extrabold text-slate-900">Profil siswa</h2>
            <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Nama</dt>
                    <dd class="font-bold text-slate-900">{{ $penempatan->siswa?->nama ?? $penempatan->siswa?->user?->name ?? 'Siswa' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">NIS</dt>
                    <dd class="font-bold text-slate-900">{{ $penempatan->siswa?->nis ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Jurusan</dt>
                    <dd class="font-bold text-slate-900">{{ $penempatan->siswa?->jurusan ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Asal sekolah</dt>
                    <dd class="font-bold text-slate-900">{{ $penempatan->siswa?->asal_sekolah ?: 'Belum diisi' }}</dd>
                </div>
            </dl>
        </section>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <p class="font-bold">Periksa kembali data jadwal:</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('dudi.penempatan.accept', $penempatan) }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" data-disable-on-submit>
            @csrf

            <fieldset>
                <legend class="text-sm font-bold text-slate-900">Hari kerja <span class="text-rose-600">*</span></legend>
                <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-5">
                    @foreach ($hariKerjaOptions as $nomorHari => $namaHari)
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 text-sm font-semibold text-slate-700 has-checked:border-sky-500 has-checked:bg-sky-50">
                            <input type="checkbox" name="hari_kerja[]" value="{{ $nomorHari }}" @checked(in_array($nomorHari, $hariKerjaTerpilih)) class="rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                            {{ $namaHari }}
                        </label>
                    @endforeach
                </div>
                @error('hari_kerja')
                    <p class="mt-2 text-xs text-rose-700">{{ $message }}</p>
                @enderror
            </fieldset>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="jam_masuk" class="block text-sm font-bold text-slate-900">Jam masuk kerja <span class="text-rose-600">*</span></label>
                    <input id="jam_masuk" name="jam_masuk" type="time" required value="{{ old('jam_masuk', $penempatan->jam_masuk ? substr($penempatan->jam_masuk, 0, 5) : '') }}" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-200">
                    @error('jam_masuk')
                        <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="jam_pulang" class="block text-sm font-bold text-slate-900">Jam pulang kerja <span class="text-rose-600">*</span></label>
                    <input id="jam_pulang" name="jam_pulang" type="time" required value="{{ old('jam_pulang', $penempatan->jam_pulang ? substr($penempatan->jam_pulang, 0, 5) : '') }}" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-200">
                    @error('jam_pulang')
                        <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="catatan_kerja" class="block text-sm font-bold text-slate-900">Catatan dan ketentuan kerja</label>
                <textarea id="catatan_kerja" name="catatan_kerja" rows="4" maxlength="2000" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-200" placeholder="Contoh: seragam, perlengkapan keselamatan, atau divisi penempatan">{{ old('catatan_kerja', $penempatan->catatan_kerja) }}</textarea>
                @error('catatan_kerja')
                    <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-3 text-sm font-extrabold text-white transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700">
                <i class="fa-solid fa-check" aria-hidden="true"></i> {{ $needsScheduleBackfill ? 'Simpan Jadwal Kerja' : 'Simpan & Terima Siswa' }}
            </button>
        </form>
    </div>
@endsection
