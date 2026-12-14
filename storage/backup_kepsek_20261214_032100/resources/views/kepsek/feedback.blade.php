@extends('layouts.kepsek')

@section('title', 'Pemantauan Umpan Balik DUDI - PKL.ID')

@section('content')
<div class="mx-auto max-w-7xl space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-xs font-semibold text-slate-500">Kepala Sekolah <span class="px-1">/</span> Umpan Balik DUDI</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Pemantauan Umpan Balik DUDI & Rekap Evaluasi</h1>
            <p class="mt-1 text-xs text-slate-500">Pantau apresiasi, saran perbaikan, pelanggaran, masukan untuk sekolah (PRD 6.3), serta rekap per mitra & jurusan (PRD U6).</p>
        </div>

        <!-- TAB SWITCHER DAFTAR vs REKAP U6 -->
        <div class="flex items-center gap-2">
            <button type="button" id="btnTabDaftar" onclick="switchFeedbackTab('daftar')"
                    class="px-4 py-2 rounded-xl bg-[#0F1E38] text-white text-xs font-bold shadow-sm transition">
                <i class="fa-solid fa-list mr-1"></i> Daftar Umpan Balik ({{ $umpanBalikList->count() }})
            </button>
            <button type="button" id="btnTabRekap" onclick="switchFeedbackTab('rekap')"
                    class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold shadow-sm transition">
                <i class="fa-solid fa-table-columns mr-1"></i> Rekap Mitra & Jurusan (U6)
            </button>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800" role="status">
            <i class="fa-solid fa-circle-check mr-1.5"></i>{{ session('status') }}
        </div>
    @endif
    @if (session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-800" role="alert">
            <i class="fa-solid fa-triangle-exclamation mr-1.5"></i>{{ session('error') }}
        </div>
    @endif

    <!-- SECTION 1: DAFTAR UMPAN BALIK -->
    <div id="sectionDaftar" class="space-y-4">
        <!-- Filter Bar -->
        <form method="GET" action="{{ route('kepsek.feedback') }}"
              class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            @if ($periodeAktif)
                <input type="hidden" name="periode_id" value="{{ $periodeAktif->id }}">
            @endif

            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Kategori</label>
                <select name="kategori" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
                    <option value="semua" {{ $selectedJenis === 'semua' ? 'selected' : '' }}>Semua Kategori</option>
                    <option value="pelanggaran" {{ $selectedJenis === 'pelanggaran' ? 'selected' : '' }}>Pelanggaran</option>
                    <option value="saran_perbaikan" {{ $selectedJenis === 'saran_perbaikan' ? 'selected' : '' }}>Saran Perbaikan</option>
                    <option value="apresiasi" {{ $selectedJenis === 'apresiasi' ? 'selected' : '' }}>Apresiasi</option>
                    <option value="masukan_sekolah" {{ $selectedJenis === 'masukan_sekolah' ? 'selected' : '' }}>Masukan untuk Sekolah</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Status</label>
                <select name="status" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
                    <option value="semua" {{ $selectedStatus === 'semua' ? 'selected' : '' }}>Semua Status</option>
                    <option value="baru" {{ $selectedStatus === 'baru' ? 'selected' : '' }}>Baru</option>
                    <option value="sedang_ditindaklanjuti" {{ $selectedStatus === 'sedang_ditindaklanjuti' ? 'selected' : '' }}>Sedang Ditindaklanjuti</option>
                    <option value="selesai" {{ $selectedStatus === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    <option value="sudah_dibaca" {{ $selectedStatus === 'sudah_dibaca' ? 'selected' : '' }}>Sudah Dibaca</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Jurusan</label>
                <select name="jurusan" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
                    <option value="">Semua Jurusan</option>
                    @foreach ($jurusanList as $jur)
                        <option value="{{ $jur }}" {{ $selectedJurusan === $jur ? 'selected' : '' }}>{{ $jur }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Mitra DUDI</label>
                <select name="mitra_id" onchange="this.form.submit()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
                    <option value="">Semua Mitra DUDI</option>
                    @foreach ($mitraList as $m)
                        <option value="{{ $m->id }}" {{ $selectedMitra === (int)$m->id ? 'selected' : '' }}>{{ $m->nama_dudi }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <section class="space-y-4">
            @forelse ($umpanBalikList as $feedback)
                @php
                    $kLower = strtolower(trim((string) $feedback->kategori));
                    $sLower = strtolower(trim((string) $feedback->status));
                    $isApresiasiAtauMasukan = in_array($kLower, ['apresiasi', 'masukan untuk sekolah', 'masukan sekolah', 'masukan_sekolah', 'masukan_untuk_sekolah'], true);
                    $badgeClass = match(true) {
                        $kLower === 'pelanggaran' => 'bg-rose-100 text-rose-800',
                        $kLower === 'apresiasi' => 'bg-emerald-100 text-emerald-800',
                        str_contains($kLower, 'masukan') => 'bg-sky-100 text-sky-800',
                        default => 'bg-amber-100 text-amber-800',
                    };
                @endphp
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $badgeClass }}">
                                    {{ ucfirst(str_replace('_', ' ', $feedback->kategori)) }}
                                </span>
                                @if ($sLower === 'baru')
                                    <span class="rounded-full bg-rose-600 px-2.5 py-0.5 text-[10px] font-extrabold text-white uppercase">Baru</span>
                                @endif
                            </div>
                            <h2 class="mt-2 text-sm font-extrabold text-slate-900">{{ $feedback->judul }}</h2>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $feedback->nama_mitra }} ·
                                @if ($feedback->siswa_id && $feedback->nama_siswa)
                                    <a href="{{ route('kepsek.siswa', ['siswa' => $feedback->siswa_id, 'periode_id' => $periodeAktif?->id]) }}#umpan-balik" class="font-semibold hover:text-sky-700 hover:underline">{{ $feedback->nama_siswa }}</a>
                                    @if($feedback->nama_jurusan) ({{ $feedback->nama_jurusan }}) @endif
                                @else
                                    Masukan umum sekolah
                                @endif
                            </p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-bold text-slate-700">
                            {{ ucfirst(str_replace('_', ' ', $feedback->status)) }}
                        </span>
                    </div>

                    @if ($feedback->tingkat)
                        <p class="mt-3 text-xs font-bold text-rose-700">Tingkat pelanggaran: <span class="capitalize">{{ $feedback->tingkat }}</span></p>
                    @endif

                    <p class="mt-3 whitespace-pre-line text-xs leading-relaxed text-slate-700">{{ $feedback->deskripsi }}</p>

                    @if ($feedback->catatan_tindak_lanjut)
                        <p class="mt-3 rounded-xl bg-sky-50 p-3 text-xs text-sky-900"><strong>Catatan tindak lanjut:</strong> {{ $feedback->catatan_tindak_lanjut }}</p>
                    @endif

                    @if ($isApresiasiAtauMasukan && ! in_array($sLower, ['sudah_dibaca', 'selesai'], true))
                        <form method="POST" action="{{ route('kepsek.feedback.update', $feedback->id) }}" class="mt-4">
                            @csrf
                            <button type="submit" class="rounded-xl bg-[#0F1E38] hover:bg-[#1E3A6D] px-4 py-2 text-xs font-bold text-white shadow-xs transition inline-flex items-center gap-1.5">
                                <i class="fa-solid fa-check-double text-sky-400"></i>
                                <span>Tandai sudah dibaca</span>
                            </button>
                        </form>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center text-sm text-slate-500">
                    Belum ada umpan balik DUDI pada periode dan filter ini.
                </div>
            @endforelse
        </section>
    </div>

    <!-- SECTION 2: REKAP PER MITRA DUDI & PER JURUSAN (PRD U6 - P2) -->
    <div id="sectionRekap" class="hidden grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-100">
                <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-building text-sky-600"></i>
                    <span>Rekap Umpan Balik per Mitra DUDI</span>
                </h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Evaluasi kemitraan industri berdasarkan apresiasi dan pelanggaran periode {{ $periodeAktif?->tahun_ajaran }}.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                            <th class="py-3 px-4">Mitra DUDI</th>
                            <th class="py-3 px-2.5 text-center text-emerald-700">Apresiasi</th>
                            <th class="py-3 px-2.5 text-center text-amber-700">Saran</th>
                            <th class="py-3 px-2.5 text-center text-rose-700">Pelanggaran</th>
                            <th class="py-3 px-2.5 text-center text-sky-700">Masukan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($rekapPerMitra as $rm)
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-3 px-4 font-extrabold text-slate-900">{{ $rm->nama_mitra }}</td>
                                <td class="py-3 px-2.5 text-center font-bold text-emerald-700">{{ $rm->apresiasi }}</td>
                                <td class="py-3 px-2.5 text-center font-semibold text-amber-700">{{ $rm->saran_perbaikan }}</td>
                                <td class="py-3 px-2.5 text-center font-bold text-rose-700">
                                    {{ $rm->pelanggaran }}
                                    @if ($rm->pelanggaran_berat > 0)
                                        <span class="text-[10px] text-rose-600">({{ $rm->pelanggaran_berat }} berat)</span>
                                    @endif
                                </td>
                                <td class="py-3 px-2.5 text-center font-semibold text-sky-700">{{ $rm->masukan_sekolah }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada data rekap per mitra.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-100">
                <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-layer-group text-sky-600"></i>
                    <span>Rekap Umpan Balik per Jurusan</span>
                </h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Perbandingan apresiasi, saran perbaikan, dan pelanggaran per kompetensi keahlian.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                            <th class="py-3 px-4">Jurusan</th>
                            <th class="py-3 px-3 text-center text-emerald-700">Apresiasi</th>
                            <th class="py-3 px-3 text-center text-amber-700">Saran</th>
                            <th class="py-3 px-3 text-center text-rose-700">Pelanggaran</th>
                            <th class="py-3 px-3 text-center">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($rekapPerJurusan as $rj)
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-3 px-4 font-extrabold text-slate-900">{{ $rj->nama_jurusan }}</td>
                                <td class="py-3 px-3 text-center font-bold text-emerald-700">{{ $rj->apresiasi }}</td>
                                <td class="py-3 px-3 text-center font-semibold text-amber-700">{{ $rj->saran_perbaikan }}</td>
                                <td class="py-3 px-3 text-center font-bold text-rose-700">
                                    {{ $rj->pelanggaran }}
                                    @if ($rj->pelanggaran_berat > 0)
                                        <span class="text-[10px] text-rose-600">({{ $rj->pelanggaran_berat }} berat)</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center font-black text-slate-900">{{ $rj->total }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada data rekap per jurusan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function switchFeedbackTab(tab) {
        const daftar = document.getElementById('sectionDaftar');
        const rekap = document.getElementById('sectionRekap');
        const btnDaftar = document.getElementById('btnTabDaftar');
        const btnRekap = document.getElementById('btnTabRekap');

        if (tab === 'rekap') {
            daftar.classList.add('hidden');
            rekap.classList.remove('hidden');
            btnRekap.className = 'px-4 py-2 rounded-xl bg-[#0F1E38] text-white text-xs font-bold shadow-sm transition';
            btnDaftar.className = 'px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold shadow-sm transition';
        } else {
            rekap.classList.add('hidden');
            daftar.classList.remove('hidden');
            btnDaftar.className = 'px-4 py-2 rounded-xl bg-[#0F1E38] text-white text-xs font-bold shadow-sm transition';
            btnRekap.className = 'px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold shadow-sm transition';
        }
    }
</script>
@endpush
