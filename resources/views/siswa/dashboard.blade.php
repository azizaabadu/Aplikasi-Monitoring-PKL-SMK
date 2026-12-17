@extends('layouts.student')

@section('title', 'Dashboard Siswa - Portal PKL.ID')

@section('content')
<div class="space-y-4">
  @include('shared.partials.attendance-alerts')

  <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-12">
    <div class="space-y-4 lg:col-span-8">
      <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="relative isolate overflow-hidden rounded-2xl bg-gradient-to-br from-[#0F1E38] via-[#12345B] to-[#075985] px-5 py-5 text-white shadow-md sm:px-6 sm:py-6">
          <div aria-hidden="true" class="pointer-events-none absolute -right-8 -top-12 -z-10 h-40 w-40 rounded-full border-[18px] border-white/5"></div>
          <div aria-hidden="true" class="pointer-events-none absolute -bottom-16 right-20 -z-10 h-36 w-36 rounded-full bg-sky-300/10 blur-2xl"></div>
          <div class="flex items-center justify-between gap-4">
            <div class="min-w-0">
              <span class="mb-3 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-sky-100">
                <i class="fa-solid fa-sun text-sky-300" aria-hidden="true"></i>
                Dashboard Siswa
              </span>
              <p class="text-sm font-medium text-sky-100 sm:text-base">Selamat datang,</p>
              <h2 class="mt-1 break-words text-2xl font-extrabold leading-tight tracking-tight sm:text-3xl">{{ $siswa->nama ?? 'Siswa' }}</h2>
            </div>
            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-white/15 bg-white/10 text-2xl text-sky-100 shadow-inner sm:h-16 sm:w-16" aria-hidden="true">
              <i class="fa-solid fa-graduation-cap"></i>
            </span>
          </div>
        </div>
        <div>
        <span class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-semibold {{ $penempatanAktif ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
          <span class="h-2 w-2 rounded-full {{ $penempatanAktif ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
          {{ $penempatanAktif?->periodePkl?->status === 'berjalan' ? 'PKL sedang berjalan' : ($penempatanAktif ? 'Penempatan disetujui' : 'Penempatan belum aktif') }}
        </span>

        </div>

        <div class="grid grid-cols-1 gap-3 min-[360px]:grid-cols-2 sm:grid-cols-4">
          <div class="flex min-h-28 flex-col justify-between rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4 shadow-sm">
            <div class="text-[10px] font-bold uppercase text-slate-400">Tingkat Hadir</div>
            <div class="text-xl font-black text-slate-900">{{ $attendanceRate }}%</div>
            <div class="text-[10px] font-bold text-emerald-600">{{ $presentCount }} Hari Hadir</div>
          </div>
          <div class="flex min-h-28 flex-col justify-between rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4 shadow-sm">
            <div class="text-[10px] font-bold uppercase text-slate-400">Total Presensi</div>
            <div class="text-xl font-black text-slate-900">{{ $totalCheckins }}</div>
            <div class="text-[10px] font-medium text-slate-500">Hari tercatat</div>
          </div>
          <div class="flex min-h-28 flex-col justify-between rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4 shadow-sm">
            <div class="text-[10px] font-bold uppercase text-slate-400">Logbook Sah</div>
            <div class="text-xl font-black text-emerald-700">{{ $approvedLogbooks }}</div>
            <div class="text-[10px] font-medium text-slate-500">Disetujui DUDI</div>
          </div>
          <div class="flex min-h-28 flex-col justify-between rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4 shadow-sm">
            <div class="text-[10px] font-bold uppercase text-slate-400">Pending Review</div>
            <div class="text-xl font-black text-amber-700">{{ $pendingLogbooks }}</div>
            <div class="text-[10px] font-medium text-slate-500">Menunggu respon</div>
          </div>
        </div>
      </div>

    <div class="space-y-4">
      
      <!-- Tabel Jurnal Harian Terakhir -->
      <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5">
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
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="flex h-full flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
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

        <div class="flex h-full flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
          <div class="flex items-center justify-between">
            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider">Mitra Industri (DUDI)</span>
            <i class="fa-solid fa-building text-slate-400"></i>
          </div>
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-sky-100 flex items-center justify-center font-bold text-sky-800">{{ $penempatanAktif?->dudi?->pimpinan ? mb_strtoupper(mb_substr($penempatanAktif->dudi->pimpinan, 0, 2)) : '?' }}</div>
            <div>
              <div class="text-xs font-bold text-slate-900">{{ $penempatanAktif?->dudi?->pimpinan ?? 'Belum ditetapkan' }}</div>
              <div class="text-[11px] text-slate-500">Pembimbing Lapangan</div>
              <div class="text-[10px] text-sky-600 font-semibold">{{ $penempatanAktif?->dudi?->nama_dudi ?? 'Mitra belum ditetapkan' }}</div>
            </div>
          </div>
          @if ($penempatanAktif?->dudi?->kontak)
            <a href="tel:{{ $penempatanAktif->dudi->kontak }}" class="w-full py-2 rounded-xl bg-[#0F1E38] hover:bg-[#1E3A6D] text-white font-bold text-xs transition flex items-center justify-center gap-2 shadow-sm">
              <i class="fa-solid fa-phone text-xs"></i> Kontak Kantor DUDI ({{ $penempatanAktif->dudi->kontak }})
            </a>
          @else
            <div class="text-[11px] text-slate-400 text-center py-1">Kontak DUDI belum ditambahkan</div>
          @endif
        </div>
      </div>

    </div>
    </div>
    <aside class="space-y-4 lg:col-span-4">
      <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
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

        <div class="grid grid-cols-2 gap-2 text-xs">
          <div class="col-span-2 flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-slate-700">
            <i class="fa-solid fa-calendar-days text-sky-600" aria-hidden="true"></i>
            <span class="font-semibold">Tahun Ajaran</span>
            <span class="ml-auto font-bold">{{ $periodeAktif->tahun_ajaran ?? 'Belum ditentukan' }}</span>
          </div>
          <div class="flex min-w-0 items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-emerald-800">
            <i class="fa-solid fa-circle-check shrink-0" aria-hidden="true"></i>
            <span class="min-w-0"><span class="block text-[10px] font-semibold text-emerald-700">Tingkat presensi</span><strong class="block text-sm">{{ $attendanceRate }}%</strong></span>
          </div>
          <div class="flex min-w-0 items-center gap-2 rounded-xl border border-sky-200 bg-sky-50 px-3 py-2 text-sky-800">
            <i class="fa-solid fa-book shrink-0" aria-hidden="true"></i>
            <span class="min-w-0"><span class="block text-[10px] font-semibold text-sky-700">Logbook disetujui</span><strong class="block text-sm">{{ $approvedLogbooks }}</strong></span>
          </div>
        </div>

        @if ($todayLogbook)
          <div class="flex items-start gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] leading-relaxed text-emerald-800">
            <i class="fa-solid fa-circle-check mt-0.5 shrink-0" aria-hidden="true"></i>
            <span>Logbook hari ini: <strong>{{ $todayLogbook->is_draft ? 'Draf disimpan' : ($todayLogbook->status === 'Disetujui' ? 'Disetujui pembimbing' : 'Menunggu pengesahan') }}</strong></span>
          </div>
        @else
          <div class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] leading-relaxed text-amber-800">
            <i class="fa-solid fa-clock mt-0.5 shrink-0" aria-hidden="true"></i>
            <span>Anda belum mengisi logbook aktivitas hari ini.</span>
          </div>
        @endif

        @if ($todayCheckin)
          <div class="space-y-1 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs">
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
            <span>{{ $todayLogbook ? 'Lihat Logbook Hari Ini' : 'Isi Logbook Hari Ini' }}</span>
          </a>
          <a href="{{ route('siswa.checkin') }}#riwayat-presensi" class="text-slate-600 hover:underline">
            Riwayat Presensi &rsaquo;
          </a>
        </div>
      </div>

    <div class="space-y-4">
      
      <!-- Kartu Ringkasan Penempatan -->
      <div class="flex h-full flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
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
            <span class="font-medium text-slate-600 leading-relaxed">{{ $penempatanAktif?->dudi?->alamat ?? 'Belum tersedia' }}</span>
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
      </div>

    </div>
    </aside>
  </div>
</div>
@endsection
