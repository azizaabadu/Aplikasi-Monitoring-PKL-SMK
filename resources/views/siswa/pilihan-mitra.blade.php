@extends('layouts.student')

@section('title', 'Pilihan Mitra PKL - PKL.ID')

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <header>
        <p class="text-xs font-semibold text-slate-500">Beranda / Penempatan PKL / Pilihan Mitra</p>
        <h1 class="mt-1 text-2xl font-black text-slate-900">Pilihan Mitra PKL</h1>
        <p class="mt-1 text-sm text-slate-600">Ajukan prioritas dari DUDI yang sudah terdaftar dan dibuka admin untuk jurusan {{ $siswa?->jurusan ?? 'Anda' }}. Ini hanya preferensi, bukan penempatan final. Admin menetapkan DUDI dan guru pembimbing sesuai kebutuhan serta kuota; DUDI dan Kepala Sekolah memproses persetujuannya.</p>
    </header>

    @if (session('status'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
            <p class="font-bold">Pilihan belum tersimpan.</p>
            <ul class="mt-2 list-inside list-disc space-y-1 text-xs">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    @if (! $siswa)
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Profil siswa belum terhubung dengan akun ini. Hubungi admin sekolah untuk menghubungkan akun dan data siswa.</section>
    @elseif (! $periodePkl)
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">Belum ada periode yang membuka pengajuan pilihan mitra. Pilihan dapat diubah saat admin membuka periode pengajuan.</section>
    @else
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div><h2 class="text-base font-black text-slate-900">Periode {{ $periodePkl->tahun_ajaran }}</h2><p class="mt-1 text-xs text-slate-500">Urutkan maksimal {{ min((int) $periodePkl->maks_pilihan_mitra, 3) }} mitra. Pilihan hanya dapat disimpan sebelum penempatan dibuat.</p></div>
                @if ($alreadyPlaced)
                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">Pilihan terkunci: penempatan sudah diproses</span>
                @endif
            </div>

            <form id="pilihanMitraForm" method="POST" action="{{ route('siswa.pilihan-mitra.update', $periodePkl) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid gap-3 sm:grid-cols-2">
                    @for ($priority = 1; $priority <= min((int) $periodePkl->maks_pilihan_mitra, 3); $priority++)
                        @php($selectedDudiId = old('dudi_ids.'.($priority - 1), $pilihan->firstWhere('prioritas', $priority)?->dudi_id))
                        <label for="pilihan-{{ $priority }}" class="block rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <span class="mb-1.5 block text-xs font-bold text-slate-700">Prioritas {{ $priority }}{{ $priority === 1 ? ' (utama)' : '' }}</span>
                            <select id="pilihan-{{ $priority }}" data-priority-select name="dudi_ids[]" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm" {{ $dudis->isEmpty() || $alreadyPlaced ? 'disabled' : '' }}>
                                <option value="">Tidak dipilih</option>
                                @foreach ($dudis as $dudi)
                                    <option value="{{ $dudi->id }}" @selected((string) $selectedDudiId === (string) $dudi->id) @disabled((int) $dudi->kuotas->first()->kuota <= (int) $dudi->jumlah_ditempatkan && (string) $selectedDudiId !== (string) $dudi->id)>{{ $dudi->nama_dudi }} · sisa {{ max(0, (int) $dudi->kuotas->first()->kuota - (int) $dudi->jumlah_ditempatkan) }} kuota</option>
                                @endforeach
                            </select>
                        </label>
                    @endfor
                </div>

                @if ($dudis->isEmpty())
                    <p class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">Belum ada mitra aktif yang menerima jurusan Anda dan memiliki kuota pada periode ini.</p>
                @endif
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                    <p class="text-xs text-slate-500">Urutan prioritas membantu admin saat menetapkan penempatan. Kuota dapat berubah sebelum penempatan ditetapkan.</p>
                    <button type="submit" class="rounded-xl bg-sky-700 px-4 py-2.5 text-xs font-bold text-white hover:bg-sky-800 disabled:cursor-not-allowed disabled:opacity-50" {{ $dudis->isEmpty() || $alreadyPlaced ? 'disabled' : '' }}>Simpan Pilihan Mitra</button>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-black text-slate-900">Mitra Tersedia untuk Jurusan {{ $siswa->jurusan }}</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @forelse ($dudis as $dudi)
                    <article class="rounded-xl border border-slate-100 p-4">
                        <h3 class="text-sm font-bold text-slate-900">{{ $dudi->nama_dudi }}</h3>
                        <p class="mt-1 text-xs text-slate-600">{{ $dudi->bidang_usaha ?: 'Bidang usaha belum diisi' }}</p>
                        <p class="mt-2 text-xs text-slate-500">{{ $dudi->alamat ?: 'Alamat belum tersedia' }}</p>
                        <p class="mt-2 text-xs font-semibold text-sky-800">Sisa {{ max(0, (int) $dudi->kuotas->first()->kuota - (int) $dudi->jumlah_ditempatkan) }} dari {{ $dudi->kuotas->first()->kuota }} kuota</p>
                    </article>
                @empty
                    <p class="text-xs text-slate-500">Tidak ada mitra yang memenuhi kriteria untuk saat ini.</p>
                @endforelse
            </div>
        </section>
    @endif
</div>
@endsection
