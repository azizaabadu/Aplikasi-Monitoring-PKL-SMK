@extends('layouts.admin')

@section('title', 'Kelola Mitra DUDI & Kuota - Portal PKL.ID')

@section('content')
  @if (session('status'))
    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
  @endif
  <!-- Breadcrumb & Status -->
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-2 text-[11px] text-slate-500 font-medium">
      <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-800 flex items-center gap-1">
        <i class="fa-solid fa-house text-[10px] text-slate-400"></i>
        <span>Beranda</span>
      </a>
      <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
      <span class="font-bold text-slate-800">Kelola Mitra DUDI &amp; Kuota</span>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-extrabold tracking-wide">
        <i class="fa-solid fa-calendar-check text-sky-600"></i>
        {{ $periodePkl ? 'PERIODE PKL T.A. '.$periodePkl->tahun_ajaran : 'PERIODE PKL BELUM AKTIF' }}
      </span>
      <button type="button" onclick="openModal('modalUsulanMitra')" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 text-[10px] font-extrabold tracking-wide transition">
        <i class="fa-solid fa-clock-rotate-left"></i>
        <span>{{ $totalUsulanMitra }} Usulan Mitra Siswa Menunggu Verifikasi</span>
      </button>
    </div>
  </div>

  <!-- Header & Aksi -->
  <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-5">
    <div class="flex items-start gap-3.5 max-w-2xl">
      <div class="w-1.5 h-14 rounded-full bg-[#13294B] shrink-0 mt-1"></div>
      <div>
        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight leading-snug">
          Data Mitra DUDI, Kuota Jurusan &amp; Akun Pembimbing
        </h1>
        <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
          Kelola profil perusahaan/instansi mitra, atur kuota penerimaan per jurusan pada periode aktif, serta pantau status kerja sama.
        </p>
      </div>
    </div>

    <div class="flex flex-wrap lg:flex-col items-stretch sm:items-center lg:items-stretch gap-2 shrink-0 min-w-[215px]">
      <button type="button" onclick="exportDudiRekap()" class="px-4 py-2 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-[11px] font-bold text-slate-700 flex items-center justify-center gap-2 transition">
        <i class="fa-solid fa-file-export text-slate-500"></i>
        <span>Ekspor Data Mitra &amp; Kuota</span>
      </button>

      <button type="button" onclick="openModal('modalTambahMitra')" class="px-4 py-2.5 bg-[#13294B] hover:bg-[#1E3F73] text-white rounded-xl text-[11px] font-extrabold flex items-center justify-center gap-2 shadow-xs transition">
        <i class="fa-solid fa-plus text-xs"></i>
        <span>Tambah Mitra DUDI Baru</span>
      </button>
    </div>
  </div>

  <!-- 4 KPI -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-3">
      <div class="flex items-start justify-between gap-2">
        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">MITRA DUDI AKTIF</span>
        <span class="w-9 h-9 rounded-xl bg-slate-100 text-[#13294B] flex items-center justify-center text-sm"><i class="fa-solid fa-building"></i></span>
      </div>
      <div id="kpiTotalMitra" class="text-3xl font-black text-slate-900">{{ $totalDudiAktif }}</div>
      <div class="text-[11px] text-slate-500">Mitra Diarsipkan (Nonaktif): <strong class="text-slate-800">{{ $totalDudiNonaktif }}</strong></div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-3">
      <div class="flex items-start justify-between gap-2">
        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">AKUN PEMBIMBING DUDI</span>
        <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm"><i class="fa-solid fa-user-tie"></i></span>
      </div>
      <div class="text-3xl font-black text-slate-900">{{ $totalPembimbingDudi }}</div>
      <div class="text-[11px] text-slate-500">Terhubung ke masing-masing mitra</div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-3">
      <div class="flex items-start justify-between gap-2">
        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">USULAN MITRA SISWA (T8)</span>
        <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center text-sm"><i class="fa-solid fa-hourglass-half"></i></span>
      </div>
      <div class="flex items-baseline gap-2">
        <span class="text-3xl font-black text-slate-900">{{ $totalUsulanMitra }}</span>
        <span class="text-xs font-bold text-amber-600">Menunggu Verifikasi</span>
      </div>
      <div class="flex items-center justify-between text-[11px]">
        <span class="text-slate-500">Diajukan mandiri oleh siswa</span>
        <button type="button" onclick="openModal('modalUsulanMitra')" class="font-extrabold text-sky-700 hover:underline">Tinjau</button>
      </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-3">
      <div class="flex items-start justify-between gap-2">
        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">TOTAL KUOTA PERIODE INI</span>
        <span class="w-9 h-9 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-sm"><i class="fa-solid fa-briefcase"></i></span>
      </div>
      <div class="flex items-baseline gap-2">
        <span class="text-3xl font-black text-slate-900">{{ $totalKuota }}</span>
        <span class="text-xs font-semibold text-slate-400">Kursi Siswa</span>
      </div>
      <div class="space-y-1.5">
        <div class="flex items-center justify-between text-[10px]">
          <span class="text-slate-500">Terisi: <strong class="text-slate-800">{{ $totalTerisi }}</strong> ({{ number_format($persentaseTerisi, 1, ',', '.') }}%)</span>
          <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-extrabold">Sisa {{ max(0, $totalKuota - $totalTerisi) }} Kursi</span>
        </div>
        <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
          <div class="h-full rounded-full bg-teal-600" style="width: {{ $persentaseTerisi }}%"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Filter & Pencarian (PRD D3) -->
  <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs space-y-3">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
      <div class="lg:col-span-5 relative">
        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input id="dudiSearchInput" oninput="applyDudiFilter()" type="text" placeholder="Cari nama mitra, alamat/wilayah, atau bidang usaha..." class="w-full pl-9 pr-4 py-2 bg-slate-50 focus:bg-white border border-slate-200 rounded-xl text-xs text-slate-700 focus:outline-none focus:border-sky-500">
      </div>
      <div class="lg:col-span-3">
        <select id="dudiJurusanSelect" onchange="applyDudiFilter()" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700">
          <option value="">Semua Jurusan</option>
          <option value="PPLG">PPLG</option>
          <option value="TJKT">TJKT</option>
          <option value="DKV">DKV</option>
          <option value="Animasi">Animasi</option>
        </select>
      </div>
      <div class="lg:col-span-2">
        <select id="dudiStatusSelect" onchange="applyDudiFilter()" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-700">
          <option value="">Semua Status Mitra</option>
          <option value="Aktif">Aktif</option>
          <option value="Menunggu Konfirmasi">Menunggu Konfirmasi</option>
          <option value="Nonaktif">Nonaktif (Arsip)</option>
        </select>
      </div>
      <div class="lg:col-span-2">
        <button type="button" onclick="resetDudiFilter()" class="w-full px-3 py-2 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-600 flex items-center justify-center gap-1.5">
          <i class="fa-solid fa-rotate-left text-[10px]"></i>
          <span>Reset Filter</span>
        </button>
      </div>
    </div>
  </div>

  <!-- Daftar Kartu Mitra -->
  <div id="dudiCardsList" class="space-y-4">
    @forelse ($dudis as $dudi)
      @php
        $kuotaAktif = $dudi->kuotas->first()?->kuota ?? $dudi->kuota;
        $terisiAktif = $dudi->periode_penempatans_count;
        $permintaanPembatalan = $dudi->latestCancellationRequest;
        $permintaanKerjasama = $dudi->latestPartnershipRequest;
        $punyaAkunAktif = $dudi->users->isNotEmpty() || ($dudi->user?->aktif ?? false);
        $statusMitra = $permintaanKerjasama?->status === 'menunggu'
          ? 'Menunggu Konfirmasi'
          : ($dudi->aktif ? 'Aktif' : 'Nonaktif');
      @endphp
      <article class="dudi-card bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-4" data-nama="{{ $dudi->nama_dudi }}" data-bidang="{{ $dudi->bidang_usaha }}" data-jurusan="{{ $dudi->jurusan }}" data-status="{{ $statusMitra }}" data-kuota="{{ $kuotaAktif }}" data-terisi="{{ $terisiAktif }}">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
          <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-sky-50 border border-sky-200/80 text-sky-600 flex items-center justify-center text-base shrink-0">
              <i class="fa-solid fa-building"></i>
            </div>
            <div class="space-y-1">
              <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-base font-black text-slate-900">{{ $dudi->nama_dudi }}</h3>
                @if ($permintaanKerjasama?->status === 'menunggu')
                  <span class="status-mitra-badge inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[10px] font-extrabold text-amber-700"><i class="fa-solid fa-clock text-[9px]"></i> Menunggu Konfirmasi DUDI</span>
                @elseif ($permintaanKerjasama?->status === 'ditolak')
                  <span class="status-mitra-badge inline-flex items-center gap-1 rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-[10px] font-extrabold text-rose-700"><i class="fa-solid fa-circle-xmark text-[9px]"></i> Pengajuan Ditolak</span>
                @elseif ($dudi->aktif)
                  <span class="status-mitra-badge inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10px] font-extrabold text-emerald-700"><i class="fa-solid fa-circle text-[7px] text-emerald-500"></i> Aktif</span>
                @else
                  <span class="status-mitra-badge inline-flex items-center gap-1 rounded-full border border-slate-300 bg-slate-100 px-2.5 py-0.5 text-[10px] font-extrabold text-slate-600"><i class="fa-solid fa-box-archive text-[9px]"></i> Nonaktif</span>
                @endif
              </div>
              <p class="text-xs text-slate-600">Bidang Usaha: {{ $dudi->bidang_usaha ?? 'Belum diisi' }}</p>
              <p class="text-[11px] text-slate-400"><i class="fa-solid fa-location-dot mr-1"></i>{{ $dudi->alamat }}</p>
              <p class="text-[11px] text-slate-500"><i class="fa-solid fa-phone mr-1 text-slate-400"></i>Kontak: {{ $dudi->kontak ?? 'Belum diisi' }}</p>
            </div>
          </div>

          <div class="shrink-0 space-y-1.5 rounded-xl border border-slate-200/80 bg-slate-50 px-4 py-3 lg:text-right">
            <div class="text-[9px] font-extrabold uppercase text-slate-400">KUOTA PERIODE AKTIF</div>
            <div class="text-sm font-extrabold text-slate-800">Jurusan awal: {{ $dudi->jurusan ?? 'Belum ditentukan' }}</div>
            <div class="text-[10px] text-slate-500">Terisi: <strong class="text-slate-800">{{ $terisiAktif }} / {{ $kuotaAktif }}</strong> kursi</div>
            <div class="text-[10px] text-slate-500">Sisa: <strong class="text-slate-800">{{ max(0, $kuotaAktif - $terisiAktif) }}</strong> kursi</div>
          </div>
        </div>

        @if ($permintaanKerjasama?->status === 'menunggu')
          <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
            <p class="font-extrabold">Menunggu konfirmasi kerja sama dari DUDI</p>
            <p class="mt-1">Diajukan {{ $permintaanKerjasama->requested_at->translatedFormat('d M Y, H:i') }}. Mitra belum aktif dan belum tersedia untuk penempatan.</p>
            @unless ($punyaAkunAktif)
              <a href="{{ route('admin.dudi-accounts') }}" class="mt-2 inline-flex font-bold text-sky-800 underline">Hubungkan akun DUDI agar dapat menerima pengajuan</a>
            @endunless
          </div>
        @elseif ($permintaanKerjasama?->status === 'ditolak')
          <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
            Pengajuan kerja sama ditolak oleh {{ $permintaanKerjasama->responder?->name ?? 'pihak DUDI' }} pada {{ $permintaanKerjasama->responded_at?->translatedFormat('d M Y, H:i') ?? 'tanggal tidak tercatat' }}. Mitra belum aktif.
          </div>
        @endif

        @if ($permintaanPembatalan?->status === 'menunggu')
          <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
            <p class="font-extrabold">Menunggu konfirmasi dari mitra</p>
            <p class="mt-1">Alasan: {{ $permintaanPembatalan->reason }}</p>
            <p class="mt-1 text-[10px] text-amber-700">Diajukan {{ $permintaanPembatalan->requested_at->translatedFormat('d M Y, H:i') }}</p>
          </div>
        @elseif ($permintaanPembatalan?->status === 'ditolak')
          <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
            Permintaan pembatalan sebelumnya ditolak oleh pihak mitra. Admin dapat mengajukan kembali bila diperlukan.
          </div>
        @endif

        @if ($dudi->aktif && $permintaanPembatalan?->status !== 'menunggu')
          @if ($dudi->periode_penempatan_aktif_count > 0)
            <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] text-amber-800">Selesaikan atau pindahkan {{ $dudi->periode_penempatan_aktif_count }} penempatan aktif sebelum mengajukan pembatalan kerja sama.</p>
          @elseif ($punyaAkunAktif)
            <details class="rounded-xl border border-slate-200 bg-slate-50 p-4">
              <summary class="cursor-pointer text-xs font-extrabold text-rose-700">Ajukan pembatalan kerja sama</summary>
              <form method="POST" action="{{ route('admin.dudi-mou.cancellation', $dudi) }}" class="mt-3 space-y-3" onsubmit="return confirm('Kirim permintaan pembatalan ini kepada mitra untuk dikonfirmasi?')">
                @csrf
                <div>
                  <label for="cancellation-reason-{{ $dudi->id }}" class="mb-1 block text-[11px] font-bold text-slate-700">Alasan pembatalan</label>
                  <textarea id="cancellation-reason-{{ $dudi->id }}" name="reason" rows="3" required minlength="5" maxlength="1000" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs" placeholder="Jelaskan alasan pembatalan kerja sama"></textarea>
                </div>
                <div class="flex justify-end">
                  <button type="submit" class="rounded-lg border border-rose-200 bg-white px-4 py-2 text-xs font-extrabold text-rose-700 hover:bg-rose-50">Kirim untuk konfirmasi</button>
                </div>
              </form>
            </details>
          @else
            <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-[11px] text-slate-600">Hubungkan akun Pembimbing DUDI aktif terlebih dahulu agar mitra dapat menerima permintaan pembatalan.</p>
          @endif
        @endif
      </article>
    @empty
      <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
        Tidak ada mitra DUDI yang perlu ditampilkan. Mitra yang pembatalannya telah dikonfirmasi tidak ditampilkan di daftar ini.
      </div>
    @endforelse
  </div>

  <!-- Modal Tambah Mitra DUDI (PRD D1) -->
  <div id="modalTambahMitra" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full p-5 shadow-xl space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-black text-slate-900">Tambah Mitra DUDI Baru</h3>
        <button type="button" onclick="closeModal('modalTambahMitra')" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <form method="POST" action="{{ route('admin.dudi-mou.store') }}" class="space-y-3 text-xs">
        @csrf
        <div>
          <label class="block font-bold text-slate-700 mb-1">Nama Mitra / Perusahaan</label>
          <input name="nama_dudi" type="text" required value="{{ old('nama_dudi') }}" placeholder="Contoh: PT Batam Cloud Systems" @class(['w-full px-3 py-2 border rounded-xl', 'border-rose-400' => $errors->has('nama_dudi'), 'border-slate-200' => ! $errors->has('nama_dudi')])>
          @error('nama_dudi')
            <p class="mt-1 text-[11px] font-semibold text-rose-700" role="alert">{{ $message }}</p>
          @enderror
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">Bidang Usaha</label>
          <input name="bidang_usaha" type="text" required value="{{ old('bidang_usaha') }}" placeholder="Contoh: Cloud Infrastructure &amp; DevOps" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
        </div>
        <div>
          <label class="block font-bold text-slate-700 mb-1">Alamat Lengkap</label>
          <input name="alamat" type="text" required value="{{ old('alamat') }}" placeholder="Contoh: Nongsa Digital Park, Batam" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-bold text-slate-700 mb-1">Kontak PIC</label>
            <input name="kontak" type="tel" required value="{{ old('kontak') }}" placeholder="0812-xxxx-xxxx" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
          </div>
          <div>
            <label class="block font-bold text-slate-700 mb-1">Jurusan &amp; Kuota Awal</label>
            <div class="grid grid-cols-2 gap-2">
              <input name="jurusan" type="text" required value="{{ old('jurusan', 'PPLG') }}" placeholder="PPLG" aria-label="Jurusan awal" class="w-full min-w-0 px-3 py-2 border border-slate-200 rounded-xl">
              <input name="kuota" type="number" min="1" max="65535" required value="{{ old('kuota', 6) }}" placeholder="6" aria-label="Kuota awal" class="w-full min-w-0 px-3 py-2 border border-slate-200 rounded-xl">
            </div>
          </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modalTambahMitra')" class="px-3.5 py-2 rounded-xl border border-slate-200 font-bold">Batal</button>
          <button type="submit" class="px-4 py-2 rounded-xl bg-[#13294B] text-white font-extrabold">Simpan Mitra</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Atur Kuota & Usulan Mitra Siswa -->
  <div id="modalAturKuota" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-5 shadow-xl space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-black text-slate-900">Atur Kuota Mitra per Jurusan</h3>
        <button type="button" onclick="closeModal('modalAturKuota')" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <div class="space-y-2.5 text-xs">
        <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-200">
          <span class="font-bold text-slate-800">PPLG</span>
          <input type="number" min="0" value="12" class="w-20 px-2.5 py-1 border border-slate-200 rounded-lg text-right font-bold">
        </div>
        <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-200">
          <span class="font-bold text-slate-800">DKV</span>
          <input type="number" min="0" value="4" class="w-20 px-2.5 py-1 border border-slate-200 rounded-lg text-right font-bold">
        </div>
      </div>
      <div class="flex justify-end gap-2">
        <button type="button" onclick="closeModal('modalAturKuota')" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-bold">Batal</button>
        <button type="button" onclick="closeModal('modalAturKuota'); showToast('Kuota jurusan untuk periode aktif berhasil disimpan.')" class="px-4 py-2 rounded-xl bg-[#13294B] text-white text-xs font-extrabold">Simpan Kuota</button>
      </div>
    </div>
  </div>

  <div id="modalUsulanMitra" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-5 shadow-xl space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-black text-slate-900">Verifikasi Usulan Mitra Siswa (T8)</h3>
        <button type="button" onclick="closeModal('modalUsulanMitra')" class="text-slate-400 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200 text-xs space-y-1">
        <div class="font-extrabold text-slate-900">CV Kreasi Digital Batam</div>
        <div class="text-[11px] text-slate-600">Diusulkan oleh: <strong>Rizky Pratama (XII PPLG 1)</strong></div>
        <div class="text-[10px] text-slate-500">Alamat: Komplek Ruko Nagoya Hill Blok R2</div>
      </div>
      <div class="flex justify-end gap-2">
        <button type="button" onclick="closeModal('modalUsulanMitra'); showToast('Usulan mitra ditolak.')" class="px-3.5 py-2 rounded-xl border border-rose-200 text-rose-700 text-xs font-bold">Tolak</button>
        <button type="button" onclick="closeModal('modalUsulanMitra'); showToast('Usulan mitra disetujui dan ditambahkan sebagai mitra resmi.')" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-extrabold">Setujui Mitra Resmi</button>
      </div>
    </div>
  </div>
  @if ($errors->any())
    <script>document.addEventListener('DOMContentLoaded', () => openModal('modalTambahMitra'));</script>
  @endif
@endsection
