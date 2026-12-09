@extends('layouts.admin')

@section('title', 'Rekapitulasi Nilai PKL - PKL.ID')

@section('content')
<div class="space-y-5">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div><p class="text-xs font-semibold text-slate-500">Beranda / Rekapitulasi Nilai</p><h1 class="mt-1 text-2xl font-black text-slate-900">Rekap Nilai PKL</h1><p class="mt-1 text-sm text-slate-600">Nilai diambil dari input DUDI dan guru pada periode yang dipilih.</p></div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.rubrik-penilaian') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50">Panduan Penilaian DUDI</a>
            @if ($periodePkl)<a href="{{ route('admin.laporan.nilai', ['periode_id' => $periodePkl->id]) }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50"><i class="fa-solid fa-file-csv mr-1 text-emerald-700"></i> Ekspor CSV</a>@endif
        </div>
    </header>

    @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs font-semibold text-emerald-800">{{ session('status') }}</div>@endif
    @if ($errors->any())<div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800"><ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <form method="GET" action="{{ route('admin.rekapitulasi-nilai') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <label class="min-w-64 flex-1 text-xs font-bold text-slate-700">Periode PKL
            <select name="periode_id" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5" onchange="this.form.requestSubmit()">
                @forelse ($periodes as $periode)<option value="{{ $periode->id }}" @selected($periodePkl?->id === $periode->id)>{{ $periode->tahun_ajaran }} · {{ ucfirst($periode->status) }}{{ $periode->nilai_dirilis_at ? ' · nilai dirilis' : '' }}</option>@empty<option value="">Belum ada periode PKL</option>@endforelse
            </select>
        </label>
        @if ($periodePkl)<p class="text-xs text-slate-500">{{ $periodePkl->nilai_dirilis_at ? 'Dirilis '.$periodePkl->nilai_dirilis_at->translatedFormat('d M Y H:i') : 'Belum dirilis' }}</p>@endif
    </form>

    @if ($periodePkl)
        <section class="grid gap-3 sm:grid-cols-3">
            <article class="rounded-2xl border border-slate-200 bg-white p-4"><p class="text-xs text-slate-500">Penempatan disetujui</p><p class="mt-2 text-2xl font-black text-slate-900">{{ $rows->count() }}</p></article>
            <article class="rounded-2xl border border-amber-200 bg-amber-50 p-4"><p class="text-xs text-amber-900">Nilai belum lengkap</p><p class="mt-2 text-2xl font-black text-amber-800">{{ $missingCount }}</p></article>
            <article class="rounded-2xl border border-sky-200 bg-sky-50 p-4"><p class="text-xs text-sky-900">Belum dikunci guru</p><p class="mt-2 text-2xl font-black text-sky-800">{{ $unlockedCount }}</p></article>
        </section>

        <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div><h2 class="text-sm font-black text-slate-900">Bobot nilai per jurusan</h2><p class="mt-1 text-xs text-slate-500">Default sesuai contoh PRD: DUDI teknis 50%, sikap kerja 30%, guru laporan 20%. Total wajib 100%.</p></div>
            <div class="grid gap-3 lg:grid-cols-2">
                @foreach ($jurusanList as $jurusan)
                    @php($weight = $weights->get($jurusan))
                    <form method="POST" action="{{ route('admin.rekapitulasi-nilai.weights') }}" class="rounded-xl border border-slate-200 p-3">
                        @csrf
                        <input type="hidden" name="periode_pkl_id" value="{{ $periodePkl->id }}">
                        <input type="hidden" name="jurusan" value="{{ $jurusan }}">
                        <div class="mb-2 flex items-center justify-between gap-2"><h3 class="text-xs font-black text-slate-900">{{ $jurusan }}</h3><span class="text-[10px] text-slate-500">{{ $weight ? 'Tersimpan' : 'Bobot default' }}</span></div>
                        <div class="grid grid-cols-3 gap-2 text-[10px]">
                            <label class="font-semibold text-slate-600">DUDI teknis<input name="bobot_dudi_teknis" type="number" min="0" max="100" required value="{{ old('bobot_dudi_teknis', $weight->bobot_dudi_teknis ?? 50) }}" class="mt-1 w-full rounded-lg border border-slate-200 px-2 py-2 text-sm"></label>
                            <label class="font-semibold text-slate-600">Sikap kerja<input name="bobot_dudi_sikap" type="number" min="0" max="100" required value="{{ old('bobot_dudi_sikap', $weight->bobot_dudi_sikap ?? 30) }}" class="mt-1 w-full rounded-lg border border-slate-200 px-2 py-2 text-sm"></label>
                            <label class="font-semibold text-slate-600">Laporan guru<input name="bobot_guru_laporan" type="number" min="0" max="100" required value="{{ old('bobot_guru_laporan', $weight->bobot_guru_laporan ?? 20) }}" class="mt-1 w-full rounded-lg border border-slate-200 px-2 py-2 text-sm"></label>
                        </div>
                        <button type="submit" class="mt-3 rounded-lg bg-slate-900 px-3 py-2 text-[11px] font-bold text-white disabled:opacity-50" {{ $periodePkl->nilai_dirilis_at ? 'disabled' : '' }}>Simpan bobot</button>
                    </form>
                @endforeach
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4">
                <div><h2 class="text-sm font-black text-slate-900">Nilai dan status penguncian</h2><p class="mt-1 text-xs text-slate-500">Nilai akhir dihitung berbobot dan dibulatkan dua desimal.</p></div>
                @if (! $periodePkl->nilai_dirilis_at)
                    <form method="POST" action="{{ route('admin.rekapitulasi-nilai.release', $periodePkl) }}" onsubmit="return confirm('Rilis nilai kepada siswa dan orang tua?')">
                        @csrf
                        <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white disabled:cursor-not-allowed disabled:opacity-50" @disabled($missingCount > 0 || $unlockedCount > 0 || $rows->isEmpty())>Rilis nilai ke siswa &amp; orang tua</button>
                    </form>
                @else
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">Sudah dirilis</span>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[950px] text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500"><tr><th class="px-3 py-3">Siswa</th><th class="px-3 py-3">DUDI</th><th class="px-3 py-3">DUDI teknis</th><th class="px-3 py-3">Sikap</th><th class="px-3 py-3">Laporan guru</th><th class="px-3 py-3">Nilai akhir</th><th class="px-3 py-3">Status</th><th class="px-3 py-3">Aksi admin</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($rows as $row)
                            @php($placement = $row['penempatan'])
                            <tr>
                                <td class="px-3 py-3"><p class="font-bold text-slate-900">{{ $placement->siswa->nama }}</p><p class="text-[10px] text-slate-500">{{ $placement->siswa->nis }} · {{ $placement->siswa->jurusan }}</p></td>
                                <td class="px-3 py-3 text-slate-700">{{ $placement->dudi?->nama_dudi ?? '—' }}</td>
                                <td class="px-3 py-3">{{ $row['dudiAssessment']?->nilai_teknis ?? '—' }}</td>
                                <td class="px-3 py-3">{{ $row['dudiAssessment']?->nilai_non_teknis ?? '—' }}</td>
                                <td class="px-3 py-3">{{ $row['teacherAssessment']?->nilai_teknis ?? '—' }}</td>
                                <td class="px-3 py-3 font-black text-slate-900">{{ $row['finalScore'] !== null ? number_format($row['finalScore'], 2, ',', '.') : '—' }}</td>
                                <td class="px-3 py-3">@if ($placement->nilai_terkunci_at)<span class="rounded-full bg-emerald-100 px-2 py-1 text-[10px] font-bold text-emerald-800">Terkunci</span>@elseif ($row['complete'])<span class="rounded-full bg-amber-100 px-2 py-1 text-[10px] font-bold text-amber-800">Menunggu kunci guru</span>@else<span class="rounded-full bg-rose-100 px-2 py-1 text-[10px] font-bold text-rose-800">Nilai belum lengkap</span>@endif</td>
                                <td class="px-3 py-3">@if ($placement->nilai_terkunci_at && ! $periodePkl->nilai_dirilis_at)<details><summary class="cursor-pointer font-bold text-amber-800">Buka kunci</summary><form method="POST" action="{{ route('admin.rekapitulasi-nilai.reopen', $placement) }}" class="mt-2 space-y-2">@csrf @method('PATCH')<textarea name="alasan" required minlength="5" maxlength="1000" placeholder="Alasan perubahan nilai" class="w-48 rounded-lg border border-slate-200 p-2"></textarea><button class="block rounded-lg bg-amber-700 px-3 py-2 text-[10px] font-bold text-white">Catat alasan &amp; buka kunci</button></form></details>@else<span class="text-slate-400">—</span>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">Belum ada penempatan yang disetujui pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div><h2 class="text-sm font-black text-slate-900">Riwayat perubahan nilai</h2><p class="mt-1 text-xs text-slate-500">Perubahan nilai, penguncian, pembukaan kunci, dan rilis dicatat beserta pelakunya.</p></div>
            <div class="overflow-x-auto"><table class="w-full min-w-[800px] text-left text-xs"><thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500"><tr><th class="px-3 py-2">Waktu</th><th class="px-3 py-2">Siswa</th><th class="px-3 py-2">Aksi</th><th class="px-3 py-2">Pelaku</th><th class="px-3 py-2">Alasan</th><th class="px-3 py-2">Perubahan</th></tr></thead><tbody class="divide-y divide-slate-100">@forelse ($auditHistory as $audit)<tr><td class="px-3 py-2">{{ \Illuminate\Support\Carbon::parse($audit->created_at)->translatedFormat('d M Y H:i') }}</td><td class="px-3 py-2">{{ $audit->nama_siswa ?? '—' }}</td><td class="px-3 py-2 font-semibold">{{ str_replace('_', ' ', ucfirst($audit->aksi)) }}</td><td class="px-3 py-2">{{ $audit->nama_user ?? 'Akun dihapus' }}</td><td class="px-3 py-2">{{ $audit->alasan ?? '—' }}</td><td class="px-3 py-2">@if ($audit->perubahan)<details><summary class="cursor-pointer font-semibold text-sky-800">Lihat nilai</summary><pre class="mt-1 max-w-xs overflow-x-auto whitespace-pre-wrap text-[10px]">{{ json_encode(json_decode($audit->perubahan, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details>@else<span class="text-slate-400">—</span>@endif</td></tr>@empty<tr><td colspan="6" class="px-3 py-5 text-center text-slate-500">Belum ada aktivitas penilaian.</td></tr>@endforelse</tbody></table></div>
        </section>
    @else
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Belum ada periode PKL.</section>
    @endif
</div>
@endsection
