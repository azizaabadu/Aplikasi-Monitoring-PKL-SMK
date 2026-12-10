@extends('layouts.admin')

@section('title', 'Kelola Periode & Penempatan Siswa PKL - Portal PKL.ID')

@section('content')
  @if (session('status'))<div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
  @if ($errors->any())<div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
  <!-- 1. Breadcrumb & Masa Pengajuan (PRD T1) -->
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-2 text-[11px] text-slate-500 font-medium">
      <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-800 flex items-center gap-1">
        <i class="fa-solid fa-house text-[10px] text-slate-400"></i>
        <span>Beranda</span>
      </a>
      <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
      <span class="font-bold text-slate-800">Kelola Periode &amp; Penempatan</span>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 text-[11px]">
      <span id="badgeMasaPengajuan" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-extrabold">
        <i class="fa-solid fa-lock-open text-[9px]"></i>
        <span>{{ $periodePkl ? 'Periode penempatan: '.ucfirst($periodePkl->status) : 'Belum ada periode PKL aktif' }}</span>
      </span>
      <a href="{{ route('admin.periode-pkl.page') }}" class="px-3 py-1 rounded-full bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-[10px] font-extrabold transition">Atur Periode</a>
    </div>
  </div>

  <!-- 2. Header & Tombol Aksi -->
  <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-5">
    <div class="flex items-start gap-3.5 max-w-2xl">
      <span class="w-9 h-9 rounded-xl bg-slate-100 text-[#13294B] flex items-center justify-center text-sm shrink-0 mt-0.5">
        <i class="fa-solid fa-sitemap"></i>
      </span>
      <div>
        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight leading-snug">
          Kelola Periode &amp; Penempatan Siswa PKL
        </h1>
        <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
          Gunakan preferensi siswa sebagai bahan pertimbangan. Admin menetapkan DUDI dan guru pembimbing berdasarkan jurusan serta kuota; DUDI merespons, lalu Kepala Sekolah mengesahkan.
        </p>
      </div>
    </div>

    <div class="flex w-full flex-col items-stretch gap-2.5 shrink-0 lg:w-auto lg:min-w-48">
      <a href="{{ route('admin.impor-siswa') }}" class="w-full px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 border border-emerald-700 rounded-xl text-[11px] font-bold text-white flex items-center justify-center gap-1.5 transition"><i class="fa-solid fa-file-import"></i><span>Impor Excel</span></a>

      <a href="{{ route('admin.laporan.penempatan') }}" class="w-full px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-[11px] font-bold text-slate-700 flex items-center justify-center gap-1.5 transition">
        <i class="fa-solid fa-file-excel text-emerald-600 text-xs"></i>
        <span>Ekspor Penempatan</span>
      </a>

      <button type="button" onclick="openModal('modalPlottingMasal')" class="w-full px-4 py-2.5 bg-[#13294B] hover:bg-[#1E3F73] text-white rounded-xl text-[11px] font-extrabold flex items-center justify-center gap-1.5 shadow-xs transition">
        <i class="fa-solid fa-user-plus text-xs"></i>
        <span>Bagi Siswa ke Mitra</span>
      </button>
    </div>
  </div>

  <!-- 3. 4 KPI Status Penempatan (PRD 6.1) -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-2.5">
      <div class="flex items-start justify-between gap-2">
        <span class="text-[11px] font-bold text-slate-500">Belum Ditempatkan</span>
        <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-sm"><i class="fa-solid fa-user-clock"></i></span>
      </div>
      <div class="text-3xl font-black text-rose-600">{{ $totalBelumDitempatkan }}</div>
      <div class="text-[11px] text-slate-500">Belum memiliki penempatan pada periode ini</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-2.5">
      <div class="flex items-start justify-between gap-2">
        <span class="text-[11px] font-bold text-slate-500">Menunggu persetujuan</span>
        <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center text-sm"><i class="fa-solid fa-building-circle-exclamation"></i></span>
      </div>
      <div class="text-3xl font-black text-amber-500">{{ $penempatanMenunggu }}</div>
      <div class="text-[11px] text-slate-500">Menunggu DUDI atau Kepala Sekolah</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-2.5">
      <div class="flex items-start justify-between gap-2">
        <span class="text-[11px] font-bold text-slate-500">Penempatan Disetujui</span>
        <span class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-sm"><i class="fa-solid fa-file-signature"></i></span>
      </div>
      <div class="text-3xl font-black text-sky-700">{{ $penempatanDisetujui }}</div>
      <div class="text-[11px] text-slate-500">Telah disahkan dan dibagikan ke dashboard</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-2.5">
      <div class="flex items-start justify-between gap-2">
        <span class="text-[11px] font-bold text-slate-500">Total Penempatan</span>
        <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm"><i class="fa-solid fa-lock"></i></span>
      </div>
      <div class="text-3xl font-black text-emerald-600">{{ $penempatans->count() }}</div>
      <div class="text-[11px] text-slate-500">Pada periode pengajuan yang dipilih</div>
    </div>
  </div>

  <!-- 4. Filter -->
  <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs grid grid-cols-1 lg:grid-cols-12 gap-3">
    <div class="lg:col-span-5 relative">
      <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
      <input id="siswaSearchInput" oninput="filterSiswaTable()" type="text" placeholder="Cari nama siswa, NIS, atau mitra DUDI..." class="w-full pl-9 pr-4 py-2 bg-slate-50 focus:bg-white border border-slate-200 rounded-xl text-xs text-slate-700 focus:outline-none focus:border-sky-500">
    </div>
    <div class="lg:col-span-3">
      <select id="siswaJurusanSelect" onchange="filterSiswaTable()" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700">
        <option value="">Semua Jurusan</option>
        <option value="PPLG">PPLG</option>
        <option value="TJKT">TJKT</option>
        <option value="DKV">DKV</option>
        <option value="Animasi">Animasi</option>
      </select>
    </div>
    <div class="lg:col-span-2">
      <select id="siswaStatusSelect" onchange="filterSiswaTable()" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700">
        <option value="">Semua Status</option>
        <option value="Belum ditempatkan">Belum ditempatkan</option>
        <option value="menunggu dudi">Menunggu DUDI</option>
        <option value="menunggu persetujuan">Menunggu Kepala Sekolah</option>
        <option value="disetujui">Disetujui</option>
      </select>
    </div>
    <div class="lg:col-span-2">
      <button type="button" onclick="resetSiswaFilter()" class="w-full px-3 py-2 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-600 flex items-center justify-center gap-1.5">
        <i class="fa-solid fa-rotate-left text-[10px]"></i>
        <span>Reset</span>
      </button>
    </div>
  </div>

  <!-- 5. Tabel Penempatan -->
  <section class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
      <label class="inline-flex items-center gap-2.5 text-xs font-bold text-slate-700 cursor-pointer">
        <input id="selectAllSiswa" onchange="toggleAllSiswa(this)" type="checkbox" class="w-4 h-4 rounded border-slate-300 text-[#13294B]">
        <span>Pilih Semua Siswa</span>
      </label>

      <div class="flex flex-wrap items-center gap-2">
        <button type="button" onclick="openModal('modalTetapkanGuru')" class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-[11px] font-bold text-slate-700 flex items-center gap-1.5">
          <i class="fa-solid fa-chalkboard-user text-sky-600 text-[10px]"></i>
          <span>Tetapkan Guru Pembimbing</span>
        </button>
        <button type="button" onclick="openModal('modalPindahMitra')" class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-[11px] font-bold text-slate-700 flex items-center gap-1.5">
          <i class="fa-solid fa-right-left text-amber-600 text-[10px]"></i>
          <span>Ubah / Pindah Mitra</span>
        </button>
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse text-xs">
        <thead>
          <tr class="bg-slate-50/90 border-b border-slate-200/80 text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
            <th class="py-3 pl-4 pr-2 w-8">#</th>
            <th class="py-3 px-3">SISWA &amp; JURUSAN</th>
            <th class="py-3 px-3">PREFERENSI SISWA (ACUAN)</th>
            <th class="py-3 px-3">MITRA PENEMPATAN</th>
            <th class="py-3 px-3">GURU PEMBIMBING</th>
            <th class="py-3 px-3">STATUS PENEMPATAN</th>
          </tr>
        </thead>
        <tbody id="siswaTableBody" class="divide-y divide-slate-100">
          @foreach ($penempatans as $penempatan)
            @php
              $siswaItem = $penempatan->siswa;
              $statusLabel = str_replace('_', ' ', $penempatan->status);
            @endphp
            <tr class="siswa-row hover:bg-slate-50/70 align-top" data-locked="{{ $penempatan->status === 'disetujui' ? 'true' : 'false' }}">
              <td class="py-3.5 pl-4 pr-2"><input type="checkbox" value="{{ $siswaItem->id }}" class="siswa-check w-3.5 h-3.5 rounded border-slate-300 mt-1"></td>
              <td class="py-3.5 px-3"><div class="font-extrabold text-slate-900">{{ $siswaItem->nama }}</div><div class="text-[10px] text-slate-500">NIS: {{ $siswaItem->nis }} · {{ $siswaItem->kelas }} {{ $siswaItem->jurusan }}</div></td>
              <td class="py-3.5 px-3 text-[11px] text-slate-600">@forelse ($siswaItem->pilihanMitras as $pilihan)<div>{{ $pilihan->prioritas }}. {{ $pilihan->dudi?->nama_dudi ?? 'Mitra pilihan' }}</div>@empty<span>Belum ada pilihan mitra</span>@endforelse</td>
              <td class="py-3.5 px-3 mitra-cell"><div class="font-extrabold text-slate-800">{{ $penempatan->dudi->nama_dudi }}</div><div class="text-[10px] text-slate-500">{{ count($penempatan->hari_kerja ?? [1, 2, 3, 4, 5]) }} hari masuk per minggu</div></td>
              <td class="py-3.5 px-3 guru-cell font-bold text-slate-800">{{ $siswaItem->guru?->nama ?? 'Belum ditetapkan' }}</td>
              <td class="py-3.5 px-3"><span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full {{ $penempatan->status === 'disetujui' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-amber-50 border-amber-200 text-amber-800' }} border text-[10px] font-extrabold">{{ ucfirst($statusLabel) }}</span></td>
            </tr>
          @endforeach

          @foreach ($siswasBelumDitempatkan as $siswaItem)
            <tr class="siswa-row hover:bg-slate-50/70 align-top" data-locked="false">
              <td class="py-3.5 pl-4 pr-2"><input type="checkbox" value="{{ $siswaItem->id }}" class="siswa-check w-3.5 h-3.5 rounded border-slate-300 mt-1"></td>
              <td class="py-3.5 px-3"><div class="font-extrabold text-slate-900">{{ $siswaItem->nama }}</div><div class="text-[10px] text-slate-500">NIS: {{ $siswaItem->nis }} · {{ $siswaItem->kelas }} {{ $siswaItem->jurusan }}</div></td>
              <td class="py-3.5 px-3 text-[11px] text-slate-600">@forelse ($siswaItem->pilihanMitras as $pilihan)<div>{{ $pilihan->prioritas }}. {{ $pilihan->dudi?->nama_dudi ?? 'Mitra pilihan' }}</div>@empty<span>Belum ada pilihan mitra</span>@endforelse</td>
              <td class="py-3.5 px-3 mitra-cell"><div class="font-bold text-slate-600">Belum ditempatkan</div></td>
              <td class="py-3.5 px-3 guru-cell font-bold text-slate-800">{{ $siswaItem->guru?->nama ?? 'Belum ditetapkan' }}</td>
              <td class="py-3.5 px-3"><span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-extrabold">Belum ditempatkan</span></td>
            </tr>
          @endforeach
          <tr id="siswaNoSearchResults" class="{{ $penempatans->isEmpty() && $siswasBelumDitempatkan->isEmpty() ? '' : 'hidden' }}">
            <td colspan="6" class="py-6 text-center text-sm text-slate-500">
              {{ $penempatans->isEmpty() && $siswasBelumDitempatkan->isEmpty() ? 'Belum ada data siswa untuk ditampilkan.' : 'Tidak ada siswa yang sesuai dengan pencarian atau filter.' }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div id="siswaPagination" class="border-t border-slate-100 p-4"></div>
  </section>

  <!-- Modal Bagi Siswa ke Mitra (PRD T3) -->
  <div id="modalPlottingMasal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-5 shadow-xl space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-black text-slate-900">Bagi Siswa ke Mitra DUDI</h3>
        <button type="button" onclick="closeModal('modalPlottingMasal')" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <form onsubmit="handlePlottingMasal(event)" data-endpoint="{{ $periodePkl ? route('admin.penempatan.store', $periodePkl) : '' }}" data-csrf="{{ csrf_token() }}" class="space-y-3 text-xs">
        <div>
          <label for="inputSiswaId" class="block font-bold text-slate-700 mb-1">Pilih Siswa (Belum Ditempatkan)</label>
          <input id="searchSiswaPenempatan" type="search" autocomplete="off" placeholder="Cari nama atau NIS/NISN siswa..." class="mb-2 w-full rounded-xl border border-slate-200 px-3 py-2 focus:border-sky-500 focus:outline-none" {{ !$periodePkl || $siswas->isEmpty() ? 'disabled' : '' }}>
          <select id="inputSiswaId" required class="w-full px-3 py-2 border border-slate-200 rounded-xl" {{ !$periodePkl || $siswas->isEmpty() ? 'disabled' : '' }}>
            <option value="">{{ !$periodePkl ? 'Belum ada periode PKL aktif' : ($siswas->isEmpty() ? 'Semua siswa sudah ditempatkan' : 'Pilih siswa') }}</option>
            @foreach ($siswas as $siswaItem)
              <option value="{{ $siswaItem->id }}" data-search="{{ strtolower($siswaItem->nama.' '.$siswaItem->nis.' '.$siswaItem->kelas.' '.$siswaItem->jurusan) }}" data-jurusan="{{ $siswaItem->jurusan }}">{{ $siswaItem->nama }} — {{ $siswaItem->nis }} ({{ $siswaItem->kelas }} {{ $siswaItem->jurusan }})</option>
            @endforeach
          </select>
        </div>
        <div>
          <label for="inputMitraSiswa" class="block font-bold text-slate-700 mb-1">Mitra DUDI Tujuan</label>
          <select id="inputMitraSiswa" required class="w-full px-3 py-2 border border-slate-200 rounded-xl" {{ $dudis->isEmpty() ? 'disabled' : '' }}>
            <option value="">Pilih mitra</option>
            @foreach ($dudis as $dudiItem)
              @php($quota = $dudiItem->kuotas->first())
              @php($remainingCapacity = $quota ? max(0, (int) $quota->kuota - (int) $dudiItem->jumlah_ditempatkan) : 0)
              <option value="{{ $dudiItem->id }}" data-jurusan="{{ $dudiItem->jurusan }}" @disabled(! $quota || $remainingCapacity === 0)>{{ $dudiItem->nama_dudi }} · {{ $quota ? $remainingCapacity.' sisa kuota' : 'kuota belum diatur' }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label for="inputGuruPembimbing" class="block font-bold text-slate-700 mb-1">Guru Pembimbing</label>
          <select id="inputGuruPembimbing" required class="w-full px-3 py-2 border border-slate-200 rounded-xl" {{ $gurus->isEmpty() ? 'disabled' : '' }}>
            <option value="">Pilih guru pembimbing</option>
            @foreach ($gurus as $guru)<option value="{{ $guru->id }}">{{ $guru->nama }}{{ $guru->nip ? ' · NIP '.$guru->nip : '' }}</option>@endforeach
          </select>
        </div>
        <div>
          <label for="alasanPenempatan" class="block font-bold text-slate-700 mb-1">Alasan jika berbeda dari preferensi siswa</label>
          <textarea id="alasanPenempatan" rows="2" minlength="5" maxlength="1000" placeholder="Wajib diisi jika DUDI tujuan tidak ada dalam preferensi siswa" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></textarea>
        </div>
        <div>
          <fieldset>
            <legend class="block font-bold text-slate-700 mb-1">Hari masuk setiap minggu</legend>
            <div class="grid grid-cols-4 gap-2">
              @foreach ([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'] as $dayValue => $dayLabel)
                <label class="flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 px-2 py-2 hover:bg-sky-50 has-checked:border-sky-500 has-checked:bg-sky-50">
                  <input type="checkbox" name="hari_kerja" value="{{ $dayValue }}" {{ $dayValue <= 5 ? 'checked' : '' }} class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                  <span>{{ $dayLabel }}</span>
                </label>
              @endforeach
            </div>
          </fieldset>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modalPlottingMasal')" class="px-3.5 py-2 rounded-xl border border-slate-200 font-bold">Batal</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-[#13294B] text-white font-extrabold">Ajukan penempatan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Pindah Mitra (PRD T6: Wajib Alasan Jika Sudah Disetujui/Terkunci) -->
  <div id="modalPindahMitra" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-5 shadow-xl space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-black text-slate-900">Ubah / Pindah Mitra Penempatan</h3>
        <button type="button" onclick="closeModal('modalPindahMitra')" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <p class="text-[11px] leading-relaxed text-slate-600">Perubahan dikirim ke mitra baru untuk konfirmasi, lalu menunggu persetujuan Kepala Sekolah. Siswa melihat mitra setelah penempatan disetujui.</p>
      <form method="POST" action="{{ route('admin.penempatan.pindah-dudi') }}" onsubmit="return appendSelectedStudents(this)" class="space-y-3 text-xs">
        @csrf
        <div class="selected-student-ids"></div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">Mitra DUDI Baru</label>
          <select name="dudi_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl"><option value="">Pilih mitra aktif</option>@foreach ($dudis as $dudi)<option value="{{ $dudi->id }}">{{ $dudi->nama_dudi }}</option>@endforeach</select>
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">Alasan Perubahan (tersimpan di catatan penempatan)</label>
          <textarea name="alasan" rows="2" required minlength="5" placeholder="Jelaskan alasan perubahan mitra..." class="w-full px-3 py-2 border border-slate-200 rounded-xl"></textarea>
          <p class="mt-1 text-[10px] text-slate-500">Perubahan akan menunggu persetujuan DUDI, lalu Kepala Sekolah.</p>
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" onclick="closeModal('modalPindahMitra')" class="px-3.5 py-2 rounded-xl border border-slate-200 font-bold">Batal</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-[#13294B] text-white font-extrabold">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Tetapkan Guru Pembimbing (PRD T4) -->
  <div id="modalTetapkanGuru" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-5 shadow-xl space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-black text-slate-900">Tetapkan Guru Pembimbing</h3>
        <button type="button" onclick="closeModal('modalTetapkanGuru')" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <form method="POST" action="{{ route('admin.penempatan.assign-guru') }}" onsubmit="return appendSelectedStudents(this)" class="space-y-3 text-xs">
        @csrf
        <div class="selected-student-ids"></div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">Pilih Guru Pembimbing</label>
          <select name="guru_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            <option value="">Pilih guru</option>
            @foreach ($gurus as $guru)<option value="{{ $guru->id }}">{{ $guru->nama }}{{ $guru->nip ? ' · NIP '.$guru->nip : '' }}</option>@endforeach
          </select>
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" onclick="closeModal('modalTetapkanGuru')" class="px-3.5 py-2 rounded-xl border border-slate-200 font-bold">Batal</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-[#13294B] text-white font-extrabold">Terapkan</button>
        </div>
      </form>
    </div>
  </div>
@endsection
