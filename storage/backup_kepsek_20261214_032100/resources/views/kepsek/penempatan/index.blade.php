@extends('kepsek.layouts.app')

@section('title', 'Persetujuan Penempatan PKL')
@section('header', 'Persetujuan Penempatan Akhir')
@section('subheader', 'Verifikasi dan sahkan daftar penempatan siswa yang telah diterima mitra DUDI dan memiliki guru pembimbing (PRD T6)')

@section('content')
<div x-data="{
    confirmBulkModal: false,
    returnModal: false,
    returnActionUrl: '',
    returnSiswaNama: '',
    openReturnModal(url, nama) {
        this.returnActionUrl = url;
        this.returnSiswaNama = nama;
        this.returnModal = true;
    }
}">
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <form method="GET" action="{{ route('kepsek.penempatan.index') }}" class="flex flex-wrap items-center gap-3">
            @if($periodeAktif)
                <input type="hidden" name="periode_id" value="{{ $periodeAktif->id }}">
            @endif

            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Filter Jurusan</label>
                <select name="jurusan" onchange="this.form.submit()"
                        class="text-sm rounded-lg border-slate-300 px-3 py-1.5 text-slate-700">
                    <option value="">Semua Jurusan</option>
                    @foreach($jurusanList as $j)
                        <option value="{{ $j->nama_jurusan }}" {{ $selectedJurusan === $j->nama_jurusan ? 'selected' : '' }}>{{ $j->nama_jurusan }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Filter Status</label>
                <select name="status" onchange="this.form.submit()"
                        class="text-sm rounded-lg border-slate-300 px-3 py-1.5 text-slate-700">
                    <option value="menunggu_kepsek" {{ $statusFilter === 'menunggu_kepsek' ? 'selected' : '' }}>Menunggu Persetujuan Kepsek</option>
                    <option value="disetujui" {{ $statusFilter === 'disetujui' ? 'selected' : '' }}>Sudah Disetujui & Terkunci</option>
                    <option value="menunggu_dudi" {{ $statusFilter === 'menunggu_dudi' ? 'selected' : '' }}>Menunggu Konfirmasi DUDI</option>
                    <option value="semua" {{ $statusFilter === 'semua' ? 'selected' : '' }}>Semua Status</option>
                </select>
            </div>
        </form>

        @if($periodeAktif && $siapDisetujuiCount > 0)
            <button type="button" @click="confirmBulkModal = true"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition">
                <span>Setujui Semua Siap Sah ({{ $siapDisetujuiCount }})</span>
            </button>
        @endif
    </div>

    <div class="mt-6 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Siswa</th>
                        <th class="px-4 py-3 text-left font-semibold">Jurusan</th>
                        <th class="px-4 py-3 text-left font-semibold">Mitra DUDI</th>
                        <th class="px-4 py-3 text-left font-semibold">Guru Pembimbing</th>
                        <th class="px-4 py-3 text-center font-semibold">Status</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($penempatanList as $item)
                        @php
                            $isMenungguKepsek = in_array($item->status, ['menunggu_kepala_sekolah', 'menunggu_kepsek'], true);
                            $isDisetujui = in_array($item->status, ['disetujui', 'disetujui_kepsek', 'disetujui_dan_terkunci'], true);
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $item->nama_siswa }}</div>
                                <div class="text-xs text-slate-500">NIS: {{ $item->nis }} • {{ $item->kelas }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $item->nama_jurusan }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $item->nama_mitra ?? '-' }}</div>
                                @if($item->nama_pimpinan_dudi)
                                    <div class="text-xs text-slate-500">Pimpinan: {{ $item->nama_pimpinan_dudi }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($item->nama_guru)
                                    <span class="text-slate-800">{{ $item->nama_guru }}</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-rose-50 text-rose-700 border border-rose-200">
                                        Belum Ditetapkan
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if($isDisetujui)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">Disetujui & Terkunci</span>
                                @elseif($isMenungguKepsek)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700">Menunggu Kepsek</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600">{{ str_replace('_', ' ', ucfirst($item->status)) }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    @if($isMenungguKepsek)
                                        <form method="POST" action="{{ route('kepsek.penempatan.approve', $item->id) }}">
                                            @csrf
                                            <button type="submit"
                                                    {{ empty($item->guru_id) ? 'disabled title=Guru_pembimbing_belum_ditetapkan' : '' }}
                                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold text-white transition {{ empty($item->guru_id) ? 'bg-slate-300 cursor-not-allowed' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                                                Setujui
                                            </button>
                                        </form>

                                        <button type="button"
                                                @click="openReturnModal('{{ route('kepsek.penempatan.return', $item->id) }}', '{{ addslashes($item->nama_siswa) }}')"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-rose-300 text-rose-700 hover:bg-rose-50">
                                            Kembalikan
                                        </button>
                                    @endif

                                    <a href="{{ route('kepsek.siswa.show', $item->id) }}"
                                       class="px-2.5 py-1.5 rounded-lg text-xs font-medium border border-slate-300 text-slate-700 hover:bg-slate-100">
                                        Detail
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                Tidak ada data penempatan sesuai filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($riwayatAudit->isNotEmpty())
        <div class="mt-6 bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-slate-900 text-sm">Riwayat Perubahan & Persetujuan Penempatan</h2>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                @foreach($riwayatAudit as $log)
                    <div class="px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <span class="font-semibold text-slate-800">{{ $log->nama_aktor ?? 'Sistem' }}</span>
                            <span class="mx-1.5 px-2 py-0.5 rounded bg-slate-100 font-mono text-[11px] text-slate-700">{{ $log->aksi }}</span>
                            <span class="text-slate-700">Siswa: <strong>{{ $log->nama_siswa }}</strong></span>
                            @if($log->alasan)
                                <div class="text-slate-500 mt-1">Catatan/Alasan: {{ $log->alasan }}</div>
                            @endif
                        </div>
                        <div class="text-slate-400 shrink-0">{{ $log->created_at }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div x-show="confirmBulkModal" style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.away="confirmBulkModal = false" class="bg-white rounded-xl max-w-md w-full p-6 shadow-xl">
            <h3 class="text-lg font-bold text-slate-900">Konfirmasi Persetujuan Massal</h3>
            <p class="mt-2 text-sm text-slate-600">
                Anda akan menyetujui dan mengunci <strong>{{ $siapDisetujuiCount }} penempatan siswa</strong>
                @if($selectedJurusan)
                    pada jurusan <strong>{{ $selectedJurusan }}</strong>
                @else
                    pada <strong>semua jurusan</strong>
                @endif
                yang telah memiliki guru pembimbing.
            </p>
            <p class="mt-2 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg p-2.5">
                Setelah disetujui, status penempatan terkunci dan langsung tampil ke siswa serta orang tua (PRD T6).
            </p>

            <form method="POST" action="{{ route('kepsek.penempatan.approve-bulk') }}" class="mt-5 flex justify-end gap-3">
                @csrf
                @if($periodeAktif)
                    <input type="hidden" name="periode_id" value="{{ $periodeAktif->id }}">
                @endif
                @if($selectedJurusan)
                    <input type="hidden" name="jurusan" value="{{ $selectedJurusan }}">
                @endif

                <button type="button" @click="confirmBulkModal = false"
                        class="px-4 py-2 rounded-lg text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-lg text-sm font-semibold bg-emerald-600 hover:bg-emerald-700 text-white">
                    Ya, Setujui & Kunci ({{ $siapDisetujuiCount }})
                </button>
            </form>
        </div>
    </div>

    <div x-show="returnModal" style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.away="returnModal = false" class="bg-white rounded-xl max-w-md w-full p-6 shadow-xl">
            <h3 class="text-lg font-bold text-slate-900">Kembalikan Penempatan</h3>
            <p class="mt-1 text-sm text-slate-600">
                Siswa: <strong x-text="returnSiswaNama"></strong>
            </p>

            <form method="POST" :action="returnActionUrl" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="alasan_pengembalian" class="block text-xs font-semibold text-slate-700 mb-1">
                        Alasan Pengembalian (Wajib) <span class="text-rose-600">*</span>
                    </label>
                    <textarea id="alasan_pengembalian" name="alasan" rows="3" required minlength="10"
                              placeholder="Contoh: Jarak mitra terlalu jauh dari domisili siswa atau pemerataan kuota guru pembimbing..."
                              class="w-full rounded-lg border-slate-300 text-sm"></textarea>
                </div>

                <div class="flex justify-end gap-3">
                    <button type="button" @click="returnModal = false"
                            class="px-4 py-2 rounded-lg text-sm font-medium border border-slate-300 text-slate-700 hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-lg text-sm font-semibold bg-rose-600 hover:bg-rose-700 text-white">
                        Kembalikan ke Admin
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
