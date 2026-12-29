@extends('layouts.kepsek')

@section('title', 'Dashboard Eksekutif Kepala Sekolah - PKL.ID')

@section('content')
<div class="space-y-6">

    <!-- HEADER EKSEKUTIF -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 font-medium mb-1">
                <span>Beranda Eksekutif</span>
                <span>/</span>
                <span class="text-slate-800 font-semibold">Ringkasan Sekolah</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Dashboard Monitoring PKL Sekolah</h1>
            <p class="text-xs text-slate-500 mt-1">
                @if($periodeAktif)
                    Periode Aktif: <strong class="text-slate-800">TA {{ $periodeAktif->tahun_ajaran }}</strong>
                    ({{ \Illuminate\Support\Carbon::parse($periodeAktif->tanggal_mulai)->translatedFormat('d M Y') }} s.d. {{ \Illuminate\Support\Carbon::parse($periodeAktif->tanggal_selesai)->translatedFormat('d M Y') }})
                @else
                    Belum ada periode PKL aktif pada sistem.
                @endif
            </p>
        </div>

        @if($periodeAktif && ($statusPenempatan['menunggu_kepala_sekolah'] ?? 0) > 0)
            <a href="{{ route('kepsek.penempatan', ['periode_id' => $periodeAktif->id]) }}"
               class="px-5 py-3 rounded-xl bg-[#0F1E38] hover:bg-[#1E3A6D] text-white text-xs font-bold shadow-md transition flex items-center gap-2 self-start sm:self-auto">
                <i class="fa-solid fa-stamp text-sky-400"></i>
                <span>Tinjau Pengesahan ({{ $statusPenempatan['menunggu_kepala_sekolah'] }})</span>
            </a>
        @endif
    </div>

    @if(! $periodeAktif)
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
            Belum ada data periode PKL yang tersedia untuk ditampilkan.
        </div>
    @else
        <!-- 4 KARTU STATISTIK UTAMA (DIBATASI PERIODE TERPILIH) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm space-y-1">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Peserta PKL Periode Ini</span>
                    <i class="fa-solid fa-user-graduate text-sky-600 text-xs"></i>
                </div>
                <div class="text-2xl font-black text-slate-900">{{ $statusPenempatan['total_siswa'] }} <span class="text-xs font-bold text-slate-400">Siswa</span></div>
                <div class="text-[11px] text-slate-500 font-medium flex flex-wrap gap-x-3 gap-y-0.5 pt-1">
                    <span class="text-emerald-700 font-bold"><i class="fa-solid fa-circle-check text-[9px]"></i> {{ $statusPenempatan['disetujui'] }} Sah</span>
                    <span class="text-amber-700 font-bold">{{ $statusPenempatan['menunggu_kepala_sekolah'] }} Menunggu Kepsek</span>
                    <span>{{ $statusPenempatan['menunggu_dudi'] + $statusPenempatan['belum_ditempatkan'] }} Proses</span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm space-y-1">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-sky-700 uppercase tracking-wider">Kuota Mitra Terisi</span>
                    <span class="text-[11px] font-extrabold text-sky-700">{{ $kuotaTotal['persen'] }}%</span>
                </div>
                <div class="text-2xl font-black text-slate-900">
                    {{ $kuotaTotal['terisi'] }}<span class="text-sm font-bold text-slate-400"> / {{ $kuotaTotal['kuota'] }} Kursi</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                    <div class="bg-sky-600 h-1.5 rounded-full" style="width: {{ min(100, $kuotaTotal['persen']) }}%"></div>
                </div>
                <span class="text-[11px] text-slate-500 font-medium block pt-0.5">Sisa kuota tersedia: <strong class="text-slate-800">{{ $kuotaTotal['sisa'] }} kursi</strong></span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm space-y-1">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-emerald-700 uppercase tracking-wider">Kehadiran Hari Ini</span>
                    <i class="fa-solid fa-fingerprint text-emerald-600 text-xs"></i>
                </div>
                <div class="text-2xl font-black text-emerald-700">
                    {{ $kehadiranHariIni['hadir'] }} <span class="text-xs font-bold text-slate-400">/ {{ $kehadiranHariIni['total'] }} Aktif</span>
                </div>
                <div class="text-[11px] text-slate-500 font-medium flex gap-3 pt-1">
                    <span>Sakit: <strong class="text-amber-700">{{ $kehadiranHariIni['sakit'] }}</strong></span>
                    <span>Izin: <strong class="text-amber-700">{{ $kehadiranHariIni['izin'] }}</strong></span>
                    <span>Belum: <strong class="text-rose-600">{{ $kehadiranHariIni['belum'] }}</strong></span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm space-y-1">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-indigo-700 uppercase tracking-wider">Kepatuhan Logbook</span>
                    <i class="fa-solid fa-book-open text-indigo-600 text-xs"></i>
                </div>
                <div class="text-2xl font-black text-indigo-700">
                    {{ $kepatuhanLogbook['persentase_kepatuhan'] }}%
                </div>
                <span class="text-[11px] text-slate-500 font-medium block pt-1">
                    <strong class="text-slate-800">{{ $kepatuhanLogbook['total_terkirim'] }}</strong> dari {{ $kepatuhanLogbook['total_seharusnya'] }} hari kerja
                    ({{ $kepatuhanLogbook['total_belum_diisi'] }} belum diisi)
                </span>
            </div>
        </div>

        <!-- BARIS 2: DAFTAR PERLU PERHATIAN (L5, K2, U2) & LAPORAN PELANGGARAN BER-BADGE BARU -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- KIRI (7 KOLOM): SISWA PERLU PERHATIAN -->
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col">
                <div class="p-5 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                            <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                            <span>Siswa Perlu Perhatian Khusus (PRD L5, K2, U2)</span>
                        </h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Sakit/kendala hari ini, absen check-in/logbook berturut-turut, serta pelanggaran aktif/berat.</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200 shrink-0">
                        {{ $perluPerhatian->count() }} Siswa
                    </span>
                </div>

                <div class="divide-y divide-slate-100 max-h-[420px] overflow-y-auto">
                    @forelse($perluPerhatian as $item)
                        <div class="p-4 hover:bg-slate-50/70 transition flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('kepsek.siswa', ['siswa' => $item->siswa_id, 'periode_id' => $periodeAktif->id]) }}"
                                       class="text-xs font-extrabold text-slate-900 hover:text-sky-700 hover:underline">
                                        {{ $item->nama_siswa }}
                                    </a>
                                    <span class="text-[10px] font-semibold text-slate-500">NIS {{ $item->nis }} • {{ $item->nama_jurusan }}</span>
                                </div>
                                <p class="text-[11px] text-slate-500 font-medium">
                                    Mitra: <strong class="text-slate-700">{{ $item->nama_mitra ?? '-' }}</strong> • Pembimbing: {{ $item->nama_guru ?? '-' }}
                                </p>
                                <div class="flex flex-wrap gap-1.5 pt-1">
                                    @foreach($item->alasan as $tag)
                                        @php
                                            $badgeStyle = match($tag['warna']) {
                                                'red'    => 'bg-rose-50 text-rose-700 border-rose-200',
                                                'orange' => 'bg-orange-50 text-orange-800 border-orange-200',
                                                default  => 'bg-amber-50 text-amber-800 border-amber-200',
                                            };
                                        @endphp
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border {{ $badgeStyle }}">
                                            {{ $tag['label'] }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>

                            <a href="{{ route('kepsek.siswa', ['siswa' => $item->siswa_id, 'periode_id' => $periodeAktif->id]) }}"
                               class="shrink-0 px-3 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-xs transition inline-flex items-center gap-1.5 self-start sm:self-center">
                                <span>Detail Siswa</span>
                                <i class="fa-solid fa-arrow-right text-[10px] text-slate-400"></i>
                            </a>
                        </div>
                    @empty
                        <div class="p-10 text-center text-xs text-slate-400 font-medium">
                            <i class="fa-solid fa-circle-check text-emerald-500 text-lg block mb-2"></i>
                            Seluruh siswa dalam kondisi terpantau baik pada periode ini.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- KANAN (5 KOLOM): REKAP & DAFTAR PELANGGARAN BER-BADGE BARU -->
            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col">
                <div class="p-5 border-b border-slate-100 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                            <i class="fa-solid fa-shield-halved text-rose-600"></i>
                            <span>Pelanggaran Siswa di DUDI</span>
                        </h2>
                        @if($pelanggaranStats['baru'] > 0)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-600 text-white uppercase tracking-wide">
                                {{ $pelanggaranStats['baru'] }} Baru
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-xl bg-amber-50 border border-amber-200/70 p-2.5">
                            <div class="text-lg font-black text-amber-800">{{ $pelanggaranStats['ringan'] }}</div>
                            <div class="text-[10px] font-bold uppercase text-amber-700">Ringan</div>
                        </div>
                        <div class="rounded-xl bg-orange-50 border border-orange-200/70 p-2.5">
                            <div class="text-lg font-black text-orange-800">{{ $pelanggaranStats['sedang'] }}</div>
                            <div class="text-[10px] font-bold uppercase text-orange-700">Sedang</div>
                        </div>
                        <div class="rounded-xl bg-rose-50 border border-rose-200/70 p-2.5">
                            <div class="text-lg font-black text-rose-800">{{ $pelanggaranStats['berat'] }}</div>
                            <div class="text-[10px] font-bold uppercase text-rose-700">Berat</div>
                        </div>
                    </div>
                </div>

                <div class="divide-y divide-slate-100 flex-1 max-h-[330px] overflow-y-auto">
                    @forelse($pelanggaranBaru as $pel)
                        @php
                            $tLower = strtolower((string) ($pel->tingkat ?? 'ringan'));
                            $sLower = strtolower((string) ($pel->status ?? ''));
                        @endphp
                        <div class="p-4 text-xs hover:bg-slate-50/70 transition space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <a href="{{ route('kepsek.siswa', ['siswa' => $pel->siswa_id, 'periode_id' => $periodeAktif->id]) }}#umpan-balik"
                                   class="font-extrabold text-slate-900 hover:text-sky-700 hover:underline">
                                    {{ $pel->nama_siswa }}
                                </a>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    @if($sLower === 'baru')
                                        <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white font-extrabold text-[9px] uppercase tracking-wider">Baru</span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded-full font-extrabold uppercase text-[9px] border {{ $tLower === 'berat' ? 'bg-rose-50 text-rose-700 border-rose-200' : ($tLower === 'sedang' ? 'bg-orange-50 text-orange-700 border-orange-200' : 'bg-amber-50 text-amber-700 border-amber-200') }}">
                                        {{ $pel->tingkat ?? 'Ringan' }}
                                    </span>
                                </div>
                            </div>
                            <div class="text-[11px] text-slate-500 font-medium">{{ $pel->nama_mitra }} • {{ $pel->nama_jurusan }}</div>
                            <p class="text-slate-700 text-[11px] leading-relaxed line-clamp-2">
                                <strong>{{ $pel->judul }}:</strong> {{ $pel->isi }}
                            </p>
                        </div>
                    @empty
                        <div class="p-8 text-center text-xs text-slate-400 font-medium">
                            Belum ada laporan pelanggaran pada periode ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- BARIS 3: GRAFIK TREN MINGGUAN KEPATUHAN LOGBOOK & KEHADIRAN (P2) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-chart-line text-sky-600"></i>
                        <span>Grafik Tren Mingguan: Kepatuhan Logbook & Kehadiran</span>
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Persentase mingguan dihitung terhadap total hari kerja seluruh siswa penempatan aktif.</p>
                </div>
                <form method="GET" action="{{ route('kepsek.dashboard') }}" class="flex items-center gap-2">
                    <input type="hidden" name="periode_id" value="{{ $periodeAktif->id }}">
                    <select name="jurusan" onchange="this.form.submit()"
                            class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-sky-500">
                        <option value="">Semua Kompetensi Keahlian</option>
                        @foreach($jurusanList as $j)
                            @php($namaJur = is_object($j) ? $j->nama_jurusan : $j)
                            <option value="{{ $namaJur }}" {{ $selectedJurusan === $namaJur ? 'selected' : '' }}>{{ $namaJur }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="h-64">
                <canvas id="trenPklChart"></canvas>
            </div>
        </div>

        <!-- BARIS 4: SEBARAN SISWA PER JURUSAN & KETERISIAN KUOTA PER MITRA & JURUSAN -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-100">
                    <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-layer-group text-sky-600"></i>
                        <span>Sebaran Peserta per Kompetensi Keahlian</span>
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Mencakup seluruh status penempatan pada periode {{ $periodeAktif->tahun_ajaran }}.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                                <th class="py-3 px-4">Jurusan</th>
                                <th class="py-3 px-3 text-center">Total</th>
                                <th class="py-3 px-3 text-center text-emerald-700">Disetujui</th>
                                <th class="py-3 px-3 text-center text-sky-700">Proses</th>
                                <th class="py-3 px-3 text-center">Belum</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($rekapJurusan as $rj)
                                <tr class="hover:bg-slate-50/60 transition">
                                    <td class="py-3 px-4 font-extrabold text-slate-900">{{ $rj->nama }}</td>
                                    <td class="py-3 px-3 text-center font-black">{{ $rj->total_peserta }}</td>
                                    <td class="py-3 px-3 text-center font-bold text-emerald-700">{{ $rj->disetujui }}</td>
                                    <td class="py-3 px-3 text-center font-semibold text-sky-700">{{ $rj->dalam_proses }}</td>
                                    <td class="py-3 px-3 text-center text-slate-500">{{ $rj->belum_ditempatkan }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-slate-400">Belum ada data peserta pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-100">
                    <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-building text-sky-600"></i>
                        <span>Keterisian Kuota per Mitra DUDI & Jurusan</span>
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Perbandingan kuota tersedia dengan penempatan terisi pada periode aktif.</p>
                </div>
                <div class="overflow-x-auto max-h-80 overflow-y-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider sticky top-0">
                            <tr>
                                <th class="py-3 px-4">Mitra DUDI</th>
                                <th class="py-3 px-3">Jurusan</th>
                                <th class="py-3 px-3 text-center">Terisi / Kuota</th>
                                <th class="py-3 px-3 text-center">Sisa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($kuotaPerMitra as $km)
                                <tr class="hover:bg-slate-50/60 transition">
                                    <td class="py-3 px-4 font-extrabold text-slate-900">{{ $km->nama_mitra }}</td>
                                    <td class="py-3 px-3 font-medium text-slate-600">{{ $km->nama_jurusan }}</td>
                                    <td class="py-3 px-3 text-center font-bold">
                                        {{ $km->terisi }} / {{ $km->kuota }}
                                        <span class="text-slate-400 font-normal">({{ $km->persen }}%)</span>
                                    </td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $km->sisa === 0 ? 'bg-slate-100 text-slate-500' : 'bg-sky-50 text-sky-700 border border-sky-200' }}">
                                            {{ $km->sisa }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8 text-center text-slate-400">Belum ada kuota mitra yang diatur untuk periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
@if($periodeAktif)
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('trenPklChart');
        if (!ctx || typeof Chart === 'undefined') return;

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: @json($trenData['labels']),
                datasets: [
                    {
                        label: 'Kepatuhan Logbook (%)',
                        data: @json($trenData['logbook']),
                        borderColor: '#0284c7',
                        backgroundColor: 'rgba(2, 132, 199, 0.1)',
                        tension: 0.3,
                        fill: true
                    },
                    {
                        label: 'Kehadiran Hadir (%)',
                        data: @json($trenData['kehadiran']),
                        borderColor: '#059669',
                        backgroundColor: 'rgba(5, 150, 105, 0.1)',
                        tension: 0.3,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, max: 100, ticks: { callback: val => val + '%' } }
                }
            }
        });
    });
</script>
@endif
@endpush
