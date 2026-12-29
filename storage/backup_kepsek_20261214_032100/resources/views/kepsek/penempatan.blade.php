@extends('layouts.kepsek')

@section('title', 'Persetujuan Penempatan Siswa (T6) - Portal Kepala Sekolah')

@section('content')
<div class="space-y-6">

    <!-- HEADER & AKSI UTAMA -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 font-medium mb-1">
                <span>Beranda Eksekutif</span>
                <span>/</span>
                <span class="text-slate-800 font-semibold">Persetujuan Penempatan</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Persetujuan Daftar Akhir Penempatan (T6)</h1>
            <p class="text-xs text-slate-500 mt-1">Pengesahan resmi Kepala Sekolah untuk penempatan yang telah dikonfirmasi mitra DUDI dan memiliki guru pembimbing.</p>
            <p class="mt-1 text-xs font-bold text-slate-700">Periode: {{ $periodeAktif?->tahun_ajaran ?? 'Belum ada periode PKL' }}</p>
        </div>

        @if ($periodeAktif && $siapDisetujuiCount > 0)
            <button type="button" onclick="openBulkModal()"
                    class="px-5 py-3 rounded-xl bg-[#0F1E38] hover:bg-[#1E3A6D] text-white text-xs font-bold shadow-md transition flex items-center gap-2 self-start sm:self-auto">
                <i class="fa-solid fa-stamp text-sky-400"></i>
                <span>Setujui Semua Siap Sah{{ $selectedJurusan ? ' (' . $selectedJurusan . ')' : '' }} ({{ $siapDisetujuiCount }})</span>
            </button>
        @endif
    </div>

    @if (session('status'))
        <div role="status" class="flex items-center gap-3 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold shadow-sm">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="flex items-center gap-3 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold shadow-sm">
            <i class="fa-solid fa-triangle-exclamation text-rose-600 text-base"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold shadow-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 3 KARTU STATISTIK PENEMPATAN -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm space-y-1">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Penempatan Diajukan</span>
            <div class="text-2xl font-black text-slate-900">{{ $stats['total'] }}</div>
            <span class="text-[11px] text-slate-500 font-medium">Siswa terploting pada periode ini</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm space-y-1">
            <span class="text-[10px] font-bold text-emerald-700 uppercase tracking-wider block">Disahkan Kepala Sekolah</span>
            <div class="text-2xl font-black text-emerald-700">{{ $stats['disetujui'] }}</div>
            <span class="text-[11px] text-emerald-600 font-bold">Penempatan resmi, aktif & terkunci</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm space-y-1">
            <span class="text-[10px] font-bold text-amber-700 uppercase tracking-wider block">Menunggu Pengesahan</span>
            <div class="text-2xl font-black {{ $stats['menunggu'] > 0 ? 'text-amber-600' : 'text-slate-900' }}">{{ $stats['menunggu'] }}</div>
            <span class="text-[11px] text-slate-500 font-medium">Siap disahkan: <strong>{{ $siapDisetujuiCount }}</strong> (guru pembimbing terisi)</span>
        </div>
    </div>

    <!-- FILTER & DAFTAR TABEL -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <!-- Filter Bar -->
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
            <form method="GET" action="{{ route('kepsek.penempatan') }}" class="flex flex-wrap items-center gap-2">
                @if($periodeAktif)
                    <input type="hidden" name="periode_id" value="{{ $periodeAktif->id }}">
                @endif

                <select name="jurusan" onchange="this.form.submit()" class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-sky-500">
                    <option value="">Semua Kompetensi Keahlian</option>
                    @foreach ($jurusanList as $jur)
                        <option value="{{ $jur }}" {{ $selectedJurusan === $jur ? 'selected' : '' }}>{{ $jur }}</option>
                    @endforeach
                </select>

                <select name="status" onchange="this.form.submit()" class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-sky-500">
                    <option value="menunggu_persetujuan" {{ in_array($statusFilter, ['menunggu_persetujuan', 'menunggu_kepsek'], true) ? 'selected' : '' }}>Menunggu Persetujuan Kepsek</option>
                    <option value="disetujui" {{ $statusFilter === 'disetujui' ? 'selected' : '' }}>Disahkan Resmi</option>
                    <option value="menunggu_dudi" {{ $statusFilter === 'menunggu_dudi' ? 'selected' : '' }}>Menunggu Konfirmasi DUDI</option>
                    <option value="semua" {{ $statusFilter === 'semua' ? 'selected' : '' }}>Semua Status</option>
                </select>

                @if ($selectedJurusan || $statusFilter !== 'menunggu_persetujuan')
                    <a href="{{ route('kepsek.penempatan', $periodeAktif ? ['periode_id' => $periodeAktif->id] : []) }}" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-500 hover:text-slate-800">
                        Reset Filter
                    </a>
                @endif
            </form>

            <span class="text-xs font-semibold text-slate-500">
                Menampilkan {{ $penempatanList->count() }} data
            </span>
        </div>

        <!-- Tabel Penempatan Siswa -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                        <th class="py-3 px-4">No</th>
                        <th class="py-3 px-4">Nama Siswa & NIS</th>
                        <th class="py-3 px-4">Jurusan</th>
                        <th class="py-3 px-4">Mitra DUDI & Lokasi</th>
                        <th class="py-3 px-4">Guru Pembimbing</th>
                        <th class="py-3 px-4">Status Pengesahan (T6)</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($penempatanList as $index => $pen)
                        @php
                            $isMenungguKepsek = in_array($pen->status, ['menunggu_persetujuan', 'menunggu_kepala_sekolah', 'menunggu_kepsek'], true);
                            $isDisetujui = in_array($pen->status, ['disetujui', 'disetujui_kepsek', 'disetujui_dan_terkunci'], true);
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3.5 px-4 font-bold text-slate-400">{{ $index + 1 }}</td>
                            <td class="py-3.5 px-4">
                                <a href="{{ route('kepsek.siswa', ['siswa' => $pen->siswa_id, 'periode_id' => $periodeAktif?->id]) }}" class="font-extrabold text-slate-900 block hover:text-sky-700 hover:underline">{{ $pen->nama_siswa }}</a>
                                <span class="text-[10px] text-slate-500 font-medium">NIS: {{ $pen->nis ?? '-' }} • Kelas {{ $pen->kelas ?? 'XII' }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-bold text-slate-800">{{ $pen->nama_jurusan }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-extrabold text-slate-900 block">{{ $pen->nama_mitra ?? 'Belum ditetapkan' }}</span>
                                <span class="text-[10px] text-slate-500 block truncate max-w-xs">{{ $pen->alamat_mitra ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($pen->nama_guru)
                                    <span class="font-semibold text-slate-800">{{ $pen->nama_guru }}</span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i class="fa-solid fa-circle-exclamation text-[9px]"></i> Belum Ditetapkan
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if ($isDisetujui)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fa-solid fa-check text-[9px]"></i> Disahkan Resmi
                                    </span>
                                    @if ($pen->disetujui_pada)
                                        <span class="block text-[9px] text-slate-400 mt-0.5">
                                            {{ \Illuminate\Support\Carbon::parse($pen->disetujui_pada)->translatedFormat('d M Y') }}
                                        </span>
                                    @endif
                                @elseif ($pen->status === 'menunggu_dudi')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold bg-sky-50 text-sky-800 border border-sky-200">
                                        <i class="fa-solid fa-hourglass-half text-[9px]"></i> Menunggu Konfirmasi DUDI
                                    </span>
                                @elseif ($isMenungguKepsek)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-800 border border-amber-200">
                                        <i class="fa-solid fa-clock text-[9px]"></i> Menunggu Persetujuan
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-600">
                                        {{ ucfirst(str_replace('_', ' ', $pen->status)) }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    @if ($isMenungguKepsek)
                                        <form action="{{ route('kepsek.penempatan.setujui') }}" method="POST" onsubmit="return confirm('Sahkan penempatan {{ addslashes($pen->nama_siswa) }}?')">
                                            @csrf
                                            <input type="hidden" name="action" value="single">
                                            <input type="hidden" name="penempatan_id" value="{{ $pen->id }}">
                                            <button type="submit"
                                                    {{ empty($pen->guru_id) ? 'disabled title=Guru_pembimbing_belum_ditetapkan' : '' }}
                                                    class="px-3 py-1.5 rounded-lg font-bold text-xs shadow-xs transition inline-flex items-center gap-1.5 {{ empty($pen->guru_id) ? 'bg-slate-200 text-slate-400 cursor-not-allowed' : 'bg-[#0F1E38] hover:bg-[#1E3A6D] text-white' }}">
                                                <i class="fa-solid fa-check text-sky-400"></i> Sahkan
                                            </button>
                                        </form>

                                        <button type="button"
                                                onclick="openReturnModal('{{ route('kepsek.penempatan.kembalikan', $pen->id) }}', '{{ addslashes($pen->nama_siswa) }}')"
                                                class="px-3 py-1.5 rounded-lg bg-white border border-rose-200 hover:bg-rose-50 text-rose-700 font-bold text-xs transition inline-flex items-center gap-1">
                                            <i class="fa-solid fa-rotate-left"></i> Kembalikan
                                        </button>
                                    @elseif ($isDisetujui)
                                        <span class="text-emerald-600 font-bold text-xs"><i class="fa-solid fa-circle-check"></i> Sah</span>
                                    @else
                                        <span class="text-slate-400 font-semibold text-[10px]">Menunggu proses</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-10 text-slate-400 font-medium">
                                Tidak ada data penempatan yang sesuai dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- RIWAYAT PERUBAHAN & PENGESAHAN PENEMPATAN -->
    @if($riwayatAudit->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-100">
                <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-sky-600"></i>
                    <span>Riwayat Perubahan & Pengesahan Penempatan</span>
                </h2>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                @foreach($riwayatAudit as $log)
                    <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <span class="font-extrabold text-slate-900">{{ $log->nama_aktor ?? 'Sistem' }}</span>
                            <span class="mx-1.5 px-2 py-0.5 rounded bg-slate-100 font-mono text-[10px] font-bold text-slate-700">{{ $log->aksi }}</span>
                            <span class="text-slate-700">Siswa: <strong>{{ $log->nama_siswa }}</strong></span>
                            @if($log->alasan)
                                <p class="text-slate-600 mt-1 text-[11px]"><strong>Alasan / Catatan:</strong> {{ $log->alasan }}</p>
                            @endif
                        </div>
                        <div class="text-[11px] text-slate-400 font-medium shrink-0">{{ $log->created_at }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- MODAL KONFIRMASI SETUJUI SEMUA -->
    <div id="confirmBulkModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4">
        <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-stamp text-sky-600"></i>
                    <span>Konfirmasi Pengesahan Massal</span>
                </h3>
                <button type="button" onclick="closeBulkModal()" class="text-slate-400 hover:text-slate-700">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <p class="text-xs text-slate-600 leading-relaxed">
                Anda akan mengesahkan dan mengunci <strong class="text-slate-900">{{ $siapDisetujuiCount }} penempatan siswa</strong>
                @if($selectedJurusan)
                    khusus jurusan <strong class="text-slate-900">{{ $selectedJurusan }}</strong>
                @else
                    pada <strong class="text-slate-900">seluruh jurusan</strong>
                @endif
                yang telah memiliki guru pembimbing.
            </p>
            <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-[11px] text-amber-800 font-medium">
                Setelah disahkan, penempatan akan terkunci dan langsung ditampilkan ke siswa serta orang tua (PRD T6).
            </div>

            <form method="POST" action="{{ route('kepsek.penempatan.setujui') }}" class="flex justify-end gap-2 pt-2">
                @csrf
                <input type="hidden" name="action" value="all">
                @if($periodeAktif)
                    <input type="hidden" name="periode_id" value="{{ $periodeAktif->id }}">
                @endif
                @if($selectedJurusan)
                    <input type="hidden" name="jurusan" value="{{ $selectedJurusan }}">
                @endif

                <button type="button" onclick="closeBulkModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#0F1E38] hover:bg-[#1E3A6D] text-white text-xs font-bold shadow-sm">
                    Ya, Sahkan Semua ({{ $siapDisetujuiCount }})
                </button>
            </form>
        </div>
    </div>

    <!-- MODAL KEMBALIKAN PENEMPATAN DENGAN ALASAN -->
    <div id="returnModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4">
        <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-rotate-left text-rose-600"></i>
                    <span>Kembalikan Penempatan ke Admin</span>
                </h3>
                <button type="button" onclick="closeReturnModal()" class="text-slate-400 hover:text-slate-700">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <p class="text-xs text-slate-600">
                Siswa: <strong id="returnSiswaName" class="text-slate-900">-</strong>
            </p>

            <form id="returnForm" method="POST" action="" class="space-y-4">
                @csrf
                <div>
                    <label for="alasanReturn" class="block text-xs font-bold text-slate-700 mb-1">
                        Alasan Pengembalian (Wajib) <span class="text-rose-600">*</span>
                    </label>
                    <textarea id="alasanReturn" name="alasan" rows="3" required minlength="10"
                              placeholder="Tuliskan alasan pengembalian minimal 10 karakter (misal: pemerataan beban guru pembimbing atau kesesuaian lokasi mitra)..."
                              class="w-full rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-800 focus:bg-white focus:border-sky-500 focus:outline-none"></textarea>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeReturnModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-sm">
                        Kirim & Kembalikan
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function openBulkModal() {
        const el = document.getElementById('confirmBulkModal');
        el.classList.remove('hidden');
        el.classList.add('flex');
    }
    function closeBulkModal() {
        const el = document.getElementById('confirmBulkModal');
        el.classList.add('hidden');
        el.classList.remove('flex');
    }
    function openReturnModal(actionUrl, siswaNama) {
        document.getElementById('returnForm').action = actionUrl;
        document.getElementById('returnSiswaName').textContent = siswaNama;
        document.getElementById('alasanReturn').value = '';
        const el = document.getElementById('returnModal');
        el.classList.remove('hidden');
        el.classList.add('flex');
    }
    function closeReturnModal() {
        const el = document.getElementById('returnModal');
        el.classList.add('hidden');
        el.classList.remove('flex');
    }
</script>
@endpush
