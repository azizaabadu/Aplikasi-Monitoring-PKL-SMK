@extends('layouts.guru')

@section('title', 'Presensi & Kunjungan Monitoring - PKL.ID')

@section('content')
<div class="space-y-6">
  <header class="flex flex-wrap items-end justify-between gap-3">
    <div>
      <h1 class="text-xl font-black text-slate-900">Presensi &amp; Kunjungan Monitoring</h1>
      <p class="mt-1 text-xs text-slate-500">Pantau check-in siswa dan simpan catatan kunjungan ke mitra DUDI.</p>
    </div>
    <p class="text-xs font-semibold text-slate-500">{{ now()->translatedFormat('l, d F Y') }}</p>
  </header>

  @if (session('status'))
    <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
      <p class="font-bold">Catatan kunjungan belum tersimpan.</p>
      <ul class="mt-2 list-inside list-disc space-y-1 text-xs">
        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
      </ul>
    </div>
  @endif

  <div class="grid gap-6 lg:grid-cols-3">
    <section aria-labelledby="checkin-hari-ini" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
      <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 p-4">
        <h2 id="checkin-hari-ini" class="text-sm font-black text-slate-900">Log Check-in Hari Ini</h2>
        <span class="text-[11px] font-semibold text-slate-500">Data siswa bimbingan Anda</span>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="border-b border-slate-100 bg-slate-50 text-[10px] font-bold uppercase text-slate-500">
            <tr><th class="px-4 py-3">Siswa &amp; Mitra</th><th class="px-4 py-3">Kehadiran</th><th class="px-4 py-3">Ketepatan jam</th><th class="px-4 py-3">Kondisi</th><th class="px-4 py-3">Catatan</th></tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-slate-700">
            @forelse ($presensiSiswas as $siswa)
              @php($absensiHariIni = $siswa->absensis->first())
              <tr>
                  <td class="px-4 py-3"><p class="font-bold text-slate-900">{{ $siswa->nama }}</p><p class="mt-0.5 text-[10px] text-slate-500">{{ $siswa->penempatans->first()?->dudi?->nama_dudi ?? 'Mitra belum ditetapkan' }}</p></td>
                <td class="px-4 py-3">
                  @if ($absensiHariIni)
                    <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $absensiHariIni->status === 'Hadir' ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">{{ $absensiHariIni->status }}</span>
                  @else
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600">Belum check-in</span>
                  @endif
                </td>
 fitur-ui-siswa
                <td class="px-4 py-3">{{ $absensiHariIni?->kondisi ? ucfirst(str_replace('_', ' ', $absensiHariIni->kondisi)) : '—' }}</td>
                <td class="max-w-56 px-4 py-3 text-slate-600">
                  @if ($absensiHariIni?->foto_selifie)
                    <a href="{{ route('guru.presensi.foto', $absensiHariIni) }}" target="_blank" rel="noopener noreferrer" class="mb-1 inline-flex items-center gap-1 text-[10px] font-bold text-sky-700 hover:underline">
                      <i class="fa-solid fa-image" aria-hidden="true"></i>Lihat foto
                    </a>
                  @endif
                  <span class="block">{{ $absensiHariIni?->catatan ?? '—' }}</span>
                </td>

                <td class="px-4 py-3">
                  @if ($absensiHariIni)
                    @include('shared.partials.attendance-timeliness', ['attendance' => $absensiHariIni, 'placements' => $siswa->penempatans])
                  @else
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600">Belum check-in</span>
                  @endif
                </td>
                <td class="px-4 py-3">@if ($absensiHariIni) @include('shared.partials.attendance-condition', ['attendance' => $absensiHariIni]) @else — @endif</td>
                <td class="max-w-56 px-4 py-3 text-slate-600">{{ $absensiHariIni?->catatan ?? '—' }}</td>
 main
              </tr>
            @empty
              <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada siswa bimbingan yang terhubung.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if ($presensiSiswas->hasPages())
        <div class="border-t border-slate-100 p-4">{{ $presensiSiswas->links('shared.partials.numbered-pagination') }}</div>
      @endif
    </section>

    <section aria-labelledby="form-kunjungan" class="h-fit space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
      <div class="border-b border-slate-100 pb-3">
        <h2 id="form-kunjungan" class="text-sm font-black text-slate-900">Form Kunjungan Monitoring</h2>
        <p class="mt-1 text-[11px] text-slate-500">Catatan tersimpan sebagai riwayat kunjungan guru.</p>
      </div>
      <form action="{{ route('guru.presensi.store') }}" method="POST" class="space-y-3 text-xs">
        @csrf
        <div>
          <label for="siswa_id" class="mb-1 block font-bold text-slate-700">Pilih Siswa Bimbingan</label>
          <select id="siswa_id" name="siswa_id" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
            <option value="">Pilih siswa</option>
            @foreach ($siswas as $siswa)
                <option value="{{ $siswa->id }}" @selected(old('siswa_id') == $siswa->id)>{{ $siswa->nama }} · {{ $siswa->penempatans->first()?->dudi?->nama_dudi ?? 'Mitra belum ditetapkan' }}</option>
            @endforeach
          </select>
        </div>
        <div><label for="tanggal" class="mb-1 block font-bold text-slate-700">Tanggal Kunjungan</label><input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5"></div>
        <div><label for="kondisi_siswa" class="mb-1 block font-bold text-slate-700">Kondisi Siswa di Lapangan</label><textarea id="kondisi_siswa" name="kondisi_siswa" rows="3" required minlength="5" maxlength="3000" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5" placeholder="Catat perkembangan dan hal yang perlu dibina.">{{ old('kondisi_siswa') }}</textarea></div>
        <div><label for="kondisi_tempat" class="mb-1 block font-bold text-slate-700">Kondisi Tempat Kerja / DUDI</label><textarea id="kondisi_tempat" name="kondisi_tempat" rows="3" required minlength="5" maxlength="3000" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5" placeholder="Catat kondisi fasilitas dan pembimbing di tempat kerja.">{{ old('kondisi_tempat') }}</textarea></div>
        <div><label for="tindak_lanjut" class="mb-1 block font-bold text-slate-700">Rencana Tindak Lanjut</label><textarea id="tindak_lanjut" name="tindak_lanjut" rows="3" required minlength="5" maxlength="3000" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5" placeholder="Tuliskan langkah pembinaan yang disepakati.">{{ old('tindak_lanjut') }}</textarea></div>
        <label class="flex items-start gap-2 rounded-xl border border-amber-100 bg-amber-50 p-3">
          <input type="checkbox" name="internal" value="1" @checked(old('internal')) class="mt-0.5 rounded text-indigo-600">
          <span class="text-[11px] leading-relaxed text-amber-900"><strong>Catatan internal</strong><br>Catatan ini hanya ditampilkan pada akun guru pembimbing.</span>
        </label>
        <button type="submit" class="w-full rounded-xl bg-indigo-600 px-4 py-3 font-bold text-white transition hover:bg-indigo-700">Simpan Catatan Kunjungan</button>
      </form>
    </section>
  </div>

  <section aria-labelledby="riwayat-kunjungan" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <div><h2 id="riwayat-kunjungan" class="text-sm font-black text-slate-900">Riwayat Kunjungan Monitoring</h2><p class="mt-1 text-xs text-slate-500">Catatan kunjungan yang tersimpan pada akun Anda.</p></div>
    <div class="space-y-3">
      @forelse ($kunjungans as $kunjungan)
        <article class="rounded-xl border border-slate-200 p-4">
          <div class="flex flex-wrap items-start justify-between gap-2">
            <div><h3 class="text-sm font-bold text-slate-900">{{ $kunjungan->siswa?->nama ?? 'Siswa' }} · {{ $kunjungan->dudi?->nama_dudi ?? 'Mitra belum ditetapkan' }}</h3><p class="mt-1 text-xs text-slate-500">Kunjungan {{ $kunjungan->tanggal->translatedFormat('d F Y') }}</p></div>
            @if ($kunjungan->internal)<span class="rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold text-amber-900">Internal guru</span>@endif
          </div>
          <dl class="mt-4 grid gap-3 text-xs md:grid-cols-3">
            <div><dt class="font-bold text-slate-500">Kondisi siswa</dt><dd class="mt-1 whitespace-pre-line leading-relaxed text-slate-700">{{ $kunjungan->kondisi_siswa }}</dd></div>
            <div><dt class="font-bold text-slate-500">Kondisi tempat kerja</dt><dd class="mt-1 whitespace-pre-line leading-relaxed text-slate-700">{{ $kunjungan->kondisi_tempat }}</dd></div>
            <div><dt class="font-bold text-slate-500">Tindak lanjut</dt><dd class="mt-1 whitespace-pre-line leading-relaxed text-slate-700">{{ $kunjungan->tindak_lanjut }}</dd></div>
          </dl>
        </article>
      @empty
        <p class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500">Belum ada catatan kunjungan. Setelah disimpan, riwayat kunjungan akan tampil di sini.</p>
      @endforelse
    </div>
    @if ($kunjungans->hasPages())<div>{{ $kunjungans->links('shared.partials.numbered-pagination') }}</div>@endif
  </section>
</div>
@endsection
