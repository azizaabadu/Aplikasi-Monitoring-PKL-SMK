@extends('layouts.student')

@section('title', 'Data Penempatan PKL - PKL.ID')

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-xl font-black text-slate-900">Penempatan PKL Saya</h1><p class="mt-1 text-sm text-slate-600">Lihat informasi penempatan resmi yang ditetapkan admin dan telah diproses DUDI serta sekolah.</p></div>
        <div class="flex flex-wrap gap-2">
            @if ($penempatan)<button type="button" onclick="window.print()" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50"><i class="fa-solid fa-print mr-1"></i> Cetak halaman</button>@endif
        </div>
    </header>

    @if (! $siswa)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Profil siswa belum tertaut ke akun ini. Jika sekolah sudah mengimpor data Anda, daftar menggunakan NIS, nama, kelas, dan jurusan yang sama dengan data sekolah.</div>
    @elseif (! $penempatan)
        @if ($penempatanDalamProses?->status === 'menunggu_dudi')
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Admin sudah mengajukan penempatan Anda dan sedang menunggu konfirmasi DUDI. Nama mitra dan guru pembimbing akan ditampilkan setelah penempatan disetujui Kepala Sekolah.</div>
        @elseif ($penempatanDalamProses?->status === 'menunggu_persetujuan')
            <div class="rounded-2xl border border-sky-200 bg-sky-50 p-5 text-sm text-sky-900">DUDI sudah menerima pengajuan penempatan Anda. Saat ini pengajuan menunggu persetujuan Kepala Sekolah. Detail penempatan akan ditampilkan setelah disetujui.</div>
        @elseif ($penempatanDitolak)
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5 text-sm text-rose-900">
                <p class="font-bold">Penempatan Anda ditolak oleh {{ $penempatanDitolak->dudi?->nama_dudi ?? 'DUDI' }}.</p>
                @if ($penempatanDitolak->catatan_penolakan)
                    <p class="mt-2 leading-relaxed">Alasan: {{ $penempatanDitolak->catatan_penolakan }}</p>
                @else
                    <p class="mt-2 leading-relaxed">Alasan penolakan belum dicatat. Hubungi sekolah agar penempatan ulang dapat diproses.</p>
                @endif
                <p class="mt-2 text-xs font-semibold">Sekolah akan menetapkan mitra pengganti. Pantau halaman ini secara berkala.</p>
            </div>
        @else
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Data siswa ditemukan, tetapi admin belum menetapkan penempatan untuk periode PKL. Silakan cek kembali nanti atau hubungi sekolah.</div>
        @endif
    @else
        <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div><p class="text-[10px] font-extrabold uppercase tracking-wide text-emerald-700">Penempatan {{ str_replace('_', ' ', ucfirst($penempatan->status)) }}</p><h2 class="mt-1 text-lg font-black text-slate-900">{{ $penempatan->periodePkl?->tahun_ajaran ?? 'Periode PKL' }}</h2></div>
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-800">{{ ucfirst($penempatan->periodePkl?->status ?? 'ditetapkan') }}</span>
            </div>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl bg-slate-50 p-4"><dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Nama Siswa / NIS</dt><dd class="mt-1 text-sm font-bold text-slate-900">{{ $siswa->nama }} · {{ $siswa->nis }}</dd><dd class="mt-1 text-xs text-slate-600">{{ $siswa->kelas }} · {{ $siswa->jurusan }}</dd></div>
                <div class="rounded-xl bg-slate-50 p-4"><dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Tempat Magang / DUDI</dt><dd class="mt-1 text-sm font-bold text-slate-900">{{ $penempatan->dudi?->nama_dudi ?? $siswa->dudi?->nama_dudi ?? 'Belum diisi' }}</dd><dd class="mt-1 text-xs text-slate-600">{{ $penempatan->dudi?->alamat ?? $siswa->dudi?->alamat ?? 'Alamat belum tersedia' }}</dd></div>
                <div class="rounded-xl bg-slate-50 p-4"><dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Guru Pembimbing</dt><dd class="mt-1 text-sm font-bold text-slate-900">{{ $siswa->guru?->nama ?? 'Belum ditetapkan' }}</dd><dd class="mt-1 text-xs text-slate-600">{{ $siswa->guru?->kontak ?? '' }}</dd></div>
                <div class="rounded-xl bg-slate-50 p-4"><dt class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Tanggal PKL</dt><dd class="mt-1 text-sm font-bold text-slate-900">{{ $penempatan->periodePkl?->tanggal_mulai?->translatedFormat('d F Y') ?? 'Belum diatur' }} – {{ $penempatan->periodePkl?->tanggal_selesai?->translatedFormat('d F Y') ?? 'Belum diatur' }}</dd><dd class="mt-1 text-xs text-slate-600">Hari kerja: {{ collect($penempatan->hari_kerja ?? [1,2,3,4,5])->map(fn ($day) => [1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',7=>'Minggu'][$day] ?? '')->filter()->implode(', ') }}</dd></div>
            </dl>
            <a href="{{ route('sertifikat.index') }}" class="mt-4 inline-flex items-center gap-2 rounded-xl bg-sky-50 px-4 py-2.5 text-xs font-bold text-sky-800 hover:bg-sky-100"><i class="fa-solid fa-certificate"></i> Lihat sertifikat digital</a>
        </section>
    @endif
</div>
@endsection
