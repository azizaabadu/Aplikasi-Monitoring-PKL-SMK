@extends('layouts.dudi')

@section('title', 'Riwayat Check-in Siswa - PKL.ID')

@section('content')
    <div class="mx-auto max-w-7xl space-y-5">
        <div>
            <p class="text-xs font-semibold text-slate-500">DUDI <span class="px-1">/</span> Riwayat Check-in</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Riwayat Check-in Siswa</h1>
            <p class="mt-1 text-sm text-slate-500">Filter kehadiran berdasarkan tanggal atau siswa yang ditempatkan di mitra Anda.</p>
        </div>

        <form method="GET" action="{{ route('dudi.kehadiran') }}" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 xl:grid-cols-3">
            <div>
                <label for="tanggal" class="mb-1 block text-[11px] font-bold text-slate-700">Tanggal</label>
                <input id="tanggal" name="tanggal" type="date" value="{{ $filters['tanggal'] ?? '' }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs">
            </div>
            <div>
                <label for="siswa_id" class="mb-1 block text-[11px] font-bold text-slate-700">Siswa</label>
                <select id="siswa_id" name="siswa_id" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                    <option value="">Semua siswa</option>
                    @foreach ($siswas as $siswa)
                        <option value="{{ $siswa->id }}" @selected(($filters['siswa_id'] ?? '') == $siswa->id)>{{ $siswa->nama ?: $siswa->user?->name }} · {{ $siswa->kelas }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-wrap items-end gap-3 sm:col-span-2 xl:col-span-3">
                <div class="min-w-52 flex-1">
                    <label for="filter-sekolah_id" class="mb-1 block text-[11px] font-bold text-slate-700">Sekolah Mitra</label>
                    <select id="filter-sekolah_id" name="sekolah_id" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                        <option value="">Semua sekolah mitra</option>
                        @foreach ($partnerSchools as $partnerSchool)
                            <option value="{{ $partnerSchool->id }}" @selected((int) ($selectedSchoolId ?? 0) === (int) $partnerSchool->id)>{{ $partnerSchool->nama_sekolah }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="rounded-lg bg-[#0F1E38] px-4 py-2.5 text-xs font-bold text-white hover:bg-sky-800">Terapkan filter</button>
                <a href="{{ route('dudi.kehadiran', array_filter(['sekolah_id' => $selectedSchoolId])) }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50">Reset</a>
            </div>
        </form>

        <section class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full min-w-[850px] text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-extrabold uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">Tanggal / Waktu</th><th class="px-4 py-3">Siswa</th><th class="px-4 py-3">Ketepatan jam</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Kondisi</th><th class="px-4 py-3">Lokasi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($attendanceRecords as $attendance)
                        <tr>
                            <td class="px-4 py-3">{{ $attendance->tanggal?->translatedFormat('d M Y') }}<span class="block text-[10px] text-slate-500">{{ $attendance->jam_masuk ?: '—' }}</span></td>
                            <td class="px-4 py-3 font-bold text-slate-800">{{ $attendance->siswa?->nama ?: 'Siswa' }}<span class="block text-[10px] font-normal text-slate-500">{{ $attendance->sekolah?->nama_sekolah }} · {{ $attendance->siswa?->nis }} · {{ $attendance->siswa?->kelas }}</span></td>
                            <td class="px-4 py-3">@include('shared.partials.attendance-timeliness', ['attendance' => $attendance, 'placements' => $attendance->siswa?->penempatans ?? collect()])</td>
                            <td class="px-4 py-3">{{ $attendance->status }}</td>
 fitur-ui-siswa
                            <td class="px-4 py-3">{{ $attendance->kondisi ?: '—' }}</td>
                            <td class="px-4 py-3">
                                {{ $attendance->lokasi ?: '—' }}
                                @if ($attendance->foto_selifie)
                                    <a href="{{ route('dudi.kehadiran.foto', $attendance) }}" target="_blank" rel="noopener noreferrer" class="mt-1 block text-[10px] font-bold text-sky-700 hover:underline">
                                        <i class="fa-solid fa-image mr-1" aria-hidden="true"></i>Lihat foto presensi
                                    </a>
                                @endif
                            </td>

                            <td class="px-4 py-3">@include('shared.partials.attendance-condition', ['attendance' => $attendance])</td>
                            <td class="px-4 py-3">{{ $attendance->lokasi ?: '—' }}</td>
 main
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">Tidak ada check-in pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        <div>{{ $attendanceRecords->links() }}</div>
    </div>
@endsection
