@extends('layouts.admin')

@section('title', 'Penentuan Mitra Siswa')

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-black text-slate-900">Penentuan Mitra DUDI</h1>
        <p class="mt-1 text-xs text-slate-600">Sekolah menetapkan mitra setiap siswa. Pilihan siswa menjadi bahan pertimbangan; pergantian mitra akan dikirim ulang untuk disetujui kepala sekolah.</p>
    </div>

    @if (! $periodePkl)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Belum ada periode PKL dalam tahap pengajuan atau berjalan.</div>
    @elseif ($dudis->isEmpty())
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Tambahkan mitra aktif dan atur kuotanya sebelum membuat penempatan.</div>
    @else
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-4 py-3"><h2 class="text-sm font-bold text-slate-900">Periode {{ $periodePkl->tahun_ajaran }}</h2></div>
            <div class="divide-y divide-slate-100">
                @forelse ($siswas as $siswa)
                    @php($penempatan = $siswa->penempatans->first())
                    <form method="POST" action="{{ $penempatan ? route('admin.penempatan.update', [$periodePkl, $penempatan]) : route('admin.penempatan.store', $periodePkl) }}" class="grid gap-3 p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-center">
                        @csrf
                        @if ($penempatan) @method('PUT') @endif
                        @if (! $penempatan)<input type="hidden" name="siswa_id" value="{{ $siswa->id }}">@endif
                        <div><p class="text-xs font-bold text-slate-900">{{ $siswa->nama }}</p><p class="text-[10px] text-slate-500">NIS {{ $siswa->nis ?? '-' }} · {{ $siswa->jurusan ?? 'Jurusan belum diisi' }}</p><p class="mt-1 text-[10px] text-sky-700">Pilihan siswa: {{ $siswa->pilihanMitras->pluck('dudi.nama_dudi')->filter()->join(', ') ?: 'Belum ada usulan' }}</p></div>
                        <div>
                            <label class="sr-only" for="dudi-{{ $siswa->id }}">Pilih mitra untuk {{ $siswa->nama }}</label>
                            <select id="dudi-{{ $siswa->id }}" name="dudi_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                                <option value="">Pilih mitra</option>
                                @foreach ($dudis as $dudi)
                                    <option value="{{ $dudi->id }}" @selected($penempatan?->dudi_id === $dudi->id)>{{ $dudi->nama_dudi }}</option>
                                @endforeach
                            </select>
                            @if ($penempatan)<p class="mt-1 text-[10px] text-slate-500">Saat ini: {{ $penempatan->dudi?->nama_dudi }} · {{ str_replace('_', ' ', $penempatan->status) }}</p>@endif
                        </div>
                        <button class="rounded-xl bg-sky-700 px-4 py-2.5 text-xs font-bold text-white hover:bg-sky-800">{{ $penempatan ? 'Simpan pergantian' : 'Tetapkan mitra' }}</button>
                    </form>
                @empty
                    <p class="p-6 text-center text-xs text-slate-500">Belum ada data siswa.</p>
                @endforelse
            </div>
            @if ($siswas instanceof \Illuminate\Contracts\Pagination\Paginator || $siswas instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                <div class="border-t border-slate-100 p-4">{{ $siswas->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
