<div>
    <!-- Because you are alive, everything is possible. - Thich Nhat Hanh -->
</div>
@extends('layouts.dudi')

@section('title', 'Presensi Siswa - Portal DUDI')

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-black text-slate-900">Presensi Siswa</h1>
        <p class="mt-1 text-xs text-slate-500">Lihat waktu hadir, check-out, dan foto bukti siswa di {{ $dudi->nama_dudi }}.</p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] uppercase text-slate-500">
                    <tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Siswa</th><th class="px-4 py-3">Masuk</th><th class="px-4 py-3">Bukti Masuk</th><th class="px-4 py-3">Pulang</th><th class="px-4 py-3">Bukti Pulang</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($absensis as $absensi)
                        <tr>
                            <td class="px-4 py-3">{{ $absensi->tanggal->translatedFormat('d M Y') }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-800">{{ $absensi->siswa?->nama ?? '-' }}<span class="block text-[10px] text-slate-500">{{ $absensi->siswa?->nis ?? '' }}</span></td>
                            <td class="px-4 py-3">{{ $absensi->jam_masuk ? substr($absensi->jam_masuk, 0, 5) : '-' }}</td>
                            <td class="px-4 py-3">@if ($absensi->foto_selifie)<a class="font-bold text-sky-700 hover:underline" href="{{ route('dudi.presensi.foto', [$absensi, 'masuk']) }}" target="_blank" rel="noopener">Lihat foto</a>@else<span class="text-slate-400">Belum ada</span>@endif</td>
                            <td class="px-4 py-3">{{ $absensi->jam_pulang ? substr($absensi->jam_pulang, 0, 5) : 'Belum check-out' }}</td>
                            <td class="px-4 py-3">@if ($absensi->foto_pulang)<a class="font-bold text-sky-700 hover:underline" href="{{ route('dudi.presensi.foto', [$absensi, 'pulang']) }}" target="_blank" rel="noopener">Lihat foto</a>@else<span class="text-slate-400">Belum ada</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada presensi tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $absensis->links() }}</div>
    </div>
</div>
@endsection
