@extends('layouts.admin')

@section('title', 'Rekap Nilai dan Sertifikat PKL - Portal PKL.ID')

@section('content')
  <!-- Breadcrumb and context -->
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-2 text-[11px] text-slate-500 font-medium">
      <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-800 flex items-center gap-1">
        <i class="fa-solid fa-house text-[10px] text-slate-400"></i>
        <span>Beranda</span>
      </a>
      <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
      <span class="font-bold text-slate-800">Nilai dan sertifikat PKL</span>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 text-[11px]">
      <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-50 border border-sky-200 text-sky-700 text-[10px] font-extrabold tracking-wide">
        <i class="fa-solid fa-shield-check text-[10px]"></i>
        Standar penilaian: Kurikulum Merdeka Vokasi
      </span>
      <span class="text-slate-400 font-semibold">Tahun ajaran 2026/2027</span>
    </div>
  </div>

  <!-- Page title and main actions -->
  <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-5">
    <div class="space-y-2 max-w-2xl">
      <div class="text-xs font-bold text-sky-700">
        Periode PKL aktif
      </div>
      <h1 class="text-2xl font-bold text-slate-900 tracking-tight leading-snug">
        Rekap nilai dan sertifikat PKL
      </h1>
      <p class="text-sm text-slate-600 leading-relaxed">
        Lihat nilai dari mitra dan sekolah, nilai akhir, predikat, serta status sertifikat setiap siswa. Rekap dapat diunduh dan sertifikat dapat diterbitkan dari halaman ini.
      </p>
    </div>

    <div class="flex w-full shrink-0 flex-col gap-2 lg:w-64">
      <button type="button" onclick="showToast('Sinkronisasi data rekap nilai berhasil disiapkan.')" class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">
        <i class="fa-solid fa-cloud-arrow-up text-xs"></i>
        <span>Perbarui data nilai</span>
      </button>

      <button type="button" onclick="exportLedgerNilai()" class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
        <i class="fa-solid fa-file-excel text-emerald-600 text-xs"></i>
        <span>Unduh rekap nilai (Excel)</span>
      </button>
    </div>
  </div>

  <!-- Summary -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-3">
      <div class="flex items-start justify-between gap-2">
        <span class="text-sm font-semibold text-slate-600">Nilai lengkap</span>
        <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm"><i class="fa-solid fa-clipboard-check"></i></span>
      </div>
      <div class="flex items-baseline gap-1.5">
        <span class="text-3xl font-black text-slate-900">382</span>
        <span class="text-sm font-medium text-slate-500">dari 420 siswa</span>
      </div>
      <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
        <div class="h-full rounded-full bg-emerald-500" style="width: 90.95%"></div>
      </div>
      <p class="text-xs text-slate-500">90,95% nilai sudah terkumpul.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-3">
      <div class="flex items-start justify-between gap-2">
        <span class="text-sm font-semibold text-slate-600">Menunggu nilai atau sidang</span>
        <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center text-sm"><i class="fa-solid fa-hourglass-half"></i></span>
      </div>
      <div class="flex items-baseline gap-2">
        <span class="text-3xl font-black text-amber-500">38</span>
        <span class="text-sm font-medium text-slate-500">siswa</span>
      </div>
      <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
        <div class="h-full rounded-full bg-amber-400" style="width: 9.1%"></div>
      </div>
      <p class="text-xs text-slate-500">Perlu tindak lanjut.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-3">
      <div class="flex items-start justify-between gap-2">
        <span class="text-sm font-semibold text-slate-600">Rata-rata nilai akhir</span>
        <span class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-sm"><i class="fa-solid fa-chart-line"></i></span>
      </div>
      <div class="flex items-baseline gap-1.5">
        <span class="text-3xl font-black text-slate-900">88.6</span>
        <span class="text-xs font-semibold text-slate-400">/ 100</span>
      </div>
      <div class="text-xs font-semibold text-emerald-700">Naik 2,4 poin dari semester lalu</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-3">
      <div class="flex items-start justify-between gap-2">
        <span class="text-sm font-semibold text-slate-600">Sertifikat diterbitkan</span>
        <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm"><i class="fa-solid fa-stamp"></i></span>
      </div>
      <div class="flex items-baseline gap-1.5">
        <span id="kpiSertifikatTerbit" class="text-3xl font-black text-slate-900">350</span>
        <span class="text-sm font-medium text-slate-500">sertifikat</span>
      </div>
      <div class="text-xs font-semibold text-indigo-700">Diverifikasi sekolah</div>
    </div>
  </div>

  <!-- Data status -->
  <section class="rounded-2xl bg-sky-50/80 border border-sky-200/90 p-4 sm:px-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div class="flex items-center gap-3.5">
      <div class="w-10 h-10 rounded-xl bg-sky-100 text-sky-700 flex items-center justify-center text-base shrink-0">
        <i class="fa-solid fa-shield-halved"></i>
      </div>
      <div>
        <div class="flex items-center gap-2">
          <h2 class="text-sm font-bold text-slate-900">Status nilai dan sertifikat</h2>
          <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-xs font-semibold">Modul aktif</span>
        </div>
        <p class="text-sm text-slate-600">382 data nilai sudah sesuai standar Kurikulum Merdeka Vokasi. Periksa kelengkapan nilai dan kelulusan sebelum menerbitkan sertifikat.</p>
      </div>
    </div>

    <div class="flex items-center gap-2 shrink-0">
      <button type="button" onclick="openInfoModal('Riwayat sinkronisasi', 'Sinkronisasi rekap nilai terakhir sukses pada hari ini, 08:15 WIB (382 data nilai terverifikasi).')" class="px-3 py-2 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-sm font-semibold">
        Riwayat sinkronisasi
      </button>
      <button type="button" onclick="showToast('Pengecekan rekap nilai berhasil dijalankan.')" class="px-3.5 py-2 rounded-lg bg-[#13294B] hover:bg-[#1E3F73] text-white text-sm font-semibold">
        Periksa data
      </button>
    </div>
  </section>

  <!-- Student scores -->
  <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-xs grid grid-cols-1 lg:grid-cols-12 gap-4">
    <div class="lg:col-span-12">
      <h2 class="text-lg font-bold text-slate-900">Daftar nilai siswa</h2>
      <p class="mt-1 text-sm text-slate-600">Cari nama siswa atau saring berdasarkan predikat dan status sertifikat.</p>
    </div>
    <div class="lg:col-span-6">
      <label for="nilaiSearchInput" class="mb-1.5 block text-sm font-semibold text-slate-700">Cari siswa</label>
      <div class="relative">
        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input id="nilaiSearchInput" oninput="filterNilaiTable()" type="text" placeholder="Nama, NISN, atau tempat PKL" class="w-full pl-9 pr-4 py-2.5 bg-slate-50 focus:bg-white border border-slate-200 rounded-xl text-sm text-slate-700 focus:outline-none focus:border-sky-500">
      </div>
    </div>
    <div class="lg:col-span-3">
      <label for="nilaiPredikatSelect" class="mb-1.5 block text-sm font-semibold text-slate-700">Predikat nilai</label>
      <select id="nilaiPredikatSelect" onchange="filterNilaiTable()" class="w-full px-3 py-2.5 bg-white border border-slate-200 rounded-xl text-sm font-medium text-slate-700">
        <option value="">Semua predikat</option>
        <option value="Amat Baik">Amat Baik (A)</option>
        <option value="Baik">Baik (B)</option>
        <option value="Cukup">Cukup (C)</option>
      </select>
    </div>
    <div class="lg:col-span-3">
      <label for="nilaiSertifikatSelect" class="mb-1.5 block text-sm font-semibold text-slate-700">Status sertifikat</label>
      <select id="nilaiSertifikatSelect" onchange="filterNilaiTable()" class="w-full px-3 py-2.5 bg-white border border-slate-200 rounded-xl text-sm font-medium text-slate-700">
        <option value="">Semua status</option>
        <option value="Terbit Resmi">Sudah diterbitkan</option>
        <option value="Menunggu Sertifikat">Menunggu diterbitkan</option>
      </select>
    </div>
  </div>

  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="flex flex-col gap-1 border-b border-slate-200 px-4 py-4 sm:px-5">
      <h2 class="text-lg font-bold text-slate-900">Rincian nilai dan sertifikat</h2>
      <p class="text-sm text-slate-600">Nilai mitra dan sekolah ditampilkan terpisah beserta nilai akhir siswa.</p>
      <p class="text-xs text-slate-500 sm:hidden">Geser tabel ke samping untuk melihat semua informasi.</p>
    </div>
    <div class="overflow-x-auto">
      <table class="min-w-[980px] w-full text-left border-collapse text-sm">
        <thead>
          <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600">
            <th class="py-3 pl-4 pr-2 w-8"><input type="checkbox" aria-label="Pilih semua siswa" class="w-4 h-4 rounded border-slate-300"></th>
            <th class="py-3 px-3">Siswa dan kelas</th>
            <th class="py-3 px-3">Tempat PKL dan pembimbing</th>
            <th class="py-3 px-3 text-center">Nilai mitra</th>
            <th class="py-3 px-3 text-center">Nilai sekolah</th>
            <th class="py-3 px-3 text-center">Nilai akhir</th>
            <th class="py-3 px-3 text-center">Predikat</th>
            <th class="py-3 px-3 text-center">Status sertifikat</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr class="nilai-row hover:bg-slate-50 align-middle">
            <td class="py-4 pl-4 pr-2"><input type="checkbox" checked aria-label="Pilih Rizky Pratama" class="nilai-check w-4 h-4 rounded border-slate-300"></td>
            <td class="py-3.5 px-3">
              <div class="font-semibold text-slate-900">Rizky Pratama</div>
              <div class="mt-1 text-xs text-slate-500">NISN 0064829174 &bull; XII PPLG 1</div>
            </td>
            <td class="py-3.5 px-3">
              <div class="font-semibold text-slate-800">PT Solusi Teknologi Nusantara</div>
              <div class="mt-1 text-xs text-slate-500">Pembimbing: Hendra Gunawan, S.Kom</div>
            </td>
            <td class="py-3.5 px-3 text-center font-semibold text-slate-800">92.80</td>
            <td class="py-3.5 px-3 text-center font-semibold text-slate-800">93.30</td>
            <td class="py-3.5 px-3 text-center"><span class="px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 text-sky-800 font-bold">93.00</span></td>
            <td class="py-3.5 px-3 text-center"><span class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 font-semibold">Amat Baik (A)</span></td>
            <td class="py-3.5 px-3 text-center"><span class="sert-badge inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-sky-50 border border-sky-200 text-sky-700 font-semibold">Terbit Resmi</span></td>
          </tr>

          <tr class="nilai-row hover:bg-slate-50 align-middle">
            <td class="py-4 pl-4 pr-2"><input type="checkbox" aria-label="Pilih Dimas Setiawan" class="nilai-check w-4 h-4 rounded border-slate-300"></td>
            <td class="py-3.5 px-3">
              <div class="font-semibold text-slate-900">Dimas Setiawan</div>
              <div class="mt-1 text-xs text-slate-500">NISN 0067415880 &bull; XII PPLG 1</div>
            </td>
            <td class="py-3.5 px-3">
              <div class="font-semibold text-slate-800">PT Solusi Teknologi Nusantara</div>
              <div class="mt-1 text-xs text-slate-500">Pembimbing: Hendra Gunawan, S.Kom</div>
            </td>
            <td class="py-3.5 px-3 text-center font-semibold text-slate-800">79.60</td>
            <td class="py-3.5 px-3 text-center font-semibold text-slate-800">80.00</td>
            <td class="py-3.5 px-3 text-center"><span class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 font-bold">79.80</span></td>
            <td class="py-3.5 px-3 text-center"><span class="px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 font-semibold">Cukup (C)</span></td>
            <td class="py-3.5 px-3 text-center"><span class="sert-badge inline-block px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 font-semibold">Menunggu Sertifikat</span></td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>

  <!-- Certificate issuing and score calculation -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <section class="lg:col-span-6 bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-bold text-slate-900">Penerbitan sertifikat PKL</h2>
        <span class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold">Diverifikasi sekolah</span>
      </div>
      <p class="text-sm text-slate-600">Contoh nomor seri sertifikat: <strong class="font-mono text-slate-800">PKL-2026/SEKOLAH/PPLG/0042</strong></p>
      <p class="text-sm text-slate-600">Pilih siswa pada daftar nilai, lalu terbitkan sertifikat untuk siswa yang dipilih.</p>
      <div class="flex flex-wrap justify-end gap-2 pt-2">
        <button type="button" onclick="openInfoModal('Template Sertifikat PKL', 'Template sertifikat menggunakan format Kurikulum Merdeka Vokasi dengan QR validasi publik.')" class="px-3.5 py-2 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-sm font-semibold text-slate-700">
          Lihat template
        </button>
        <button type="button" onclick="terbitkanSertifikatTerpilih()" class="px-3.5 py-2 rounded-lg bg-[#13294B] hover:bg-[#1E3F73] text-white text-sm font-semibold">
          Terbitkan sertifikat terpilih
        </button>
      </div>
    </section>

    <section class="lg:col-span-3 bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-3">
      <h2 class="text-lg font-bold text-slate-900">Cara menghitung nilai akhir</h2>
      <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
        <p class="text-sm font-semibold text-slate-800">Nilai akhir adalah akumulasi komponen penilaian aktif.</p>
        <p class="text-sm text-slate-600">Total bobot penilaian: <strong>100%</strong></p>
        <p class="text-sm text-slate-600">Batas kelulusan (KKM): <strong>75.00</strong></p>
      </div>
    </section>

    <a href="{{ route('admin.rubrik-penilaian') }}" class="group flex flex-col justify-between gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:border-sky-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2 lg:col-span-3">
      <div>
        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
          <i class="fa-solid fa-list-check text-lg" aria-hidden="true"></i>
        </span>
        <h2 class="mt-4 text-lg font-bold text-slate-900">Panduan Penilaian DUDI</h2>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">Lihat arti rentang nilai teknis dan nonteknis yang digunakan pembimbing industri.</p>
      </div>
      <span class="inline-flex items-center gap-2 text-sm font-bold text-sky-700 group-hover:text-sky-900">
        Buka panduan
        <i class="fa-solid fa-arrow-right transition group-hover:translate-x-1" aria-hidden="true"></i>
      </span>
    </a>
  </div>
@endsection
