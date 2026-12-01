@extends('layouts.orangtua')

@section('title', 'Ringkasan Anak - Portal Orang Tua')

@section('content')
<div class="space-y-5">
    <header>
        <p class="text-xs font-semibold text-slate-500">Ringkasan PKL keluarga</p>
        <h1 class="mt-1 text-xl font-extrabold text-slate-900">Halo, {{ $namaOrangTua ?? 'Bapak/Ibu' }}</h1>
        <p class="mt-1 text-xs text-slate-600">Informasi utama tentang kehadiran dan kegiatan anak.</p>
    </header>

    @forelse ($anakAnak as $anak)
        @php
            $siswa = $anak['student'];
            $checkin = $anak['today_checkin'];
        @endphp
        <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div><h2 class="text-base font-bold text-slate-900">{{ $siswa->nama }}</h2><p class="mt-1 text-xs text-slate-600">{{ $siswa->kelas ?? 'Kelas belum diisi' }} · {{ $siswa->jurusan ?? 'Jurusan belum diisi' }}</p></div>
                <span class="rounded-full px-3 py-1 text-[10px] font-bold {{ $checkin ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">{{ $checkin ? 'Presensi '.$checkin->status : 'Belum check-in hari ini' }}</span>
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-slate-50 p-3"><p class="text-[10px] font-bold uppercase text-slate-500">Mitra magang</p><p class="mt-1 text-xs font-bold text-slate-900">{{ $anak['dudi']?->nama_dudi ?? 'Belum ditetapkan' }}</p></div>
                <div class="rounded-xl bg-slate-50 p-3"><p class="text-[10px] font-bold uppercase text-slate-500">Waktu masuk</p><p class="mt-1 text-xs font-bold text-slate-900">{{ $checkin?->jam_masuk ? substr($checkin->jam_masuk, 0, 5) : 'Belum tercatat' }}</p><p class="text-[10px] text-slate-500">{{ $checkin?->jam_pulang ? 'Pulang '.substr($checkin->jam_pulang, 0, 5) : '' }}</p></div>
                <div class="rounded-xl bg-slate-50 p-3"><p class="text-[10px] font-bold uppercase text-slate-500">Logbook menunggu</p><p class="mt-1 text-xs font-bold text-slate-900">{{ $anak['pending_journal_count'] }} catatan</p></div>
            </div>

            <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                <a href="{{ route('orangtua.kehadiran') }}" class="rounded-lg bg-sky-50 px-3 py-2 text-[11px] font-bold text-sky-800 hover:bg-sky-100">Lihat kehadiran</a>
                <a href="{{ route('orangtua.logbook') }}" class="rounded-lg bg-slate-100 px-3 py-2 text-[11px] font-bold text-slate-700 hover:bg-slate-200">Lihat kegiatan</a>
                <a href="{{ route('orangtua.penilaian') }}" class="rounded-lg bg-slate-100 px-3 py-2 text-[11px] font-bold text-slate-700 hover:bg-slate-200">Lihat nilai</a>
            </div>
        </section>
    @empty
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Belum ada profil anak yang terhubung ke akun ini. Hubungi administrator sekolah.</section>
    @endforelse
</div>
@endsection
