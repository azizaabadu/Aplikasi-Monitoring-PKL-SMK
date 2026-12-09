@extends('layouts.guru')


@section('title', 'Siswa Bimbingan & Mitra - PKL.ID')

@section('title', 'Data Siswa & DUDI - PKL.ID')


@section('content')
<div class="space-y-5">
    <header>

        <h1 class="text-xl font-black text-slate-900">Siswa Bimbingan dan Mitra</h1>
        <p class="mt-1 text-xs text-slate-500">Lihat siswa yang Anda bimbing, mitra penempatan, dan kontak DUDI.</p>
    </header>

    @if (session('status'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
    @endif


        <h1 class="text-xl font-black text-slate-900">Data Siswa &amp; DUDI</h1>
        <p class="mt-1 text-xs text-slate-500">Lihat daftar siswa bimbingan dan mitra tempat mereka melaksanakan PKL.</p>
    </header>

    <section aria-labelledby="daftar-siswa-dudi" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 id="daftar-siswa-dudi" class="text-sm font-extrabold text-slate-900">Siswa Bimbingan dan Mitra</h2>
                    <p class="mt-1 text-[11px] text-slate-500">Informasi siswa, sekolah, dan kontak lengkap mitra DUDI.</p>
                </div>
                <span class="text-[11px] font-bold text-slate-500">{{ $siswas->total() }} siswa</span>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-100 bg-slate-50 text-[10px] font-bold uppercase text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3">Siswa</th>
                        <th scope="col" class="px-4 py-3">Jurusan &amp; Sekolah</th>
                        <th scope="col" class="px-4 py-3">Kontak Siswa</th>
                        <th scope="col" class="px-4 py-3">Mitra &amp; Pembimbing</th>
                        <th scope="col" class="px-4 py-3">Alamat &amp; Kontak DUDI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($siswas as $siswa)
                        <tr>
                            <td class="min-w-48 px-4 py-3"><p class="font-bold text-slate-900">{{ $siswa->nama }}</p><p class="mt-1 text-[10px] text-slate-500">NIS {{ $siswa->nis ?: '—' }} · {{ $siswa->kelas ?: 'Kelas belum diisi' }}</p></td>
                            <td class="min-w-44 px-4 py-3"><p>{{ $siswa->jurusan ?: 'Jurusan belum diisi' }}</p><p class="mt-1 text-[10px] text-slate-500">{{ $siswa->asal_sekolah ?: 'Sekolah belum diisi' }}</p></td>
                            <td class="min-w-36 px-4 py-3">{{ $siswa->kontak ?: 'Belum diisi' }}</td>
                            <td class="min-w-48 px-4 py-3"><p class="font-semibold text-slate-900">{{ $siswa->dudi?->nama_dudi ?? 'Belum ditetapkan' }}</p><p class="mt-1 text-[10px] text-slate-500">{{ $siswa->dudi?->bidang_usaha ?: 'Bidang usaha belum diisi' }}</p><p class="mt-1 text-[10px] text-slate-500">Pimpinan: {{ $siswa->dudi?->pimpinan ?: '—' }}</p></td>
                            <td class="min-w-52 px-4 py-3"><p class="whitespace-normal">{{ $siswa->dudi?->alamat ?: 'Alamat belum diisi' }}</p><p class="mt-1 text-[10px] text-slate-500">Kontak: {{ $siswa->dudi?->kontak ?: '—' }}</p></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada siswa bimbingan yang terhubung.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($siswas->hasPages())
            <div class="border-t border-slate-100 p-4">{{ $siswas->links('shared.partials.numbered-pagination') }}</div>
        @endif
    </section>
</div>
@endsection
