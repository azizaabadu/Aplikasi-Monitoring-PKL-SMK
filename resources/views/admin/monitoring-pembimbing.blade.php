@extends('layouts.admin')

@section('title', 'Monitoring Guru Pembimbing & Kunjungan - Portal PKL.ID')

@section('content')
  <div class="space-y-5">
    <header>
      <p class="text-xs font-semibold text-slate-500">Admin / Monitoring &amp; Pembimbingan</p>
      <h1 id="page-title" class="mt-1 text-2xl font-black text-slate-900">Monitoring Guru Pembimbing</h1>
      <p class="mt-1 text-sm text-slate-600">Pantau beban bimbingan, presensi siswa, dan kunjungan pembinaan{{ $periodeAktif ? ' untuk periode '.$periodeAktif->tahun_ajaran : '' }}.</p>
    </header>

    <section class="grid grid-cols-2 gap-3 xl:grid-cols-4" aria-label="Ringkasan monitoring">
      @foreach ([['Guru pembimbing', $gurus->count(), 'fa-chalkboard-user'], ['Siswa aktif', $siswaAktifCount, 'fa-user-graduate'], ['Belum check-in hari kerja', $siswaBelumCheckin, 'fa-clock'], ['Siswa dengan kendala hari ini', $siswaAdaKendala, 'fa-triangle-exclamation']] as [$label, $value, $icon])
        <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4">
          <div class="flex items-start justify-between gap-2"><p class="text-[10px] font-semibold leading-4 text-slate-500 sm:text-xs">{{ $label }}</p><i class="fa-solid {{ $icon }} shrink-0 text-xs text-sky-700 sm:text-sm" aria-hidden="true"></i></div>
          <p class="mt-2 text-2xl font-black text-slate-900">{{ $value }}</p>
        </article>
      @endforeach
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-extrabold text-slate-900">Guru dan siswa bimbingan</h2><p class="mt-1 text-xs text-slate-500">Buka nama guru untuk melihat jumlah siswa aktif dan status akunnya.</p></div>
      <div class="divide-y divide-slate-100">
        @forelse ($gurus as $guru)
          <details class="group px-5 py-4" @if ($loop->first) open @endif>
            <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-600">
              <span><strong class="text-sm text-slate-900">{{ $guru->nama }}</strong><span class="ml-2 text-xs text-slate-500">{{ $guru->user?->username ?? 'Akun belum terhubung' }}</span></span>
              <span class="flex items-center gap-3"><span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-bold text-sky-800">{{ $guru->siswas_bimbingan_count }} siswa aktif</span><span class="text-xs text-slate-500">{{ $guru->user?->aktif ? 'Akun aktif' : 'Akun nonaktif' }}</span></span>
            </summary>
            <div class="mt-4 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">
              <p>NIP: {{ $guru->nip ?: 'Belum diisi' }} · Kontak: {{ $guru->kontak ?: 'Belum diisi' }}</p>
              <p class="mt-1">Jumlah siswa bimbingan pada periode aktif: <strong class="text-slate-900">{{ $guru->siswas_bimbingan_count }}</strong></p>
            </div>
          </details>
        @empty
          <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada data guru pembimbing.</p>
        @endforelse
      </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4"><div><h2 class="font-extrabold text-slate-900">Riwayat kunjungan monitoring</h2><p class="mt-1 text-xs text-slate-500">Catatan pembinaan lapangan dari guru pembimbing.</p></div><span class="text-xs font-semibold text-slate-500">{{ $kunjunganCount }} kunjungan</span></div>
      <div class="divide-y divide-slate-100">
        @forelse ($kunjungans as $kunjungan)
          <article class="grid gap-3 px-5 py-4 md:grid-cols-[150px_1fr_1fr]">
            <div><p class="text-sm font-bold text-slate-900">{{ $kunjungan->tanggal?->format('d M Y') }}</p><p class="text-xs text-slate-500">{{ $kunjungan->guru?->nama ?? 'Guru' }}</p></div>
            <div><p class="text-sm font-semibold text-slate-800">{{ $kunjungan->siswa?->nama ?? 'Siswa' }}</p><p class="text-xs text-slate-500">{{ $kunjungan->dudi?->nama_dudi ?? 'Mitra belum tercatat' }} · {{ $kunjungan->siswa?->kelas }} {{ $kunjungan->siswa?->jurusan }}</p><p class="mt-2 text-xs text-slate-600">{{ $kunjungan->kondisi_siswa ?: 'Kondisi siswa belum dicatat' }}</p></div>
            <div><p class="text-xs text-slate-600">{{ $kunjungan->kondisi_tempat ?: 'Kondisi tempat belum dicatat' }}</p><p class="mt-2 text-xs font-semibold text-sky-800">Tindak lanjut: {{ $kunjungan->tindak_lanjut ?: 'Belum ada tindak lanjut' }}</p></div>
          </article>
        @empty
          <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada catatan kunjungan untuk periode ini.</p>
        @endforelse
      </div>
      <div class="border-t border-slate-100 px-5 py-3">{{ $kunjungans->links() }}</div>
    </section>
  </div>
@endsection
