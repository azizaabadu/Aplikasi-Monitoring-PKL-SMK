@extends('layouts.dudi')

@section('title', 'Konfirmasi Penempatan - PKL.ID')

@section('content')
    <div class="mx-auto max-w-7xl space-y-5">
        <div>
            <p class="text-xs font-semibold text-slate-500">DUDI <span class="px-1">/</span> Konfirmasi Penempatan</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Konfirmasi Penempatan Siswa</h1>
            <p class="mt-1 text-sm text-slate-500">Tinjau pengajuan penempatan. Penolakan harus disertai alasan.</p>
        </div>
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-4 border-b border-slate-100 bg-slate-50/70 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Daftar pengajuan penempatan</h2>
                    <p class="mt-1 text-xs text-slate-500">{{ $penempatans->total() }} pengajuan untuk mitra Anda</p>
                </div>
                <form method="GET" action="{{ route('dudi.penempatan') }}" class="w-full sm:w-64">
                    <label for="asal_sekolah" class="mb-1.5 block text-[11px] font-bold text-slate-700">Filter asal sekolah</label>
                    <select id="asal_sekolah" name="asal_sekolah" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs focus:border-sky-500 focus:outline-none" onchange="this.form.submit()">
                        <option value="">Semua sekolah</option>
                        @foreach ($schoolOptions as $school)
                            <option value="{{ $school }}" @selected($selectedSchool === $school)>{{ $school }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="mt-2 rounded-lg bg-slate-800 px-3 py-2 text-xs font-bold text-white">Terapkan</button></noscript>
                </form>
            </div>
            <div class="divide-y divide-slate-100">
            @forelse ($penempatans as $placement)
                <article class="p-4 sm:p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">{{ $placement->siswa?->nama ?? $placement->siswa?->user?->name ?? 'Siswa' }}</h2>
                            <p class="mt-1 text-xs text-slate-500">NIS {{ $placement->siswa?->nis ?? '—' }} · {{ $placement->siswa?->kelas ?? '—' }} · Asal sekolah: {{ $placement->siswa?->asal_sekolah ?: 'Belum diisi' }}</p>
                        </div>
                        @php
                            $statusClasses = match ($placement->status) {
                                'menunggu_dudi' => 'bg-amber-100 text-amber-800',
                                'menunggu_persetujuan' => 'bg-sky-100 text-sky-800',
                                'disetujui' => 'bg-emerald-100 text-emerald-800',
                                default => 'bg-rose-100 text-rose-800',
                            };
                            $statusLabel = match ($placement->status) {
                                'menunggu_dudi' => 'Menunggu konfirmasi DUDI',
                                'menunggu_persetujuan' => 'Menunggu persetujuan Kepala Sekolah',
                                'disetujui' => 'Disetujui',
                                default => 'Ditolak',
                            };
                        @endphp
                        <span class="rounded-full px-3 py-1 text-[10px] font-bold {{ $statusClasses }}">{{ $statusLabel }}</span>
                    </div>

                    @if ($placement->status === 'ditolak' && $placement->catatan_penolakan)
                        <p class="mt-3 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800"><strong>Alasan penolakan:</strong> {{ $placement->catatan_penolakan }}</p>
                    @endif

                    @if ($placement->status === 'menunggu_dudi')
                        <div class="mt-4 flex flex-wrap items-end gap-2">
                            <a href="{{ route('dudi.penempatan.process', $placement) }}" class="inline-flex rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-emerald-800">Proses / Setujui Penempatan</a>
                            <form method="POST" action="{{ route('dudi.penempatan.reject', $placement) }}" data-disable-on-submit class="flex min-w-0 flex-1 gap-2">
                                @csrf
                                <label class="sr-only" for="alasan-{{ $placement->id }}">Alasan penolakan</label>
                                <input id="alasan-{{ $placement->id }}" name="catatan_penolakan" required minlength="5" maxlength="2000" class="min-w-0 flex-1 rounded-xl border border-slate-200 px-3 py-2.5 text-xs" placeholder="Alasan penolakan wajib diisi">
                                <button type="submit" class="shrink-0 rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-rose-700">Tolak</button>
                            </form>
                        </div>
                    @elseif ($placement->status === 'disetujui' && (empty($placement->hari_kerja) || $placement->jam_masuk === null || $placement->jam_pulang === null))
                        <div class="mt-4 flex flex-wrap items-center gap-3">
                            <p class="text-xs font-semibold text-amber-800">Jadwal kerja belum lengkap; peringatan absensi belum dapat dihitung.</p>
                            <a href="{{ route('dudi.penempatan.process', $placement) }}" class="inline-flex rounded-xl bg-sky-700 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-sky-800">Lengkapi Jadwal Kerja</a>
                        </div>
                    @endif
                </article>
            @empty
                <div class="px-5 py-10 text-center">
                    <i class="fa-regular fa-folder-open text-3xl text-slate-400" aria-hidden="true"></i>
                    <p class="mt-3 text-sm font-bold text-slate-700">Belum ada riwayat penempatan</p>
                    <p class="mt-1 text-xs text-slate-500">Pengajuan untuk mitra Anda akan tampil di sini.</p>
                </div>
            @endforelse
            </div>
        </section>

        <div>{{ $penempatans->links() }}</div>
    </div>
@endsection
