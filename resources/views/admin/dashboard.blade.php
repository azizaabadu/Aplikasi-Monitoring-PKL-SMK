@extends('layouts.admin')

@section('title', 'Dashboard Admin - PKL.ID')

@section('content')
@php
  $penempatanPct = $totalSiswa > 0 ? min(100, max(0, round(($penempatanDisetujui / $totalSiswa) * 100, 1))) : 0;
  $kuotaPct = $totalKuotaDudi > 0 ? min(100, max(0, round(($kuotaTerpakai / $totalKuotaDudi) * 100, 1))) : 0;
  $hadirPct = $expectedStudentsToday > 0 ? min(100, max(0, round(($hadirToday / $expectedStudentsToday) * 100, 1))) : 0;
@endphp

<div class="space-y-6">
  @if (session('status'))
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">{{ session('status') }}</div>
  @endif

  <!-- Breadcrumb & Periode Aktif -->
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-2 text-[11px] text-slate-500 font-medium">
      <i class="fa-solid fa-house text-[10px] text-slate-400"></i>
      <span class="font-bold text-slate-800">Dashboard Sekolah</span>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-extrabold tracking-wide">
        <i class="fa-solid fa-circle text-[7px] text-emerald-500"></i>
        PERIODE {{ $periodeAktif?->status ? strtoupper($periodeAktif->status) : 'BELUM DIATUR' }}: {{ $periodeAktif?->tahun_ajaran ?? 'Belum ada periode' }}
      </span>
      <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-[10px] font-extrabold transition">
        <i class="fa-solid fa-rotate text-[10px] text-sky-600"></i>
        <span>Segarkan Data</span>
      </a>
    </div>
  </div>

  <!-- Hero Header & Aksi Cepat -->
  <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-5">
    <div class="space-y-2 max-w-2xl">
      <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-sky-50 border border-sky-200/80 text-sky-700 text-[10px] font-extrabold uppercase tracking-wider">
        <i class="fa-solid fa-gauge-high text-[10px]"></i>
        RINGKASAN EKSEKUTIF PKL SEKOLAH
      </span>
      <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight leading-snug">
        Dashboard Monitoring Praktik Kerja Lapangan (PKL)
      </h1>
      <p class="text-xs text-slate-500 leading-relaxed">
        Pantau status penempatan siswa, kuota mitra DUDI per jurusan, kehadiran check-in harian, kepatuhan logbook, laporan pelanggaran DUDI, akun pengguna, serta rekap penilaian akhir dalam satu tempat.
      </p>
    </div>

    <div class="grid w-full shrink-0 grid-cols-1 gap-2 min-[420px]:grid-cols-2 lg:w-64">
      <a href="{{ route('admin.accounts.create') }}" class="col-span-1 flex min-h-11 items-center justify-center gap-2 rounded-xl bg-sky-600 px-4 py-2 text-center text-[11px] font-extrabold text-white shadow-xs transition hover:bg-sky-700 min-[420px]:col-span-2">
        <i class="fa-solid fa-user-plus text-xs"></i>
        <span>Tambah Akun Pengguna</span>
      </a>

      <button type="button" data-open-modal="modalNotifikasiSekolah" class="flex min-h-11 items-center justify-center gap-2 rounded-xl border border-sky-200 bg-sky-50 px-3 py-2 text-center text-[11px] font-bold text-sky-900 transition hover:bg-sky-100">
        <i class="fa-solid fa-bell text-sky-700"></i>
        <span>Kirim Pemberitahuan</span>
      </button>

      <a href="{{ route('admin.laporan.dashboard') }}" class="flex min-h-11 items-center justify-center gap-2 rounded-xl border border-sky-200 bg-sky-50 px-3 py-2 text-center text-[11px] font-bold text-sky-900 transition hover:bg-sky-100">
        <i class="fa-solid fa-file-arrow-down text-sky-700"></i>
        <span>Unduh Ringkasan PKL</span>
      </a>

      <a href="{{ route('admin.periode-pkl.page') }}" class="col-span-1 mt-1 flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-[#13294B] px-4 py-2.5 text-center text-[11px] font-extrabold text-white shadow-xs transition hover:bg-[#1E3F73] min-[420px]:col-span-2">
        <i class="fa-solid fa-arrow-right text-xs text-sky-300"></i>
        <span>Atur Tahun Ajaran PKL</span>
      </a>
    </div>
  </div>

  @if ($totalSiswa === 0 && $periodeAktif === null && $rekapJurusan->isEmpty())
    <p class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">Belum ada data PKL di sekolah ini; atur periode dan jurusan, lalu tambahkan akun melalui Manajemen Akun.</p>
  @endif

  <!-- 4 KPI Utama Sesuai PRD 5.8 -->
  <div class="grid grid-cols-2 gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:gap-4">
    <!-- Penempatan Disetujui -->
    <div class="min-w-0 space-y-2 rounded-2xl border border-slate-200/90 bg-white p-3 shadow-xs sm:space-y-3 sm:p-5">
      <div class="flex items-start justify-between gap-2">
        <span class="text-[10px] font-bold leading-4 text-slate-500 sm:text-[11px]">Penempatan Disetujui</span>
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-xs text-sky-600 sm:h-9 sm:w-9 sm:text-sm">
          <i class="fa-solid fa-user-check"></i>
        </span>
      </div>
      <div class="flex items-baseline gap-1.5">
        <span class="text-2xl font-black text-slate-900 sm:text-3xl">{{ $penempatanDisetujui }}</span>
        <span class="text-xs font-semibold text-slate-400">/ {{ $totalSiswa }} Siswa</span>
      </div>
      <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[9px] leading-4 text-slate-500 sm:justify-between sm:text-[10px]">
        <span>Menunggu persetujuan: <strong class="text-amber-600">{{ $penempatanMenunggu }}</strong></span>
        <span>Belum ditempatkan: <strong class="text-rose-600">{{ $siswaBelumDitempatkan }}</strong></span>
      </div>
      <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
        <div data-kpi-width="{{ $penempatanPct }}" class="h-full rounded-full bg-[#13294B] transition-[width]"></div>
      </div>
    </div>

    <!-- Kuota Mitra Terisi -->
    <div class="min-w-0 space-y-2 rounded-2xl border border-slate-200/90 bg-white p-3 shadow-xs sm:space-y-3 sm:p-5">
      <div class="flex items-start justify-between gap-2">
        <span class="text-[10px] font-bold leading-4 text-slate-500 sm:text-[11px]">Kuota Mitra DUDI Terisi</span>
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-xs text-emerald-600 sm:h-9 sm:w-9 sm:text-sm">
          <i class="fa-solid fa-building"></i>
        </span>
      </div>
      <div class="flex items-baseline gap-1.5">
        <span class="text-2xl font-black text-slate-900 sm:text-3xl">{{ $kuotaTerpakai }}</span>
        <span class="text-[10px] font-bold text-emerald-600 sm:text-xs">/ {{ $totalKuotaDudi }} Kursi ({{ $totalDudi }} Mitra)</span>
      </div>
      <div class="text-[9px] leading-4 text-slate-500 sm:text-[10px]">Sisa kuota tersedia: <strong class="text-slate-800">{{ max(0, $totalKuotaDudi - $kuotaTerpakai) }} kursi</strong> lintas jurusan</div>
      <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
        <div data-kpi-width="{{ $kuotaPct }}" class="h-full rounded-full bg-emerald-500 transition-[width]"></div>
      </div>
    </div>

    <!-- Kehadiran & Kepatuhan Logbook Hari Ini -->
    <div class="min-w-0 space-y-2 rounded-2xl border border-slate-200/90 bg-white p-3 shadow-xs sm:space-y-3 sm:p-5">
      <div class="flex items-start justify-between gap-2">
        <span class="text-[10px] font-bold leading-4 text-slate-500 sm:text-[11px]">Kehadiran &amp; Logbook Hari Ini</span>
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-xs text-teal-600 sm:h-9 sm:w-9 sm:text-sm">
          <i class="fa-solid fa-clipboard-check"></i>
        </span>
      </div>
      <div class="flex items-baseline gap-1.5">
        <span class="text-2xl font-black text-slate-900 sm:text-3xl">{{ $hadirPct }}%</span>
        <span class="text-[10px] font-semibold text-slate-400 sm:text-xs">Hadir Check-in</span>
      </div>
      <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[9px] leading-4 text-slate-500 sm:justify-between sm:text-[10px]">
        <span>{{ $hadirToday }}/{{ $expectedStudentsToday }} hadir</span>
        <span>Logbook: <strong class="text-teal-700">{{ $logbookToday }}</strong></span>
        <span>Izin/Sakit: <strong class="text-amber-600">{{ $izinSakitToday }}</strong></span>
      </div>
      <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
        <div data-kpi-width="{{ $hadirPct }}" class="h-full rounded-full bg-teal-600 transition-[width]"></div>
      </div>
    </div>

    <!-- Pelanggaran DUDI & Siswa Perlu Perhatian -->
    <div class="min-w-0 space-y-2 rounded-2xl border border-slate-200/90 bg-white p-3 shadow-xs sm:space-y-3 sm:p-5">
      <div class="flex items-start justify-between gap-2">
        <span class="text-[10px] font-bold leading-4 text-slate-500 sm:text-[11px]">Pelanggaran &amp; Perlu Perhatian</span>
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-xs text-rose-600 sm:h-9 sm:w-9 sm:text-sm">
          <i class="fa-solid fa-triangle-exclamation"></i>
        </span>
      </div>
      <div class="flex items-baseline gap-2">
        <span class="text-2xl font-black text-rose-600 sm:text-3xl">{{ $kendalaToday }}</span>
        <span class="text-[10px] font-bold text-slate-600 sm:text-xs">Siswa Perlu Perhatian</span>
      </div>
      <div class="flex flex-wrap gap-1 text-[9px] font-extrabold">
        <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700">Kendala hari ini</span>
        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">Akun aktif: {{ $activeAccounts }}/{{ $totalAccounts }}</span>
      </div>
    </div>
  </div>

  <!-- Ringkasan Status Penempatan per Jurusan (PRD 5.8) -->
  <section class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-4">
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-sm font-black text-slate-900">Rekap Status Penempatan &amp; Kepatuhan per Jurusan</h2>
        <p class="text-[11px] text-slate-500">Data terhitung otomatis berdasarkan periode PKL aktif</p>
      </div>
      <span class="text-[10px] font-extrabold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">{{ $rekapJurusan->count() }} Konsentrasi Keahlian</span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
      @forelse ($rekapJurusan as $jurusan)
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <span class="font-black text-slate-900">{{ $jurusan['nama'] }}</span>
            <span class="text-[10px] font-extrabold text-emerald-700">{{ $jurusan['disetujui'] }} / {{ $jurusan['total'] }} disetujui</span>
          </div>
          <div class="text-[11px] text-slate-500">Menunggu: {{ $jurusan['menunggu'] }} · Belum: {{ $jurusan['belum'] }}</div>
        </div>
      @empty
        <p class="col-span-full py-4 text-center text-slate-500">Data jurusan belum tersedia.</p>
      @endforelse
    </div>
  </section>

  <!-- Pintasan Modul Admin (PRD Bagian 8) & Siswa Perlu Perhatian -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <section class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-4">
      <div class="flex items-center justify-between">
        <h2 class="text-sm font-black text-slate-900">Akses Cepat Modul Pengelolaan PKL</h2>
        <span class="text-[10px] font-bold text-slate-400">Sesuai Hak Akses Admin</span>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
        <a href="{{ route('admin.accounts.index') }}" class="p-3.5 rounded-xl bg-slate-50 hover:bg-sky-50/70 border border-slate-200/80 transition flex items-center justify-between">
          <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-lg bg-slate-200 text-slate-800 flex items-center justify-center"><i class="fa-solid fa-users-gear"></i></span>
            <div>
              <div class="font-extrabold text-slate-900">Manajemen Akun ({{ $totalAccounts }})</div>
              <div class="text-[10px] text-slate-500 mt-0.5">{{ $activeAccounts }} aktif · {{ $inactiveAccounts }} nonaktif</div>
            </div>
          </div>
          <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
        </a>

        <a href="{{ route('admin.dudi-mou') }}" class="p-3.5 rounded-xl bg-slate-50 hover:bg-sky-50/70 border border-slate-200/80 transition flex items-center justify-between">
          <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-lg bg-sky-100 text-sky-700 flex items-center justify-center"><i class="fa-solid fa-building"></i></span>
            <div>
              <div class="font-extrabold text-slate-900">Kelola Mitra &amp; Kuota</div>
              <div class="text-[10px] text-slate-500 mt-0.5">{{ $totalDudi }} mitra aktif &bull; Kuota per jurusan &amp; akun DUDI</div>
            </div>
          </div>
          <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
        </a>

        <a href="{{ route('admin.manajemen-siswa') }}" class="p-3.5 rounded-xl bg-slate-50 hover:bg-sky-50/70 border border-slate-200/80 transition flex items-center justify-between">
          <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center"><i class="fa-solid fa-sitemap"></i></span>
            <div>
              <div class="font-extrabold text-slate-900">Siswa &amp; Penempatan</div>
              <div class="text-[10px] text-slate-500 mt-0.5">Plot siswa ke mitra &amp; guru pembimbing</div>
            </div>
          </div>
          <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
        </a>

        <a href="{{ route('admin.monitoring-pembimbing') }}" class="p-3.5 rounded-xl bg-slate-50 hover:bg-sky-50/70 border border-slate-200/80 transition flex items-center justify-between">
          <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-lg bg-teal-100 text-teal-700 flex items-center justify-center"><i class="fa-solid fa-chalkboard-user"></i></span>
            <div>
              <div class="font-extrabold text-slate-900">Guru Pembimbing &amp; Monev</div>
              <div class="text-[10px] text-slate-500 mt-0.5">Batas siswa, kunjungan &amp; umpan balik</div>
            </div>
          </div>
          <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
        </a>

        <a href="{{ route('admin.rekapitulasi-nilai') }}" class="p-3.5 rounded-xl bg-slate-50 hover:bg-sky-50/70 border border-slate-200/80 transition flex items-center justify-between">
          <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center"><i class="fa-solid fa-award"></i></span>
            <div>
              <div class="font-extrabold text-slate-900">Kelola Penilaian &amp; Rilis</div>
              <div class="text-[10px] text-slate-500 mt-0.5">Komponen, bobot 100%, rilis &amp; ekspor</div>
            </div>
          </div>
          <i class="fa-solid fa-chevron-right text-xs text-slate-400"></i>
        </a>
      </div>
    </section>

    <!-- Daftar Siswa Perlu Perhatian (PRD K2 & U2) -->
    <section class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-4">
      <div class="flex items-center justify-between">
        <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
          <i class="fa-solid fa-triangle-exclamation text-rose-500"></i>
          <span>Daftar Siswa Perlu Perhatian</span>
        </h2>
        <span class="text-[10px] font-extrabold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-full">Otomatis Sistem</span>
      </div>

      <ul id="dashboardTodoList" class="space-y-2.5 text-xs">
        @forelse ($needsAttention as $absensi)
          <li class="rounded-xl border border-amber-200 bg-amber-50/70 p-3">
            <div class="font-extrabold text-slate-900">{{ $absensi->siswa?->nama ?? 'Siswa' }} ({{ $absensi->siswa?->kelas ?? 'Kelas belum diatur' }} {{ $absensi->siswa?->jurusan ?? '' }}) · {{ $absensi->status }}{{ in_array($absensi->kondisi, ['kurang_sehat', 'ada_kendala'], true) ? ' · '.ucfirst(str_replace('_', ' ', $absensi->kondisi)) : '' }}</div>
            <div class="mt-1 text-[11px] leading-relaxed text-amber-900">{{ $absensi->lokasi ?: 'Tidak ada keterangan tambahan' }} · {{ $absensi->siswa?->penempatans?->first()?->dudi?->nama_dudi ?? 'Mitra belum ditetapkan' }}</div>
          </li>
        @empty
          <li class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-900">Belum ada laporan izin, sakit, alfa, atau kendala hari ini.</li>
        @endforelse
      </ul>
    </section>
  </div>

  <!-- Modal Kirim Pemberitahuan -->
  <div id="modalNotifikasiSekolah" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-5 shadow-xl space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-black text-slate-900">Kirim Pemberitahuan Dalam Aplikasi</h3>
        <button type="button" data-close-modal="modalNotifikasiSekolah" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <form method="POST" action="{{ route('admin.pemberitahuan.store') }}" class="space-y-3 text-xs">
        @csrf
        <div>
          <label for="announcementAudience" class="mb-1 block font-bold text-slate-700">Penerima</label>
          <select id="announcementAudience" name="target_peran" class="w-full rounded-xl border border-slate-200 px-3 py-2">
            <option value="">Semua dashboard</option>
            <option value="siswa">Siswa</option>
            <option value="guru">Guru pembimbing</option>
            <option value="pembimbing_dudi">Pembimbing DUDI</option>
            <option value="orang_tua">Orang tua / wali</option>
            <option value="kepala_sekolah">Kepala sekolah</option>
          </select>
        </div>
        <div>
          <label for="announcementTitle" class="mb-1 block font-bold text-slate-700">Judul pemberitahuan</label>
          <input id="announcementTitle" name="judul" maxlength="160" required placeholder="Contoh: Kunjungan Kanwil NTT" class="w-full rounded-xl border border-slate-200 px-3 py-2">
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <div><label for="announcementDate" class="mb-1 block font-bold text-slate-700">Tanggal kegiatan</label><input id="announcementDate" type="date" name="tanggal_kegiatan" class="w-full rounded-xl border border-slate-200 px-3 py-2"></div>
          <div><label for="announcementPlace" class="mb-1 block font-bold text-slate-700">Lokasi</label><input id="announcementPlace" name="lokasi" maxlength="255" placeholder="Kota / sekolah / lokasi" class="w-full rounded-xl border border-slate-200 px-3 py-2"></div>
        </div>
        <div>
          <label for="announcementBody" class="mb-1 block font-bold text-slate-700">Isi / arahan</label>
          <textarea id="announcementBody" name="isi" rows="3" maxlength="5000" required placeholder="Tulis informasi dan hal yang perlu disiapkan..." class="w-full rounded-xl border border-slate-200 px-3 py-2"></textarea>
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" data-close-modal="modalNotifikasiSekolah" class="px-3.5 py-2 rounded-xl border border-slate-200 font-bold">Batal</button>
          <button type="submit" class="rounded-xl bg-[#13294B] px-4 py-2 font-extrabold text-white">Kirim pemberitahuan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
(() => {
  document.querySelectorAll('[data-kpi-width]').forEach((el) => {
    const val = Number(el.dataset.kpiWidth);
    if (Number.isFinite(val)) {
      el.style.width = `${Math.min(100, Math.max(0, val))}%`;
    }
  });

  const showModal = (id) => {
    const modal = document.getElementById(id);
    if (!modal) return;
    if (typeof window.openModal === 'function') {
      window.openModal(id);
    } else {
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    }
  };

  const hideModal = (id) => {
    const modal = document.getElementById(id);
    if (!modal) return;
    if (typeof window.closeModal === 'function') {
      window.closeModal(id);
    } else {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }
  };

  document.querySelectorAll('[data-open-modal]').forEach((btn) => {
    btn.addEventListener('click', () => showModal(btn.dataset.openModal));
  });

  document.querySelectorAll('[data-close-modal]').forEach((btn) => {
    btn.addEventListener('click', () => hideModal(btn.dataset.closeModal));
  });

  const notifModal = document.getElementById('modalNotifikasiSekolah');
  notifModal?.addEventListener('click', (event) => {
    if (event.target === notifModal) {
      hideModal('modalNotifikasiSekolah');
    }
  });
})();
</script>
@endsection