@extends('layouts.guru')

@section('title', 'Siswa Bimbingan & Mitra - PKL.ID')

@section('content')
<div class="space-y-6">
    <header>
        <h1 class="text-xl font-black text-slate-900">Siswa Bimbingan dan Mitra</h1>
        <p class="mt-1 text-xs text-slate-500">Lihat siswa yang Anda bimbing, mitra penempatan, dan kontak DUDI.</p>
    </header>

    @if (session('status'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
    @endif

    <section aria-labelledby="daftar-siswa-dudi" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-5">
            <h2 id="daftar-siswa-dudi" class="text-sm font-extrabold text-slate-900">Siswa Bimbingan dan Mitra</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-100 bg-slate-50 text-[10px] font-bold uppercase text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3">Siswa</th>
                        <th scope="col" class="px-4 py-3">Jurusan</th>
                        <th scope="col" class="px-4 py-3">Mitra DUDI</th>
                        <th scope="col" class="px-4 py-3">Kontak Mitra</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($siswas as $siswa)
                        <tr>
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $siswa->nama }}</td>
                            <td class="px-4 py-3">{{ $siswa->kelas }} · {{ $siswa->jurusan }}</td>
                            <td class="px-4 py-3">{{ $siswa->dudi?->nama_dudi ?? 'Belum ditetapkan' }}</td>
                            <td class="px-4 py-3">{{ $siswa->dudi?->kontak ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada siswa bimbingan yang terhubung.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
