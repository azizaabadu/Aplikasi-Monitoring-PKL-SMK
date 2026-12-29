@extends('layouts.admin')

@section('title', 'Informasi Sekolah - PKL.ID')

@section('content')
  <div class="mx-auto w-full max-w-[1600px] space-y-5">
    <header>
      <p class="text-xs font-semibold text-slate-500">Admin / Informasi Sekolah</p>
      <h1 class="mt-1 text-2xl font-black text-slate-900">Informasi Sekolah</h1>
      <p class="mt-1 text-sm text-slate-600">Lihat data sekolah yang terhubung dengan portal PKL.ID.</p>
    </header>

    @if ($sekolah)
      <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 px-5 py-5 sm:px-6">
          <div class="flex items-center gap-4">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-xl text-sky-700">
              <i class="fa-solid fa-school" aria-hidden="true"></i>
            </span>
            <div>
              <h2 class="text-lg font-extrabold text-slate-900">{{ $sekolah->nama_sekolah }}</h2>
              <p class="mt-1 text-sm text-slate-500">Nomor Pokok Sekolah Nasional: {{ $sekolah->npsn ?: 'Belum diisi' }}</p>
            </div>
          </div>
          <span @class([
              'inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-bold',
              'bg-emerald-50 text-emerald-800' => $sekolah->aktif,
              'bg-slate-100 text-slate-600' => !$sekolah->aktif,
          ])>
            <span @class([
                'h-2 w-2 rounded-full',
                'bg-emerald-500' => $sekolah->aktif,
                'bg-slate-400' => !$sekolah->aktif,
            ])></span>
            {{ $sekolah->aktif ? 'Sekolah aktif' : 'Sekolah nonaktif' }}
          </span>
        </div>

        <dl class="grid gap-x-8 gap-y-6 bg-slate-50/70 p-5 sm:grid-cols-2 sm:p-6">
          <div>
            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Nama admin</dt>
            <dd class="mt-1.5 text-sm font-semibold text-slate-900">{{ $user->name ?: 'Belum diisi' }}</dd>
          </div>
          <div>
            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Username akun</dt>
            <dd class="mt-1.5 text-sm font-semibold text-slate-900">{{ $user->username ?: 'Belum tersedia' }}</dd>
          </div>
          <div>
            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Email akun</dt>
            <dd class="mt-1.5 text-sm text-slate-700">{{ $user->email ?: 'Belum terdaftar' }}</dd>
          </div>
          <div>
            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Status akun</dt>
            <dd class="mt-1.5 text-sm font-semibold {{ $user->aktif ? 'text-emerald-700' : 'text-rose-700' }}">{{ $user->aktif ? 'Aktif' : 'Tidak aktif' }}</dd>
          </div>
          <div>
            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Nama sekolah</dt>
            <dd class="mt-1.5 text-sm font-semibold text-slate-900">{{ $sekolah->nama_sekolah }}</dd>
          </div>
          <div>
            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">NPSN</dt>
            <dd class="mt-1.5 text-sm font-semibold text-slate-900">{{ $sekolah->npsn ?: 'Belum diisi' }}</dd>
          </div>
          <div>
            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Alamat</dt>
            <dd class="mt-1.5 text-sm leading-6 text-slate-700">{{ $sekolah->alamat ?: 'Belum diisi' }}</dd>
          </div>
          <div>
            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Kabupaten / Kota</dt>
            <dd class="mt-1.5 text-sm text-slate-700">{{ $sekolah->kabupaten_kota ?: 'Belum diisi' }}</dd>
          </div>
          <div>
            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Telepon</dt>
            <dd class="mt-1.5 text-sm text-slate-700">{{ $sekolah->telepon ?: 'Belum diisi' }}</dd>
          </div>
          <div>
            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Email</dt>
            <dd class="mt-1.5 text-sm text-slate-700">{{ $sekolah->email ?: 'Belum diisi' }}</dd>
          </div>
        </dl>
      </section>
    @else
      <div role="status" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
        Data sekolah belum terhubung ke akun admin ini.
      </div>
    @endif
  </div>
@endsection
