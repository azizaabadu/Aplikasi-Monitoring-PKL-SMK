@extends('layouts.student')

@section('title', 'Presensi & Kehadiran Siswa - PKL.ID')

@section('content')
<div class="space-y-6">

  @if (!$siswa)
    <section class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-amber-950">
      <h1 class="text-lg font-bold">Profil siswa belum terhubung</h1>
      <p class="mt-2 text-sm leading-6">
        Akun ini belum terhubung dengan data siswa, jadi presensi belum dapat ditampilkan atau dikirim.
        Hubungi administrator sekolah untuk menghubungkan akun dengan profil siswa yang benar.
      </p>
    </section>
  @else

  <!-- HEADER -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
      <div class="flex items-center gap-2 text-xs text-slate-500 font-medium mb-1">
        <span>Beranda</span>
        <span>/</span>
        <span class="text-slate-800 font-semibold">Presensi & Kehadiran</span>
      </div>
      <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Presensi & Laporan Kondisi Siswa</h1>
      <p class="text-xs text-slate-500 mt-1">Pencatatan presensi mandiri dan pelaporan kondisi harian sesuai PRD Bagian 5 (K1).</p>
    </div>
    <div class="flex items-center gap-2.5">
      <a href="#riwayat-presensi" class="px-4 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl shadow-sm transition flex items-center gap-2">
        <i class="fa-solid fa-clock-rotate-left text-slate-500"></i>
        Riwayat Kehadiran
      </a>
    </div>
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

  @if (!$isHariKerja)
    <div role="status" class="flex items-start gap-3 rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-950">
      <i class="fa-solid fa-calendar-day mt-0.5 text-sky-600"></i>
      <div>
        <p class="font-bold">Hari ini bukan hari masuk magang.</p>
        <p class="mt-1 text-xs leading-relaxed">Jadwal masuk siswa mengikuti hari yang ditentukan mitra: {{ collect($hariKerja)->map(fn ($hari) => [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'][$hari] ?? '')->filter()->implode(', ') }}.</p>
      </div>
    </div>
  @endif

  <section id="student-geofence-radar" data-office-latitude="{{ $officeLocation?->latitude }}" data-office-longitude="{{ $officeLocation?->longitude }}" data-radius-meters="{{ $radiusMeters }}" data-temporary-test-location="{{ $temporaryOfficeLocation ? 'true' : 'false' }}" class="scroll-mt-4 grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:grid-cols-2 lg:p-6">
    <div>
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="flex items-center gap-2 text-sm font-extrabold text-slate-900"><i class="fa-solid fa-location-dot text-sky-700" aria-hidden="true"></i>Geofence &amp; Radar Posisi Siswa</h2>
        <span id="gps-accuracy" class="rounded-full bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700">Akurasi GPS ± — meter</span>
      </div>
      <div data-radar-stage class="relative mt-4 flex min-h-56 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 p-4">
        <span id="geofence-zone-status" class="absolute right-3 top-3 z-10 rounded-full bg-slate-500 px-3 py-1 text-[11px] font-extrabold text-white">Lokasi belum diperiksa</span>
        <div data-geofence-zone class="relative flex h-36 w-36 items-center justify-center rounded-full border-2 border-sky-500/50 bg-sky-300/20">
          <div aria-hidden="true" class="radar-pulse-ring absolute h-20 w-20 rounded-full border border-sky-500/30 bg-sky-300/20"></div>
          <div aria-hidden="true" class="radar-pulse-ring radar-pulse-ring-delayed absolute h-14 w-14 rounded-full border border-sky-500/20 bg-sky-300/20"></div>
          <span class="relative z-10 flex h-11 w-11 items-center justify-center rounded-full bg-[#0F1E38] text-white shadow-lg"><i class="fa-solid fa-building" aria-hidden="true"></i></span>
        </div>
        <span id="student-radar-marker" aria-hidden="true" class="absolute left-1/2 top-1/2 z-20 hidden h-4 w-4 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-emerald-500 shadow ring-4 ring-emerald-500/20"></span>
      </div>
      <p class="mt-2 inline-flex rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700">Radius kerja: maks. {{ $radiusMeters }} meter</p>
      <p id="geofence-message" role="status" class="mt-3 text-xs text-slate-600">Periksa lokasi saat berada di kantor DUDI sebelum mengisi presensi Hadir.</p>
      @error('latitude')
        <p role="alert" class="mt-2 text-[11px] font-medium text-rose-600">{{ $message }}</p>
      @enderror
      <button id="scan-student-location" type="button" class="mt-3 rounded-xl bg-[#0F1E38] px-4 py-2.5 text-xs font-extrabold text-white hover:bg-sky-800"><i class="fa-solid fa-satellite-dish mr-1.5" aria-hidden="true"></i>Periksa lokasi saya</button>
    </div>
    <div class="space-y-3 rounded-2xl bg-indigo-50 p-4 text-sm">
      <div class="flex flex-wrap items-start justify-between gap-2"><span class="text-slate-500">Titik koordinat terbaca</span><strong id="geofence-coordinates" class="text-right text-slate-900">Belum terbaca</strong></div>
      <div class="flex flex-wrap items-start justify-between gap-2"><span class="text-slate-500">Jarak ke pusat DUDI</span><strong id="geofence-distance" class="text-right text-slate-900">—</strong></div>
      <div class="space-y-1 border-t border-indigo-100 pt-3">
        <span class="block text-xs text-slate-500">Mitra PKL</span>
        <strong class="block text-sm text-slate-900">{{ $penempatanAktif?->dudi?->nama_dudi ?? 'Penempatan aktif belum tersedia' }}</strong>
        <span class="block text-xs leading-relaxed text-slate-600">{{ $penempatanAktif?->dudi?->alamat ?? 'Alamat kantor belum tersedia.' }}</span>
      </div>
      @if ($temporaryOfficeLocation)
        <p class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">Koordinat uji sementara DUDI: 1.129800° N, 104.053100° E. Titik ini hanya untuk percobaan; setelah uji coba, gunakan koordinat kantor resmi dari DUDI.</p>
      @elseif (! $officeLocation)
        <p class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">Titik koordinat kantor DUDI belum disetel pembimbing. Presensi Hadir dapat dilakukan setelah titik kantor disimpan melalui menu Pengaturan DUDI.</p>
      @endif
    </div>
  </section>

  <!-- 2 KARTU UTAMA: FORM CHECK-IN & INFORMASI MITRA PENEMPATAN -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

    <!-- Kartu Kiri: Form Check-in Harian Siswa (7 Kolom) -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-4">
        <div>
          <div class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Presensi & Kondisi Harian</div>
          <div class="text-xs font-bold text-slate-800 mt-0.5">
            {{ $penempatanAktif?->dudi?->nama_dudi ?? 'Mitra belum ditetapkan' }}
          </div>
        </div>
        <div class="text-right">
          <div class="text-lg font-black text-slate-900 tracking-tight">{{ now()->translatedFormat('l, d F Y') }}</div>
          <div class="text-[11px] text-slate-500 font-medium">Jam server: {{ now()->format('H:i') }} WIB</div>
        </div>
      </div>

      @if ($todayCheckin)
        <!-- Ringkasan Check-in Hari Ini -->
        <div class="p-5 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-3">
          <div class="flex items-center justify-between">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-extrabold bg-emerald-600 text-white">
              <i class="fa-solid fa-check"></i> Presensi {{ $todayCheckin->status }} Hari Ini
            </span>
            <span class="text-xs font-bold text-emerald-800">Jam Masuk: {{ substr($todayCheckin->jam_masuk, 0, 5) }} WIB</span>
          </div>
          <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
            <span class="font-semibold text-emerald-900">
              Jam pulang:
              {{ $todayCheckin->jam_pulang ? substr($todayCheckin->jam_pulang, 0, 5).' WIB' : 'Belum dicatat' }}
            </span>
            @if ($todayCheckin->status === 'Hadir' && $todayCheckin->jam_masuk && !$todayCheckin->jam_pulang)
              <form action="{{ route('siswa.checkin.checkout') }}" method="POST" data-disable-on-submit>
                @csrf
                <button type="submit" class="rounded-lg bg-[#0F1E38] px-4 py-2 font-bold text-white transition hover:bg-[#1E3A6D]">
                  Absen pulang
                </button>
              </form>
            @endif
          </div>
          <div class="grid grid-cols-2 gap-3 pt-2 text-xs">
            <div class="bg-white/80 p-3 rounded-xl border border-emerald-100">
              <span class="text-[10px] text-slate-500 uppercase font-bold block">Status Kehadiran</span>
              <span class="text-sm font-extrabold text-slate-900">{{ $todayCheckin->status }}</span>
            </div>
            <div class="bg-white/80 p-3 rounded-xl border border-emerald-100">
              <span class="text-[10px] text-slate-500 uppercase font-bold block">Kesehatan & Kendala Lapangan</span>
              <span class="text-sm font-extrabold text-slate-900">@include('shared.partials.attendance-condition', ['attendance' => $todayCheckin])</span>
            </div>
          </div>
          @if ($todayCheckin->catatan)
            <div class="text-xs text-slate-700 bg-white/70 p-3 rounded-xl border border-emerald-100">
              <strong class="font-bold text-slate-900 block mb-0.5">Catatan Siswa:</strong>
              {{ $todayCheckin->catatan }}
            </div>
          @endif
          @if ($todayCheckin->foto_selifie)
            <a href="{{ route('siswa.checkin.foto', $todayCheckin) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 text-xs font-bold text-sky-700 hover:underline">
              <i class="fa-solid fa-image" aria-hidden="true"></i>Lihat foto selfie presensi
            </a>
          @endif
        </div>
      @endif

      <!-- Form Pengisian / Pembaruan Presensi -->
      <form id="student-checkin-form" action="{{ route('siswa.checkin.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4 {{ !$isHariKerja ? 'opacity-50 pointer-events-none' : '' }}">
        @csrf
        <input type="hidden" name="latitude">
        <input type="hidden" name="longitude">
        <input type="hidden" name="accuracy_meters">
        <input type="hidden" name="location_checked_at">

        <div class="space-y-1.5">
          <label class="block text-xs font-bold text-slate-800">1. Status Kehadiran Hari Ini</label>
          <div class="grid grid-cols-3 gap-3">
            <label class="checkin-option-card cursor-pointer border rounded-xl p-3 flex flex-col items-center justify-center text-center transition hover:bg-slate-50 hover:shadow-sm focus-within:ring-2 focus-within:ring-sky-500">
              <input type="radio" name="status" value="Hadir" {{ old('status', $todayCheckin?->status ?? 'Hadir') === 'Hadir' ? 'checked' : '' }} class="sr-only" />
              <i class="fa-solid fa-user-check text-base mb-1 text-sky-600"></i>
              <span class="text-xs font-extrabold">Hadir</span>
              <span class="text-[10px] text-slate-500 mt-0.5">Di lokasi PKL</span>
            </label>

            <label class="checkin-option-card cursor-pointer border rounded-xl p-3 flex flex-col items-center justify-center text-center transition hover:bg-slate-50 hover:shadow-sm focus-within:ring-2 focus-within:ring-sky-500">
              <input type="radio" name="status" value="Izin" {{ old('status', $todayCheckin?->status) === 'Izin' ? 'checked' : '' }} class="sr-only" />
              <i class="fa-solid fa-envelope-open-text text-base mb-1 text-amber-600"></i>
              <span class="text-xs font-extrabold">Izin</span>
              <span class="text-[10px] text-slate-500 mt-0.5">Keperluan dinas/keluarga</span>
            </label>

            <label class="checkin-option-card cursor-pointer border rounded-xl p-3 flex flex-col items-center justify-center text-center transition hover:bg-slate-50 hover:shadow-sm focus-within:ring-2 focus-within:ring-sky-500">
              <input type="radio" name="status" value="Sakit" {{ old('status', $todayCheckin?->status) === 'Sakit' ? 'checked' : '' }} class="sr-only" />
              <i class="fa-solid fa-heart-pulse text-base mb-1 text-rose-600"></i>
              <span class="text-xs font-extrabold">Sakit</span>
              <span class="text-[10px] text-slate-500 mt-0.5">Memerlukan istirahat</span>
            </label>
          </div>
          @error('status')
            <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
          @enderror
        </div>

        @php
          $selectedHealth = old(
              'kondisi',
              in_array($todayCheckin?->kondisi, ['baik', 'kurang_sehat'], true)
                  ? $todayCheckin->kondisi
                  : ($todayCheckin ? '' : 'baik'),
          );
          $hasFieldIssue = old(
              'ada_kendala',
              (bool) ($todayCheckin?->ada_kendala || $todayCheckin?->kondisi === 'ada_kendala'),
          );
        @endphp

        <div class="space-y-1.5">
          <label class="block text-xs font-bold text-slate-800">2. Kondisi Fisik & Keadaan Lapangan</label>
          <div class="grid grid-cols-3 gap-3">
            <label class="checkin-option-card cursor-pointer border rounded-xl p-3 flex flex-col items-center justify-center text-center transition hover:bg-slate-50 hover:shadow-sm focus-within:ring-2 focus-within:ring-emerald-500">
              <input type="radio" name="kondisi" value="baik" {{ old('kondisi', $todayCheckin?->kondisi ?? 'baik') === 'baik' ? 'checked' : '' }} class="sr-only" />
              <i class="fa-solid fa-face-smile text-base mb-1 text-emerald-600"></i>
              <span class="text-xs font-extrabold">Baik & Siap</span>
              <span class="text-[10px] text-slate-500 mt-0.5">Kondisi optimal</span>
            </label>

            <label class="checkin-option-card cursor-pointer border rounded-xl p-3 flex flex-col items-center justify-center text-center transition hover:bg-slate-50 hover:shadow-sm focus-within:ring-2 focus-within:ring-emerald-500">
              <input type="radio" name="kondisi" value="kurang_sehat" {{ old('kondisi', $todayCheckin?->kondisi) === 'kurang_sehat' ? 'checked' : '' }} class="sr-only" />
              <i class="fa-solid fa-face-meh text-base mb-1 text-amber-600"></i>
              <span class="text-xs font-extrabold">Kurang Sehat</span>
              <span class="text-[10px] text-slate-500 mt-0.5">Flu / pusing / lelah</span>
            </label>

            <label class="checkin-option-card cursor-pointer border rounded-xl p-3 flex flex-col items-center justify-center text-center transition hover:bg-slate-50 hover:shadow-sm focus-within:ring-2 focus-within:ring-emerald-500">
              <input type="radio" name="kondisi" value="ada_kendala" {{ old('kondisi', $todayCheckin?->kondisi) === 'ada_kendala' ? 'checked' : '' }} class="sr-only" />
              <i class="fa-solid fa-triangle-exclamation text-base mb-1 text-rose-600"></i>
              <span class="text-xs font-extrabold">Ada Kendala</span>
              <span class="text-[10px] text-slate-500 mt-0.5">Transportasi / sarana</span>
            </label>
          </div>
          @error('kondisi')
            <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
          @enderror
        </div>

        <div class="space-y-1">
            <label for="adaKendala" class="block text-xs font-bold text-slate-800">3. Kendala Lapangan <span class="font-normal text-slate-500">(opsional, dapat dipilih bersama kondisi kesehatan)</span></label>
            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-rose-300 hover:bg-rose-50 focus-within:ring-2 focus-within:ring-rose-500 has-checked:border-rose-600 has-checked:bg-rose-50">
              <input id="adaKendala" type="checkbox" name="ada_kendala" value="1" {{ $hasFieldIssue ? 'checked' : '' }} class="mt-0.5 rounded border-slate-300 text-rose-600 focus:ring-rose-500" />
              <span>
                <span class="block text-xs font-extrabold text-slate-900">Ada kendala transportasi, sarana, atau kondisi lapangan</span>
                <span class="mt-0.5 block text-[10px] text-slate-500">Centang jika ada kendala, meskipun kondisi kesehatan Anda baik.</span>
              </span>
            </label>
          </div>

        <div class="space-y-1.5">
          <label for="catatanCheckin" class="block text-xs font-bold text-slate-800">
            4. Catatan Tambahan <span class="text-slate-400 font-normal">(opsional, jelaskan jika izin/sakit/ada kendala)</span>
          </label>
          <textarea id="catatanCheckin" name="catatan" rows="3" placeholder="Contoh: Mengikuti sesi onboarding divisi engineering di ruang rapat Cyber Tower Lt. 3..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:border-sky-500">{{ old('catatan', $todayCheckin?->catatan) }}</textarea>
          @error('catatan')
            <p class="text-[11px] text-rose-600 font-medium">{{ $message }}</p>
          @enderror
        </div>

        <section id="attendance-selfie-section" class="scroll-mt-4 space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-4" aria-labelledby="selfie-title">
          <div>
            <h3 id="selfie-title" class="text-xs font-extrabold text-slate-900"><i class="fa-solid fa-camera mr-1.5 text-sky-700" aria-hidden="true"></i>Foto Selfie Presensi</h3>
            <p id="selfie-help" class="mt-1 text-[10px] leading-relaxed text-slate-500">Foto selfie wajib untuk status Hadir, Izin, maupun Sakit. Aktifkan kamera, lalu ambil foto sebelum menyimpan presensi.</p>
          </div>
          <div class="relative overflow-hidden rounded-xl border border-slate-200 bg-slate-900">
            <video id="attendance-camera" class="hidden aspect-video w-full -scale-x-100 object-cover" autoplay playsinline muted></video>
            <img id="attendance-selfie-preview" class="hidden aspect-video w-full -scale-x-100 object-cover" alt="Pratinjau foto selfie presensi">
            <img id="attendance-selfie-preview" class="hidden aspect-video w-full object-cover" alt="Pratinjau foto selfie presensi">
            <div id="attendance-camera-placeholder" class="flex aspect-video flex-col items-center justify-center gap-2 px-4 text-center text-white/80">
              <i class="fa-solid fa-camera text-2xl" aria-hidden="true"></i>
              <span class="text-xs">Kamera belum aktif. Tekan tombol Aktifkan kamera.</span>
            </div>
          </div>
          <canvas id="attendance-camera-canvas" class="hidden"></canvas>
          <input id="attendance-selfie-file" type="file" name="foto_selifie" accept="image/jpeg,image/png" capture="user" class="hidden">
          <div class="flex flex-wrap items-center gap-2">
            <button id="start-attendance-camera" type="button" class="rounded-xl bg-[#0F1E38] px-3.5 py-2.5 text-[11px] font-bold text-white transition hover:bg-sky-800"><i class="fa-solid fa-video mr-1.5" aria-hidden="true"></i>Aktifkan kamera</button>
            <button id="capture-attendance-selfie" type="button" disabled class="cursor-not-allowed rounded-xl bg-sky-100 px-3.5 py-2.5 text-[11px] font-bold text-sky-400"><i class="fa-solid fa-camera mr-1.5" aria-hidden="true"></i>Ambil foto</button>
            <button id="retake-attendance-selfie" type="button" class="hidden rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-[11px] font-bold text-slate-700 transition hover:bg-slate-100"><i class="fa-solid fa-rotate-right mr-1.5" aria-hidden="true"></i>Ulangi</button>
            <button id="choose-attendance-selfie" type="button" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-[11px] font-bold text-slate-700 transition hover:bg-slate-100"><i class="fa-regular fa-image mr-1.5" aria-hidden="true"></i>Pilih foto</button>
            <span id="attendance-selfie-status" role="status" class="text-[10px] text-slate-500">Belum ada foto yang diambil.</span>
          </div>
          @error('foto_selifie')
            <p class="text-[11px] font-medium text-rose-600">{{ $message }}</p>
          @enderror
        </section>

        <button type="submit" class="w-full py-3 px-4 rounded-xl bg-[#0F1E38] hover:bg-[#1E3A6D] text-white text-xs font-bold shadow-md transition flex items-center justify-center gap-2">
          <i class="fa-solid fa-paper-plane text-sky-400"></i>
          <span>{{ $todayCheckin ? 'Perbarui Status Presensi Hari Ini' : 'Simpan Presensi Hari Ini' }}</span>
        </button>
      </form>
    </div>

    <!-- Kartu Kanan: Informasi Penempatan & Pembimbing PKL (5 Kolom) -->
    <div class="lg:col-span-5 flex h-full flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
      <div class="space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <div class="text-xs font-extrabold text-slate-800 flex items-center gap-2">
            <i class="fa-solid fa-building-user text-sky-600"></i>
            Informasi Penempatan PKL
          </div>
          @if ($penempatanAktif)
            <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
              Status: {{ ucfirst(str_replace('_', ' ', $penempatanAktif->status)) }}
            </span>
          @else
            <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold">
              Belum Aktif
            </span>
          @endif
        </div>

        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3 text-xs">
          <div>
            <span class="text-[10px] font-bold text-slate-400 uppercase block">Mitra DUDI / Industri</span>
            <span class="font-extrabold text-slate-900 text-sm">
              {{ $penempatanAktif?->dudi?->nama_dudi ?? 'Mitra belum ditetapkan' }}
            </span>
          </div>
          <div>
            <span class="text-[10px] font-bold text-slate-400 uppercase block">Alamat Kantor / Pabrik</span>
            <span class="font-medium text-slate-700 leading-relaxed">
              {{ $penempatanAktif?->dudi?->alamat ?? 'Alamat belum tersedia' }}
            </span>
          </div>
          <div class="grid grid-cols-2 gap-2 pt-1 border-t border-slate-200/60">
            <div>
              <span class="text-[10px] font-bold text-slate-400 uppercase block">Periode PKL</span>
              <span class="font-extrabold text-slate-800">
                {{ $penempatanAktif?->periodePkl?->nama ?? $penempatanAktif?->periodePkl?->tahun_ajaran ?? 'Periode aktif' }}
              </span>
            </div>
            <div>
              <span class="text-[10px] font-bold text-slate-400 uppercase block">Hari Kerja / Minggu</span>
              <span class="font-extrabold text-slate-800">{{ count($hariKerja) }} Hari / Minggu</span>
            </div>
          </div>
        </div>

        <!-- Pembimbing Lapangan & Guru -->
        <div class="space-y-2 text-xs">
          <div class="p-3 rounded-xl border border-slate-200/70 flex items-center justify-between">
            <div>
              <span class="text-[10px] text-slate-400 font-bold uppercase block">Pembimbing Lapangan (DUDI)</span>
              <span class="font-bold text-slate-800">
                {{ $penempatanAktif?->dudi?->pimpinan ?? 'Belum ditetapkan' }}
              </span>
            </div>
            <span class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center font-bold">
              <i class="fa-solid fa-user-tie"></i>
            </span>
          </div>

          <div class="p-3 rounded-xl border border-slate-200/70 flex items-center justify-between">
            <div>
              <span class="text-[10px] text-slate-400 font-bold uppercase block">Guru Pembimbing Sekolah</span>
              <span class="font-bold text-slate-800">
                {{ $penempatanAktif?->guru?->user?->name ?? $penempatanAktif?->guru?->nama ?? $siswa->guru?->nama ?? 'Belum ditetapkan' }}
              </span>
            </div>
            <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">
              <i class="fa-solid fa-chalkboard-user"></i>
            </span>
          </div>
        </div>
      </div>

      <section aria-label="Ringkasan Kehadiran" class="grid gap-3 lg:flex-1 lg:grid-rows-4">
        <article class="flex min-h-[88px] flex-col justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50/80 p-3.5">
          <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-slate-500">
            <span>Tingkat Kehadiran</span>
            <i class="fa-solid fa-chart-pie text-sky-600" aria-hidden="true"></i>
          </div>
          <div class="flex items-baseline justify-between gap-3">
            <strong class="text-xl font-black text-slate-900">{{ $attendanceRate }}%</strong>
            <span class="text-[10px] text-slate-500">{{ $presentCount }} dari {{ $expectedWorkdays }} hari kerja</span>
          </div>
          <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
            <div data-attendance-width="{{ min(100, max(0, (float) ($attendanceRate ?? 0))) }}" class="h-full rounded-full bg-emerald-500 transition-all duration-300"></div>
          </div>
        </article>

        <article class="flex min-h-[88px] flex-col justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50/80 p-3.5">
          <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-slate-500">
            <span>Total Kehadiran</span>
            <i class="fa-solid fa-circle-check text-emerald-600" aria-hidden="true"></i>
          </div>
          <div class="flex items-baseline gap-2">
            <strong class="text-xl font-black text-slate-900">{{ $presentCount }}</strong>
            <span class="text-xs font-semibold text-slate-500">Hari</span>
          </div>
          <p class="text-[10px] font-semibold text-emerald-700">Hadir di lokasi kerja PKL</p>
        </article>

        <article class="flex min-h-[88px] flex-col justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50/80 p-3.5">
          <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-slate-500">
            <span>Izin / Sakit</span>
            <i class="fa-solid fa-notes-medical text-amber-600" aria-hidden="true"></i>
          </div>
          <div class="flex items-baseline gap-2">
            <strong class="text-xl font-black text-slate-900">{{ $permitCount }}</strong>
            <span class="text-xs font-semibold text-slate-500">Hari</span>
          </div>
          <p class="text-[10px] text-slate-500">Izin resmi atau sakit</p>
        </article>

        <article class="flex min-h-[88px] flex-col justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50/80 p-3.5">
          <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-slate-500">
            <span>Kondisi Diri</span>
            <i class="fa-solid fa-shield-heart text-sky-600" aria-hidden="true"></i>
          </div>
          <strong class="text-lg font-black text-slate-900">
            @if ($todayCheckin)
              @include('shared.partials.attendance-condition', ['attendance' => $todayCheckin])
            @else
              Belum Lapor
            @endif
          </strong>
          <p class="text-[10px] text-slate-500">Laporan status hari ini</p>
        </article>
      </section>

      <!-- Panduan PRD -->
      <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-900 text-[11px] leading-relaxed">
        <strong class="font-bold block mb-0.5"><i class="fa-solid fa-circle-info mr-1"></i> Ketentuan PRD:</strong>
        Check-in wajib dilakukan setiap hari kerja. Guru pembimbing dan pembimbing DUDI akan menerima notifikasi otomatis jika kondisi siswa dilaporkan <em>Kurang Sehat</em> atau <em>Ada Kendala</em>.
      </div>
    </div>

  </div>

  <!-- RIWAYAT PRESENSI & TABEL -->
  <div id="riwayat-presensi" class="scroll-mt-20 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
      <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
        <i class="fa-solid fa-list-check text-sky-600"></i>
        Riwayat Presensi & Kondisi Harian Siswa
      </h3>
      <span class="text-xs font-bold text-slate-500">{{ $attendanceHistory->total() }} Catatan Tersimpan</span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse text-xs">
        <thead>
          <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
            <th class="py-3 px-4">Tanggal</th>
            <th class="py-3 px-4">Jam Masuk</th>
            <th class="py-3 px-4">Ketepatan Jam</th>
            <th class="py-3 px-4">Status Kehadiran</th>
            <th class="py-3 px-4">Kondisi Siswa</th>
            <th class="py-3 px-4">Lokasi / Mitra</th>
            <th class="py-3 px-4">Catatan</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-slate-700">
          @forelse ($attendanceHistory as $record)
            <tr class="hover:bg-slate-50/60 transition">
              <td class="py-3.5 px-4 font-bold text-slate-900">
                {{ \Illuminate\Support\Carbon::parse($record->tanggal)->translatedFormat('d M Y') }}
              </td>
              <td class="py-3.5 px-4 font-semibold text-slate-600">
                {{ $record->jam_masuk ? substr($record->jam_masuk, 0, 5) . ' WIB' : '-' }}
              </td>
              <td class="py-3.5 px-4">@include('shared.partials.attendance-timeliness', ['attendance' => $record, 'placements' => $siswa?->penempatans ?? collect()])</td>
              <td class="py-3.5 px-4">
                @if ($record->status === 'Hadir')
                  <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <i class="fa-solid fa-check text-[9px]"></i> Hadir
                  </span>
                @elseif ($record->status === 'Izin')
                  <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-700 border border-amber-200">
                    <i class="fa-solid fa-clock text-[9px]"></i> Izin
                  </span>
                @else
                  <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">
                    <i class="fa-solid fa-heart-pulse text-[9px]"></i> Sakit
                  </span>
                @endif
              </td>
              <td class="py-3.5 px-4">
                @include('shared.partials.attendance-condition', ['attendance' => $record])
              </td>
              <td class="py-3.5 px-4 text-slate-600">
                {{ $record->lokasi ?? '-' }}
              </td>
              <td class="py-3.5 px-4 text-slate-500 max-w-xs truncate">
                {{ $record->catatan ?? '-' }}
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center py-8 text-slate-400 font-medium">
                Belum ada data presensi yang tercatat.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="flex flex-col gap-3 border-t border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
      <p class="text-xs text-slate-500">
        Menampilkan {{ $attendanceHistory->firstItem() ?? 0 }}–{{ $attendanceHistory->lastItem() ?? 0 }} dari {{ $attendanceHistory->total() }} catatan
      </p>
      @if ($attendanceHistory->total() > 0)
        @php
          $currentPage = $attendanceHistory->currentPage();
          $lastPage = $attendanceHistory->lastPage();
          $startPage = max(1, $currentPage - 3);
          $endPage = min($lastPage, $startPage + 6);
          $startPage = max(1, $endPage - 6);
        @endphp
        <nav aria-label="Navigasi halaman riwayat presensi" class="max-w-full overflow-x-auto">
          <div class="inline-flex overflow-hidden rounded-lg bg-slate-800 shadow-sm">
            @if ($attendanceHistory->onFirstPage())
              <span aria-disabled="true" aria-label="Halaman sebelumnya" class="inline-flex h-9 w-9 shrink-0 items-center justify-center text-xs text-slate-500">
                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
              </span>
            @else
              <a href="{{ $attendanceHistory->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="inline-flex h-9 w-9 shrink-0 items-center justify-center text-xs text-slate-300 transition hover:bg-slate-700 hover:text-white">
                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
              </a>
            @endif

            @if ($startPage > 1)
              <a href="{{ $attendanceHistory->url(1) }}" class="inline-flex h-9 min-w-9 shrink-0 items-center justify-center border-l border-white/10 px-3 text-xs font-semibold text-slate-300 transition hover:bg-slate-700 hover:text-white">1</a>
              @if ($startPage > 2)
                <span aria-hidden="true" class="inline-flex h-9 min-w-9 shrink-0 items-center justify-center border-l border-white/10 px-2 text-xs text-slate-400">...</span>
              @endif
            @endif

            @for ($page = $startPage; $page <= $endPage; $page++)
              @if ($page === $currentPage)
                <span aria-current="page" class="inline-flex h-9 min-w-9 shrink-0 items-center justify-center border-l border-white/10 bg-sky-600 px-3 text-xs font-bold text-white">{{ $page }}</span>
              @else
                <a href="{{ $attendanceHistory->url($page) }}" class="inline-flex h-9 min-w-9 shrink-0 items-center justify-center border-l border-white/10 px-3 text-xs font-semibold text-slate-300 transition hover:bg-slate-700 hover:text-white">{{ $page }}</a>
              @endif
            @endfor

            @if ($endPage < $lastPage)
              @if ($endPage < $lastPage - 1)
                <span aria-hidden="true" class="inline-flex h-9 min-w-9 shrink-0 items-center justify-center border-l border-white/10 px-2 text-xs text-slate-400">...</span>
              @endif
              <a href="{{ $attendanceHistory->url($lastPage) }}" class="inline-flex h-9 min-w-9 shrink-0 items-center justify-center border-l border-white/10 px-3 text-xs font-semibold text-slate-300 transition hover:bg-slate-700 hover:text-white">{{ $lastPage }}</a>
            @endif

            @if ($attendanceHistory->hasMorePages())
              <a href="{{ $attendanceHistory->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="inline-flex h-9 w-9 shrink-0 items-center justify-center border-l border-white/10 text-xs text-slate-300 transition hover:bg-slate-700 hover:text-white">
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
              </a>
            @else
              <span aria-disabled="true" aria-label="Halaman berikutnya" class="inline-flex h-9 w-9 shrink-0 items-center justify-center border-l border-white/10 text-xs text-slate-500">
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
              </span>
            @endif
          </div>
        </nav>
      @endif
    </div>
  </div>

  @endif
</div>

<script>
(() => {
  // Atur lebar progress bar kehadiran dari data-attribute
  document.querySelectorAll('[data-attendance-width]').forEach((el) => {
    const val = Number(el.dataset.attendanceWidth);
    if (Number.isFinite(val)) {
      el.style.width = `${Math.min(100, Math.max(0, val))}%`;
    }
  });

  // Sorotan visual kartu radio status & kondisi
  const optionCards = document.querySelectorAll('.checkin-option-card');
  const syncOptionCards = () => {
    optionCards.forEach((card) => {
      const input = card.querySelector('input[type="radio"]');
      if (!input) return;
      const checked = input.checked;
      card.classList.toggle('border-sky-500', checked && input.name === 'status');
      card.classList.toggle('bg-sky-50/70', checked && input.name === 'status');
      card.classList.toggle('border-emerald-500', checked && input.name === 'kondisi');
      card.classList.toggle('bg-emerald-50/70', checked && input.name === 'kondisi');
      card.classList.toggle('border-slate-200', !checked);
    });
  };
  optionCards.forEach((card) => {
    const input = card.querySelector('input[type="radio"]');
    if (input) input.addEventListener('change', syncOptionCards);
  });
  syncOptionCards();
  // Radar Geofence
  const radarEl = document.getElementById('student-geofence-radar');
  const formEl = document.getElementById('student-checkin-form');
  const scanBtn = document.getElementById('scan-student-location');
  const accuracyEl = document.getElementById('gps-accuracy');
  const zoneStatusEl = document.getElementById('geofence-zone-status');
  const markerEl = document.getElementById('student-radar-marker');
  const messageEl = document.getElementById('geofence-message');
  const coordsEl = document.getElementById('geofence-coordinates');
  const distanceEl = document.getElementById('geofence-distance');

  const officeLat = parseFloat(radarEl?.dataset.officeLatitude ?? '');
  const officeLng = parseFloat(radarEl?.dataset.officeLongitude ?? '');
  const radiusMeters = Math.max(1, parseFloat(radarEl?.dataset.radiusMeters ?? '100') || 100);

  const haversineMeters = (lat1, lon1, lat2, lon2) => {
    const toRad = (deg) => (deg * Math.PI) / 180;
    const R = 6371000;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a =
      Math.sin(dLat / 2) * Math.sin(dLat / 2) +
      Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
    return 2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  };

  if (scanBtn && formEl) {
    scanBtn.addEventListener('click', () => {
      if (!navigator.geolocation) {
        if (messageEl) messageEl.textContent = 'Browser tidak mendukung Geolocation.';
        return;
      }
      scanBtn.disabled = true;
      if (messageEl) messageEl.textContent = 'Sedang membaca posisi GPS perangkat...';

      navigator.geolocation.getCurrentPosition(
        (pos) => {
          scanBtn.disabled = false;
          const { latitude, longitude, accuracy } = pos.coords;
          const accRounded = Math.round(accuracy || 0);

          formEl.querySelector('input[name="latitude"]').value = latitude.toFixed(6);
          formEl.querySelector('input[name="longitude"]').value = longitude.toFixed(6);
          formEl.querySelector('input[name="accuracy_meters"]').value = String(accRounded);
          formEl.querySelector('input[name="location_checked_at"]').value = new Date().toISOString();

          if (accuracyEl) accuracyEl.textContent = `Akurasi GPS ± ${accRounded} meter`;
          if (coordsEl) coordsEl.textContent = `${latitude.toFixed(6)}, ${longitude.toFixed(6)}`;
          if (markerEl) markerEl.classList.remove('hidden');

          if (Number.isFinite(officeLat) && Number.isFinite(officeLng)) {
            const dist = Math.round(haversineMeters(latitude, longitude, officeLat, officeLng));
            if (distanceEl) distanceEl.textContent = `${dist} meter`;
            const inside = dist <= radiusMeters;
            if (zoneStatusEl) {
              zoneStatusEl.textContent = inside ? 'Dalam radius' : 'Di luar radius';
              zoneStatusEl.className = inside
                ? 'absolute right-3 top-3 z-10 rounded-full bg-emerald-600 px-3 py-1 text-[11px] font-extrabold text-white'
                : 'absolute right-3 top-3 z-10 rounded-full bg-rose-600 px-3 py-1 text-[11px] font-extrabold text-white';
            }
            if (messageEl) {
              messageEl.textContent = inside
                ? `Posisi terdeteksi ${dist} m dari titik DUDI (batas maks. ${radiusMeters} m). Lengkapi form lalu klik Simpan Presensi Hari Ini.`
                : `Jarak terdeteksi ${dist} m dari titik DUDI (batas maks. ${radiusMeters} m).`;
            }
          } else {
            if (distanceEl) distanceEl.textContent = 'Titik DUDI belum diatur';
            if (zoneStatusEl) zoneStatusEl.textContent = 'Koordinat terbaca';
            if (messageEl) messageEl.textContent = 'Koordinat berhasil dibaca. Pastikan titik kantor DUDI sudah disimpan pada menu Pengaturan DUDI.';
          }
        },
        (err) => {
          scanBtn.disabled = false;
          if (messageEl) {
            messageEl.textContent = err.code === err.PERMISSION_DENIED
              ? 'Izin lokasi ditolak. Aktifkan izin lokasi di browser lalu coba lagi.'
              : 'Gagal membaca GPS perangkat. Pastikan GPS aktif dan coba kembali.';
          }
        },
        { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
      );
    });
  }

  // Kamera Selfie Presensi
  const startCamBtn = document.getElementById('start-attendance-camera');
  const captureBtn = document.getElementById('capture-attendance-selfie');
  const retakeBtn = document.getElementById('retake-attendance-selfie');
  const chooseBtn = document.getElementById('choose-attendance-selfie');
  const fileInput = document.getElementById('attendance-selfie-file');
  const videoEl = document.getElementById('attendance-camera');
  const previewEl = document.getElementById('attendance-selfie-preview');
  const placeholderEl = document.getElementById('attendance-camera-placeholder');
  const canvasEl = document.getElementById('attendance-camera-canvas');
  const selfieStatusEl = document.getElementById('attendance-selfie-status');

  let mediaStream = null;

  const setSelfieStatus = (text) => {
    if (selfieStatusEl) selfieStatusEl.textContent = text;
  };

  const stopCamera = () => {
    if (mediaStream) {
      mediaStream.getTracks().forEach((t) => t.stop());
      mediaStream = null;
    }
    if (videoEl) {
      videoEl.srcObject = null;
      videoEl.classList.add('hidden');
    }
    if (captureBtn) {
      captureBtn.disabled = true;
      captureBtn.className = 'cursor-not-allowed rounded-xl bg-sky-100 px-3.5 py-2.5 text-[11px] font-bold text-sky-400';
    }
  };

  const openCameraStream = async (constraints) => {
    return await navigator.mediaDevices.getUserMedia(constraints);
  };

  if (startCamBtn && videoEl) {
    startCamBtn.addEventListener('click', async () => {
      if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
        setSelfieStatus('Browser tidak mendukung kamera langsung; gunakan tombol Pilih foto.');
        return;
      }

      startCamBtn.disabled = true;
      setSelfieStatus('Membuka kamera...');

      try {
        try {
          mediaStream = await openCameraStream({ video: { facingMode: 'user' }, audio: false });
        } catch (_) {
          mediaStream = await openCameraStream({ video: true, audio: false });
        }

        videoEl.srcObject = mediaStream;
        videoEl.classList.remove('hidden');
        await videoEl.play();

        if (previewEl) previewEl.classList.add('hidden');
        if (placeholderEl) placeholderEl.classList.add('hidden');
        if (captureBtn) {
          captureBtn.disabled = false;
          captureBtn.className = 'rounded-xl bg-sky-600 px-3.5 py-2.5 text-[11px] font-bold text-white transition hover:bg-sky-700';
        }
        setSelfieStatus('Kamera aktif. Tekan Ambil foto.');
      } catch (err) {
        stopCamera();
        if (err && err.name === 'NotAllowedError') {
          setSelfieStatus('Izin kamera ditolak. Izinkan kamera di browser atau gunakan Pilih foto.');
        } else if (err && err.name === 'NotFoundError') {
          setSelfieStatus('Kamera tidak ditemukan pada perangkat. Gunakan tombol Pilih foto.');
        } else {
          setSelfieStatus('Kamera gagal dibuka (' + (err?.name || 'error') + '). Gunakan tombol Pilih foto.');
        }
      } finally {
        startCamBtn.disabled = false;
      }
    });
  }

  if (captureBtn && videoEl && canvasEl && fileInput) {
    captureBtn.addEventListener('click', () => {
      const w = videoEl.videoWidth || 640;
      const h = videoEl.videoHeight || 480;
      canvasEl.width = w;
      canvasEl.height = h;
      const ctx = canvasEl.getContext('2d');
      if (!ctx) return;

      ctx.save();
      ctx.translate(w, 0);
      ctx.scale(-1, 1);
      ctx.drawImage(videoEl, 0, 0, w, h);
      ctx.restore();

      canvasEl.toBlob((blob) => {
        if (!blob) return;
        const file = new File([blob], 'selfie-presensi.jpg', { type: 'image/jpeg' });
        const dt = new DataTransfer();
        dt.items.add(file);
        fileInput.files = dt.files;

        if (previewEl) {
          previewEl.src = URL.createObjectURL(blob);
          previewEl.classList.remove('hidden');
        }
        stopCamera();
        if (retakeBtn) retakeBtn.classList.remove('hidden');
        setSelfieStatus('Foto selfie siap dikirim.');
      }, 'image/jpeg', 0.9);
    });
  }

  if (retakeBtn) {
    retakeBtn.addEventListener('click', () => {
      if (fileInput) fileInput.value = '';
      if (previewEl) {
        previewEl.src = '';
        previewEl.classList.add('hidden');
      }
      if (placeholderEl) placeholderEl.classList.remove('hidden');
      retakeBtn.classList.add('hidden');
      setSelfieStatus('Belum ada foto yang diambil.');
      startCamBtn?.click();
    });
  }

  if (chooseBtn && fileInput) {
    chooseBtn.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', () => {
      const file = fileInput.files?.[0];
      if (!file) return;
      stopCamera();
      if (placeholderEl) placeholderEl.classList.add('hidden');
      if (previewEl) {
        previewEl.src = URL.createObjectURL(file);
        previewEl.classList.remove('hidden');
      }
      if (retakeBtn) retakeBtn.classList.remove('hidden');
      setSelfieStatus(`Foto dipilih: ${file.name}`);
    });
  }
})();
</script>
@endsection