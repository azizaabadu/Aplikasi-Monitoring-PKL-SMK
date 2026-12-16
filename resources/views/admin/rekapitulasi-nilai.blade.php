@extends('layouts.admin')

@section('title', 'Rekapitulasi Nilai PKL - PKL.ID')

@section('content')
 fitur-ui-siswa
  <div class="space-y-5">
    <header class="flex flex-wrap items-end justify-between gap-3">
      <div><p class="text-xs font-semibold text-slate-500">Admin / Rekapitulasi Nilai</p><h1 id="page-title" class="mt-1 text-2xl font-black text-slate-900">Rekap Nilai PKL</h1><p class="mt-1 text-sm text-slate-600">Pantau kelengkapan nilai, atur bobot, dan rilis nilai periode.</p></div>
      <div class="flex flex-wrap gap-2"><a href="{{ route('admin.laporan.nilai') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700">Unduh CSV</a><a href="{{ route('admin.rubrik-penilaian') }}" class="rounded-lg bg-[#13294B] px-4 py-2.5 text-sm font-bold text-white">Panduan Penilaian</a></div>
    </header>
    @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
    @if ($errors->any())<div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>@endif
    <form method="GET" action="{{ route('admin.rekapitulasi-nilai') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4">
      <label class="min-w-56 flex-1 text-xs font-bold text-slate-600">Periode PKL<select name="periode_id" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900">@foreach($periodes as $periode)<option value="{{ $periode->id }}" @selected($periodePkl?->id === $periode->id)>{{ $periode->tahun_ajaran }} · {{ ucfirst($periode->status) }}</option>@endforeach</select></label>
      <button class="rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-bold text-white">Tampilkan</button>
      <span class="text-xs text-slate-500">{{ $periodePkl?->nilai_dirilis_at ? 'Nilai sudah dirilis' : 'Nilai belum dirilis' }}</span>
    </form>
    <section class="grid gap-3 sm:grid-cols-3"><article class="rounded-2xl border border-slate-200 bg-white p-4"><p class="text-xs font-semibold text-slate-500">Penempatan disetujui</p><p class="mt-2 text-2xl font-black">{{ $rows->count() }}</p></article><article class="rounded-2xl border border-amber-200 bg-amber-50 p-4"><p class="text-xs font-semibold text-amber-800">Nilai belum lengkap</p><p class="mt-2 text-2xl font-black text-amber-900">{{ $missingCount }}</p></article><article class="rounded-2xl border border-sky-200 bg-sky-50 p-4"><p class="text-xs font-semibold text-sky-800">Belum dikunci guru</p><p class="mt-2 text-2xl font-black text-sky-900">{{ $unlockedCount }}</p></article></section>
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4"><div><h2 class="font-extrabold text-slate-900">Rekapitulasi siswa</h2><p class="mt-1 text-xs text-slate-500">Nilai akhir dihitung dari bobot jurusan untuk periode terpilih.</p></div>
        @if($periodePkl && !$periodePkl->nilai_dirilis_at)<form method="POST" action="{{ route('admin.rekapitulasi-nilai.release', $periodePkl) }}" onsubmit="return confirm('Rilis nilai periode ini kepada siswa dan orang tua?')">@csrf<button @disabled($rows->isEmpty() || $missingCount > 0 || $unlockedCount > 0) class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-40">Rilis nilai</button></form>@endif
      </div>
      <div class="overflow-x-auto"><table class="w-full min-w-[850px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Siswa</th><th class="px-5 py-3">Jurusan</th><th class="px-5 py-3">Nilai DUDI</th><th class="px-5 py-3">Nilai Guru</th><th class="px-5 py-3">Nilai Akhir</th><th class="px-5 py-3">Status</th></tr></thead><tbody class="divide-y divide-slate-100">
        @forelse($rows as $row)@php($placement = $row['penempatan'])<tr><td class="px-5 py-4"><p class="font-bold text-slate-900">{{ $placement->siswa->nama }}</p><p class="text-xs text-slate-500">{{ $placement->dudi?->nama_dudi ?? 'Mitra belum tercatat' }}</p></td><td class="px-5 py-4">{{ $placement->siswa->jurusan }}</td><td class="px-5 py-4">{{ $row['dudiAssessment'] ? $row['dudiAssessment']->nilai_teknis.' / '.$row['dudiAssessment']->nilai_non_teknis : 'Menunggu' }}</td><td class="px-5 py-4">{{ $row['teacherAssessment']?->nilai_teknis ?? 'Menunggu' }}</td><td class="px-5 py-4 font-extrabold">{{ $row['finalScore'] ?? '—' }}</td><td class="px-5 py-4"><div class="flex flex-wrap items-center gap-2"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $row['complete'] ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">{{ $row['complete'] ? 'Nilai lengkap' : 'Menunggu nilai' }}</span>@if($row['complete'] && !$periodePkl?->nilai_dirilis_at)<span class="text-xs text-slate-500">{{ $placement->nilai_terkunci_at ? 'Terkunci' : 'Belum dikunci' }}</span>@endif</div>
          @if($placement->nilai_terkunci_at && !$periodePkl?->nilai_dirilis_at)<form class="mt-2 flex flex-wrap gap-2" method="POST" action="{{ route('admin.rekapitulasi-nilai.reopen', $placement) }}">@csrf @method('PATCH')<input name="alasan" required minlength="5" maxlength="1000" placeholder="Alasan membuka kunci" class="min-w-48 rounded-md border border-slate-300 px-2 py-1 text-xs"><button class="text-xs font-bold text-sky-800">Buka kunci</button></form>@endif</td></tr>@empty<tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada penempatan disetujui pada periode ini.</td></tr>@endforelse
      </tbody></table></div>
    </section>
    @if($periodePkl)
      <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <details><summary class="cursor-pointer px-5 py-4 font-extrabold text-slate-900">Atur bobot nilai per jurusan</summary><div class="grid gap-3 border-t border-slate-100 p-4 md:grid-cols-2">
          @foreach($jurusanList as $jurusan)@php($weight = $weights->get($jurusan))<form method="POST" action="{{ route('admin.rekapitulasi-nilai.weights') }}" class="rounded-xl border border-slate-200 p-4">@csrf<input type="hidden" name="periode_pkl_id" value="{{ $periodePkl->id }}"><input type="hidden" name="jurusan" value="{{ $jurusan }}"><h3 class="mb-3 text-sm font-bold">{{ $jurusan }}</h3><div class="grid grid-cols-3 gap-2">@foreach(['bobot_dudi_teknis' => 'DUDI teknis', 'bobot_dudi_sikap' => 'DUDI sikap', 'bobot_guru_laporan' => 'Guru'] as $field => $label)<label class="text-[11px] font-semibold text-slate-600">{{ $label }} (%)<input type="number" min="0" max="100" name="{{ $field }}" value="{{ $weight?->{$field} ?? match($field){'bobot_dudi_teknis'=>50,'bobot_dudi_sikap'=>30,default=>20} }}" required class="mt-1 w-full rounded-md border border-slate-300 px-2 py-2 text-sm"></label>@endforeach</div><button @disabled($periodePkl->nilai_dirilis_at) class="mt-3 rounded-lg border border-slate-300 px-3 py-2 text-xs font-bold disabled:opacity-50">Simpan bobot</button></form>@endforeach
        </div></details>
      </section>
    @endif
  </div>
    <div class="mx-auto max-w-7xl space-y-5">
        <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="text-sm font-semibold text-slate-500">Admin <span class="px-1">/</span> Akademik</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Rekapitulasi Nilai PKL</h1>
                <p class="mt-1 text-sm text-slate-600">Pantau nilai siswa dan lihat panduan penilaian DUDI dalam satu halaman.</p>
            </div>
            <a href="{{ route('admin.rubrik-penilaian') }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                <i class="fa-solid fa-sliders" aria-hidden="true"></i>Atur kriteria penilaian
            </a>
        </header>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <form method="GET" action="{{ route('admin.rekapitulasi-nilai') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-56 flex-1 sm:flex-none">
                    <label for="periode_id" class="mb-1 block text-sm font-semibold text-slate-700">Periode PKL</label>
                    <select id="periode_id" name="periode_id" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm">
                        @forelse ($periodes as $periode)
                            <option value="{{ $periode->id }}" @selected($periodePkl?->id === $periode->id)>{{ $periode->tahun_ajaran }}{{ $periode->status === 'berjalan' ? ' (berjalan)' : '' }}</option>
                        @empty
                            <option value="">Belum ada periode PKL</option>
                        @endforelse
                    </select>
                </div>
                <button type="submit" @disabled($periodes->isEmpty()) class="rounded-lg bg-[#13294B] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1E3F73] disabled:cursor-not-allowed disabled:opacity-50">Tampilkan</button>
            </form>
        </section>

        <section aria-labelledby="panduan-penilaian" class="space-y-4 rounded-2xl border border-sky-100 bg-sky-50/60 p-5 shadow-sm">
            <div>
                <h2 id="panduan-penilaian" class="text-lg font-bold text-slate-900">Panduan Penilaian DUDI</h2>
                <p class="mt-1 text-sm text-slate-600">Rentang nilai dan kriteria yang digunakan pembimbing industri untuk menilai siswa.</p>
            </div>
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach ($komponenRubrik as $component => $label)
                    <article class="rounded-xl border border-sky-100 bg-white p-4">
                        <h3 class="font-bold text-slate-900">{{ $label }}</h3>
                        <ol class="mt-3 divide-y divide-slate-100">
                            @forelse ($rubrikPenilaian->get($component, collect()) as $range)
                                <li class="grid grid-cols-[6rem_minmax(0,1fr)] gap-3 py-2.5 text-sm leading-relaxed first:pt-0 last:pb-0">
                                    <span class="font-semibold tabular-nums text-slate-800">{{ $range->nilai_min }}–{{ $range->nilai_max }}</span>
                                    <span class="text-slate-600">{{ $range->deskripsi }}</span>
                                </li>
                            @empty
                                <li class="py-2 text-sm text-slate-500">Kriteria belum diatur.</li>
                            @endforelse
                        </ol>
                    </article>
                @endforeach
            </div>
            <p class="text-sm text-slate-600">Setiap komponen menggunakan rentang nilai 0–100. <a href="{{ route('admin.rubrik-penilaian') }}" class="font-semibold text-sky-800 underline underline-offset-2">Ubah panduan penilaian</a></p>
        </section>

        @if ($periodePkl)
            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan rekap nilai">
                <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm"><p class="text-sm font-semibold text-slate-500">Siswa ditempatkan</p><p class="mt-2 text-2xl font-bold text-slate-900">{{ count($rows) }}</p></article>
                <article class="rounded-xl border border-amber-200 bg-amber-50 p-4"><p class="text-sm font-semibold text-amber-800">Nilai belum lengkap</p><p class="mt-2 text-2xl font-bold text-amber-900">{{ $missingCount }}</p></article>
                <article class="rounded-xl border border-sky-200 bg-sky-50 p-4"><p class="text-sm font-semibold text-sky-800">Belum dikunci</p><p class="mt-2 text-2xl font-bold text-sky-900">{{ $unlockedCount }}</p></article>
                <article class="rounded-xl border {{ $periodePkl->nilai_dirilis_at ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-white' }} p-4"><p class="text-sm font-semibold text-slate-500">Status rilis</p><p class="mt-2 text-base font-bold {{ $periodePkl->nilai_dirilis_at ? 'text-emerald-800' : 'text-slate-800' }}">{{ $periodePkl->nilai_dirilis_at ? 'Sudah dirilis' : 'Belum dirilis' }}</p></article>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5">
                    <div><h2 class="text-lg font-bold text-slate-900">Nilai Siswa · {{ $periodePkl->tahun_ajaran }}</h2><p class="mt-1 text-sm text-slate-500">Nilai akhir dihitung dari bobot yang berlaku untuk jurusan siswa.</p></div>
                    @if (! $periodePkl->nilai_dirilis_at && $rows->isNotEmpty())
                        <form method="POST" action="{{ route('admin.rekapitulasi-nilai.release', $periodePkl) }}" onsubmit="return confirm('Rilis nilai periode ini kepada siswa dan orang tua?')">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">Rilis nilai</button>
                        </form>
                    @endif
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[850px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Siswa</th><th class="px-4 py-3">DUDI</th><th class="px-4 py-3">Guru</th><th class="px-4 py-3">Nilai akhir</th><th class="px-4 py-3">Status</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($rows as $row)
                                @php($placement = $row['penempatan'])
                                @php($dudiAssessment = $row['dudiAssessment'])
                                @php($teacherAssessment = $row['teacherAssessment'])
                                <tr class="align-top">
                                    <td class="px-4 py-4"><p class="font-semibold text-slate-900">{{ $placement->siswa->nama ?: $placement->siswa->user?->name }}</p><p class="mt-1 text-xs text-slate-500">{{ $placement->siswa->nis }} · {{ $placement->siswa->jurusan }}</p></td>
                                    <td class="px-4 py-4 text-slate-700">{{ $dudiAssessment ? $dudiAssessment->nilai_teknis.' / '.$dudiAssessment->nilai_non_teknis : 'Belum dinilai' }}</td>
                                    <td class="px-4 py-4 text-slate-700">{{ $teacherAssessment ? $teacherAssessment->nilai_teknis.' / '.$teacherAssessment->nilai_non_teknis : 'Belum dinilai' }}</td>
                                    <td class="px-4 py-4 font-bold text-slate-900">{{ $row['finalScore'] !== null ? number_format($row['finalScore'], 2, ',', '.') : '—' }}</td>
                                    <td class="px-4 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $row['complete'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $row['complete'] ? ($placement->nilai_terkunci_at ? 'Terkunci' : 'Lengkap') : 'Menunggu nilai' }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada siswa dengan penempatan disetujui pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($auditHistory->isNotEmpty())
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-lg font-bold text-slate-900">Riwayat perubahan nilai</h2>
                    <ul class="mt-3 divide-y divide-slate-100">
                        @foreach ($auditHistory as $entry)
                            <li class="flex flex-wrap justify-between gap-2 py-3 text-sm"><span class="text-slate-700">{{ str($entry->aksi)->replace('_', ' ')->ucfirst() }} · {{ $entry->nama_siswa ?? 'Siswa' }} <span class="text-slate-500">oleh {{ $entry->nama_user ?? 'Sistem' }}</span></span><time class="text-slate-500">{{ \Illuminate\Support\Carbon::parse($entry->created_at)->translatedFormat('d M Y, H:i') }}</time></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @else
            <section class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
                <h2 class="font-bold text-slate-800">Belum ada periode PKL</h2>
                <p class="mt-1 text-sm text-slate-500">Rekap nilai akan tersedia setelah periode dibuat oleh sekolah.</p>
            </section>
        @endif
    </div>
 main
@endsection
