@extends('layouts.student')

@section('title', 'Dashboard Siswa - Portal PKL.ID')

@section('content')
<div class="space-y-4">

  <!-- 1. STATUS RINGKAS & PRESENSI HARI INI -->
  <section class="grid grid-cols-1 items-start gap-4 lg:grid-cols-12">
     
      <!-- Kolom Kiri: Sapaan & Status Penempatan -->
      <div class="lg:col-span-7 space-y-3">
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-xs font-semibold">
          <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
          {{ $penempatanAktif?->status === 'disetujui' ? 'Penempatan dikonfirmasi sekolah' : ($penempatanAktif ? 'Menunggu konfirmasi sekolah' : 'Menunggu penempatan sekolah') }}
        </span>
        
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Selamat Datang, {{ $siswa->nama ?? 'Siswa' }}! 👋</h1>
        
        <p class="text-slate-300 text-xs sm:text-sm leading-relaxed">
          Siswa Kompetensi Keahlian <strong class="text-white">{{ $siswa->jurusan ?? 'Jurusan belum diisi' }}</strong> • Penempatan di <strong class="text-sky-300">{{ $penempatanAktif?->status === 'disetujui' ? $penempatanAktif->dudi?->nama_dudi : 'Menunggu penempatan' }}</strong>
        </p>

        <!-- Baris Info Kecil -->
        <div class="flex flex-wrap items-center gap-3 pt-2 text-xs font-medium text-slate-300">
          <div class="flex items-center gap-1.5 bg-white/10 px-3 py-1.5 rounded-xl border border-white/10">
            <i class="fa-solid fa-calendar-days text-sky-400"></i>
            <span>{{ $periodeAktif->tahun_ajaran ?? 'Belum ada periode aktif' }}</span>
      <!-- Informasi ringkas tanpa card pembungkus -->
      <div class="space-y-3 lg:col-span-8">
        <p class="bg-gradient-to-r from-[#0F1E38] to-sky-500 bg-clip-text text-3xl font-bold leading-tight text-transparent">Selamat datang, {{ $siswa->nama ?? 'Siswa' }}.</p>
        <span class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-semibold {{ $penempatanAktif ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
          <span class="h-2 w-2 rounded-full {{ $penempatanAktif ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
          {{ $penempatanAktif ? 'PKL sedang berjalan' : 'Penempatan belum aktif' }}
        </span>

        <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-700">
          <div class="flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5">
            <i class="fa-solid fa-calendar-days text-sky-600"></i>
            <span>{{ $periodeAktif->tahun_ajaran ?? 'Tahun Ajaran Aktif' }}</span>
          </div>
          <div class="flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-emerald-700">
            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
            <span>Tingkat Presensi: {{ $attendanceRate }}%</span>
          </div>
          <div class="flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5">
            <i class="fa-solid fa-book text-sky-600"></i>
            <span>Logbook: {{ $approvedLogbooks }} Disetujui</span>
          </div>
        </div>

        @if ($todayLogbook)
          <div class="flex items-center gap-1.5 text-[11px] font-medium text-emerald-700">
            <i class="fa-solid fa-circle-check"></i>
            <span>Logbook hari ini: <strong>{{ $todayLogbook->is_draft ? 'Draf Disimpan' : ($todayLogbook->status === 'Disetujui' ? 'Disetujui Pembimbing' : 'Menunggu Pengesahan') }}</strong></span>
          </div>
        @else
          <div class="flex items-center gap-1.5 text-[11px] font-medium text-amber-700">
            <i class="fa-solid fa-clock"></i>
            <span>Anda belum mengisi logbook aktivitas untuk hari ini.</span>
          </div>
        @endif

        <!-- Statistik ditempatkan di bawah ringkasan agar tidak menyisakan area kosong -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
          <div class="space-y-1 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div class="text-[10px] font-bold uppercase text-slate-400">Tingkat Hadir</div>
            <div class="text-xl font-black text-slate-900">{{ $attendanceRate }}%</div>
            <div class="text-[10px] font-bold text-emerald-600">{{ $presentCount }} Hari Hadir</div>
          </div>
          <div class="space-y-1 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div class="text-[10px] font-bold uppercase text-slate-400">Total Presensi</div>
            <div class="text-xl font-black text-slate-900">{{ $totalCheckins }}</div>
            <div class="text-[10px] font-medium text-slate-500">Hari tercatat</div>
          </div>
          <div class="space-y-1 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div class="text-[10px] font-bold uppercase text-slate-400">Logbook Sah</div>
            <div class="text-xl font-black text-emerald-700">{{ $approvedLogbooks }}</div>
            <div class="text-[10px] font-medium text-slate-500">Disetujui DUDI</div>
          </div>
          <div class="space-y-1 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
            <div class="text-[10px] font-bold uppercase text-slate-400">Pending Review</div>
            <div class="text-xl font-black text-amber-700">{{ $pendingLogbooks }}</div>
            <div class="text-[10px] font-medium text-slate-500">Menunggu respon</div>
          </div>
        </div>
      </div>

      <!-- Card Presensi Hari Ini tetap ditampilkan -->
      <div class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm lg:col-span-4">
        <div class="flex items-center justify-between">
          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Presensi Hari Ini</span>
          @if ($todayCheckin)
            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-black tracking-wide text-emerald-800">
              Hadir • {{ substr($todayCheckin->jam_masuk, 0, 5) }} WIB
            </span>
          @else
            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-black tracking-wide text-amber-800">
              Belum Check-in
            </span>
          @endif
        </div>

        @if ($todayCheckin)
          <div class="space-y-1 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs">
            <div class="flex items-center justify-between">
              <span class="text-slate-600">Kondisi:</span>
              <span class="font-extrabold text-slate-900">{{ ucfirst(str_replace('_', ' ', $todayCheckin->kondisi)) }}</span>
            </div>
            <div class="flex items-center justify-between">
              <span class="text-slate-600">Status:</span>
              <span class="font-bold text-emerald-700">{{ $todayCheckin->status }}</span>
            </div>
          </div>
          <a href="{{ route('siswa.checkin') }}" class="flex w-full items-center justify-center gap-2 rounded-xl bg-slate-100 px-4 py-2.5 text-xs font-bold text-slate-900 transition hover:bg-slate-200">
            <i class="fa-solid fa-pen-to-square"></i>
            <span>Perbarui Status Presensi</span>
          </a>
        @else
          <a href="{{ route('siswa.checkin') }}" class="flex w-full items-center justify-center gap-2 rounded-xl bg-sky-600 px-4 py-3.5 text-xs font-extrabold text-white shadow-sm transition hover:bg-sky-700">
            <i class="fa-solid fa-user-check text-sm"></i>
            <span>Check-in Mandiri Sekarang</span>
          </a>
        @endif

        <div class="flex items-center justify-between border-t border-slate-200 pt-2 text-[11px] text-slate-600">
          <a href="{{ route('siswa.logbook') }}" class="flex items-center gap-1.5 font-bold text-sky-700 hover:underline">
            <i class="fa-solid fa-book-journal-whills"></i>
            <span>{{ $todayLogbook ? 'Lihat Logbook Hari Ini' : 'Tulis Logbook Hari Ini' }}</span>
          </a>
          <a href="{{ route('siswa.checkin') }}" class="text-slate-600 hover:underline">
            Riwayat Presensi &rsaquo;
          </a>
        </div>
      </div>
  </section>

  <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div><h2 class="text-sm font-extrabold text-slate-900">Status PKL Anda</h2><p class="mt-1 text-xs text-slate-500">Perkembangan penempatan dan kegiatan hari ini.</p></div>
      <span class="rounded-full px-3 py-1 text-[10px] font-bold {{ $penempatanAktif?->status === 'disetujui' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $penempatanAktif ? str_replace('_', ' ', ucfirst($penempatanAktif->status)) : 'Menunggu penempatan' }}</span>
    </div>
    <div class="mt-4 grid gap-3 sm:grid-cols-3">
      <div class="rounded-xl bg-slate-50 p-3"><p class="text-[10px] font-bold uppercase text-slate-500">Mitra</p><p class="mt-1 text-xs font-bold text-slate-900">{{ $penempatanAktif?->status === 'disetujui' ? $penempatanAktif->dudi?->nama_dudi : ($penempatanAktif ? 'Menunggu konfirmasi sekolah' : 'Belum ditetapkan') }}</p></div>
      <div class="rounded-xl bg-slate-50 p-3"><p class="text-[10px] font-bold uppercase text-slate-500">Presensi hari ini</p><p class="mt-1 text-xs font-bold text-slate-900">{{ $todayCheckin ? $todayCheckin->status.' · '.substr($todayCheckin->jam_masuk ?? '', 0, 5) : 'Belum check-in' }}{{ $todayCheckin?->jam_pulang ? ' · Pulang '.substr($todayCheckin->jam_pulang, 0, 5) : '' }}</p></div>
      <div class="rounded-xl bg-slate-50 p-3"><p class="text-[10px] font-bold uppercase text-slate-500">Logbook hari ini</p><p class="mt-1 text-xs font-bold text-slate-900">{{ $todayLogbook ? ($todayLogbook->is_draft ? 'Draf' : $todayLogbook->status) : 'Belum diisi' }}</p></div>
    </div>
    <ol class="grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-3">
      <li class="flex items-start gap-2"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $penempatanAktif ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-400' }}"><i class="fa-solid fa-building text-[10px]"></i></span><div><p class="text-xs font-bold text-slate-800">Mitra ditetapkan sekolah</p><p class="text-[10px] text-slate-500">{{ $penempatanAktif?->created_at?->translatedFormat('d M Y') ?? 'Menunggu penempatan' }}</p></div></li>
      <li class="flex items-start gap-2"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $penempatanAktif?->status === 'disetujui' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-400' }}"><i class="fa-solid fa-check text-[10px]"></i></span><div><p class="text-xs font-bold text-slate-800">Konfirmasi kepala sekolah</p><p class="text-[10px] text-slate-500">{{ $penempatanAktif?->status === 'disetujui' ? ($penempatanAktif->disetujui_pada?->translatedFormat('d M Y') ?? 'Disetujui') : 'Menunggu konfirmasi' }}</p></div></li>
      <li class="flex items-start gap-2"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $penempatanAktif?->periodePkl?->status === 'berjalan' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-400' }}"><i class="fa-solid fa-flag-checkered text-[10px]"></i></span><div><p class="text-xs font-bold text-slate-800">Masa PKL</p><p class="text-[10px] text-slate-500">{{ $penempatanAktif?->periodePkl?->status === 'berjalan' ? 'Sedang berlangsung' : ucfirst($penempatanAktif?->periodePkl?->status ?? 'Belum dimulai') }}</p></div></li>
    </ol>
  </section>

  <!-- 2. GRID UTAMA: IKHTISAR KEHADIRAN (KIRI) & INFORMASI PEMBIMBING (KANAN) -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    
    <!-- Bagian Kiri (8 Kolom): Ikhtisar Kehadiran & Jurnal Terbaru -->
    <div class="lg:col-span-8 space-y-4">
      
      <!-- Tabel Jurnal Harian Terakhir -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
          <div>
            <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
              <i class="fa-solid fa-clock-rotate-left text-sky-600"></i>
              Jurnal Aktivitas Terbaru
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">Entri logbook harian yang terakhir dicatat.</p>
          </div>
          <a href="{{ route('siswa.logbook') }}" class="text-xs font-bold text-sky-600 hover:underline">
            Lihat Semua &rsaquo;
          </a>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-100 text-slate-500 font-bold uppercase text-[10px] tracking-wider">
                <th class="py-3 px-4">Tanggal & Waktu</th>
                <th class="py-3 px-4">Uraian Pekerjaan Teknis</th>
                <th class="py-3 px-4">Status Pengesahan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
              @forelse ($recentLogbooks as $logbook)
                <tr class="hover:bg-slate-50/50 transition">
                  <td class="py-3.5 px-4 font-bold text-slate-900 whitespace-nowrap">
                    {{ \Illuminate\Support\Carbon::parse($logbook->tanggal)->translatedFormat('d M Y') }}
                    <span class="block text-[10px] font-normal text-slate-500">
                      {{ $logbook->jam_mulai ? substr($logbook->jam_mulai, 0, 5) : '08:00' }} - {{ $logbook->jam_selesai ? substr($logbook->jam_selesai, 0, 5) : '17:00' }} WIB
                    </span>
                  </td>
                  <td class="py-3.5 px-4">
                    <p class="line-clamp-2 text-slate-800 font-medium">{{ $logbook->kegiatan }}</p>
                  </td>
                  <td class="py-3.5 px-4 whitespace-nowrap">
                    @if ($logbook->is_draft)
                      <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-bold text-[10px]">
                        Draf
                      </span>
                    @elseif ($logbook->status === 'Disetujui')
                      <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-[10px]">
                        Disetujui
                      </span>
                    @elseif ($logbook->status === 'Pending')
                      <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-bold text-[10px]">
                        Pending
                      </span>
                    @else
                      <span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-bold text-[10px]">
                        Perlu Revisi
                      </span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="3" class="text-center py-8 text-slate-400 font-medium">
                    Belum ada riwayat logbook yang tercatat.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <!-- Info Kontak Pembimbing Sekolah & DUDI -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
          <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold text-sky-600 uppercase tracking-wider">Sekolah (SMK)</span>
            <i class="fa-solid fa-school text-slate-400"></i>
          </div>
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center font-bold text-slate-700">{{ $siswa?->guru?->nama ? mb_strtoupper(mb_substr($siswa->guru->nama, 0, 2)) : '?' }}</div>
            <div>
              <div class="text-xs font-bold text-slate-900">{{ $siswa->guru->nama ?? 'Belum ditetapkan' }}</div>
              <div class="text-[11px] text-slate-500">Guru Pembimbing PKL, {{ $siswa->jurusan ?? 'kompetensi belum ditentukan' }}</div>
              @if ($siswa?->guru?->nip)<div class="text-[10px] text-slate-400">NIP: {{ $siswa->guru->nip }}</div>@endif
            </div>
          </div>
          @if ($siswa->guru?->kontak)
            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $siswa->guru->kontak) }}" target="_blank" class="w-full py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-xs border border-emerald-200 transition flex items-center justify-center gap-2">
              <i class="fa-brands fa-whatsapp text-sm"></i> Hubungi WhatsApp Guru
            </a>
          @else
            <div class="text-[11px] text-slate-400 text-center py-1">Kontak guru belum ditambahkan</div>
          @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
          <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider">Mitra Industri (DUDI)</span>
            <i class="fa-solid fa-building text-slate-400"></i>
          </div>
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-sky-100 flex items-center justify-center font-bold text-sky-800">{{ $siswa?->dudi?->pimpinan ? mb_strtoupper(mb_substr($siswa->dudi->pimpinan, 0, 2)) : '?' }}</div>
            <div>
              <div class="text-xs font-bold text-slate-900">{{ $siswa->dudi->pimpinan ?? 'Belum ditetapkan' }}</div>
              <div class="text-[11px] text-slate-500">Pembimbing Lapangan</div>
              <div class="text-[10px] text-sky-600 font-semibold">{{ $siswa->dudi->nama_dudi ?? 'Mitra belum ditetapkan' }}</div>
            </div>
          </div>
          @if ($siswa->dudi?->kontak)
            <a href="tel:{{ $siswa->dudi->kontak }}" class="w-full py-2 rounded-xl bg-[#0F1E38] hover:bg-[#1E3A6D] text-white font-bold text-xs transition flex items-center justify-center gap-2 shadow-sm">
              <i class="fa-solid fa-phone text-xs"></i> Kontak Kantor DUDI ({{ $siswa->dudi->kontak }})
            </a>
          @else
            <div class="text-[11px] text-slate-400 text-center py-1">Kontak DUDI belum ditambahkan</div>
          @endif
        </div>
      </div>

    </div>

    <!-- Bagian Kanan (4 Kolom): Kalender Ringkas & Ketentuan PKL -->
    <div class="lg:col-span-4 space-y-4">
      
      <!-- Kartu Ringkasan Penempatan -->
      <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
        <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
          <i class="fa-solid fa-briefcase text-sky-600"></i>
          Profil Penempatan
        </h3>

        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/60 space-y-2 text-xs">
          <div>
            <span class="text-[10px] text-slate-400 uppercase font-bold block">Nama Lengkap Siswa</span>
            <span class="font-extrabold text-slate-800">{{ $siswa->nama ?? 'Belum terhubung' }}</span>
          </div>
          <div>
            <span class="text-[10px] text-slate-400 uppercase font-bold block">NIS / NISN</span>
            <span class="font-medium text-slate-700">{{ $siswa->nis ?? '—' }}</span>
          </div>
          <div>
            <span class="text-[10px] text-slate-400 uppercase font-bold block">Kelas & Kompetensi</span>
            <span class="font-medium text-slate-700">{{ $siswa->kelas ?? '—' }} — {{ $siswa->jurusan ?? '—' }}</span>
          </div>
          <div>
            <span class="text-[10px] text-slate-400 uppercase font-bold block">Alamat Perusahaan</span>
            <span class="font-medium text-slate-600 leading-relaxed">{{ $siswa->dudi->alamat ?? 'Belum tersedia' }}</span>
          </div>
        </div>

        <div class="rounded-xl border border-sky-200 bg-sky-50 p-4 space-y-3">
          <div class="flex items-center gap-2 text-sm font-extrabold text-slate-900">
            <i class="fa-solid fa-route text-sky-600"></i> Jadwal magang
          </div>
          @if ($penempatanAktif?->periodePkl)
            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 text-xs">
              <div>
                <span class="block text-[10px] font-bold uppercase text-slate-500">Mulai</span>
                <span class="font-bold text-slate-900">{{ $penempatanAktif->periodePkl->tanggal_mulai->translatedFormat('d M Y') }}</span>
              </div>
              <i class="fa-solid fa-arrow-right text-sky-500" aria-hidden="true"></i>
              <div class="text-right">
                <span class="block text-[10px] font-bold uppercase text-slate-500">Selesai</span>
                <span class="font-bold text-slate-900">{{ $penempatanAktif->periodePkl->tanggal_selesai->translatedFormat('d M Y') }}</span>
              </div>
            </div>
            @php
              $namaHari = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
            @endphp
            <p class="text-xs leading-relaxed text-slate-700">
              <strong>Hari masuk:</strong> {{ collect($hariKerja)->map(fn ($hari) => $namaHari[$hari] ?? '')->filter()->implode(', ') }}
              <span class="text-slate-500">({{ count($hariKerja) }} hari per minggu)</span>
            </p>
          @else
            <p class="text-xs text-slate-600">Jadwal mulai, selesai, dan hari masuk akan tampil setelah penempatan ditetapkan.</p>
          @endif
        </div>

        <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-900 text-[11px] leading-relaxed">
          <strong class="font-bold block mb-0.5"><i class="fa-solid fa-circle-info mr-1"></i> Ketentuan PRD Bagian 5:</strong>
          Siswa wajib melakukan check-in kondisi harian dan mengisi logbook aktivitas setiap hari kerja agar status PKL tetap aktif dan tercatat pada sistem monitoring sekolah.
        </div>
      </div>

    </div>

  </div>

</div>
@endsection
