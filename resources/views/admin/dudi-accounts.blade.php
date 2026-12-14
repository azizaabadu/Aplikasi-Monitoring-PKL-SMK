@extends('layouts.admin')

@section('title', 'Akun Pembimbing DUDI - PKL.ID')

@section('content')
    <div class="space-y-5">
        <div>
            <p class="text-xs font-semibold text-slate-500">Admin <span class="px-1">/</span> Manajemen Akun DUDI</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Akun Pembimbing DUDI</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola akun untuk DUDI yang dibuat sekolah ini dan hubungkan akun yang sudah terdaftar ke mitra.</p>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4">
                <h2 class="text-base font-extrabold text-slate-900">Buat Akun Pembimbing DUDI</h2>
                <p class="mt-1 text-xs text-slate-500">Akun akan langsung aktif dan terhubung ke mitra yang dipilih.</p>
            </div>

            @if ($availableDudis->isEmpty())
                <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Belum ada mitra DUDI aktif. Tambahkan mitra terlebih dahulu sebelum membuat akun pembimbing.</p>
            @else
                <form method="POST" action="{{ route('admin.dudi-accounts.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3" data-disable-on-submit>
                    @csrf
                    <div class="space-y-1">
                        <label for="dudi_id" class="block text-xs font-bold text-slate-700">Mitra DUDI</label>
                        <select id="dudi_id" name="dudi_id" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm">
                            <option value="">Pilih mitra</option>
                            @foreach ($availableDudis as $availableDudi)
                                <option value="{{ $availableDudi->id }}" @selected(old('dudi_id') == $availableDudi->id)>{{ $availableDudi->nama_dudi }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label for="name" class="block text-xs font-bold text-slate-700">Nama Pembimbing</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" autocomplete="name" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm" placeholder="Nama lengkap">
                    </div>
                    <div class="space-y-1">
                        <label for="username" class="block text-xs font-bold text-slate-700">Username</label>
                        <input id="username" name="username" type="text" value="{{ old('username') }}" required maxlength="255" autocomplete="username" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm" placeholder="Username untuk login">
                    </div>
                    <div class="space-y-1">
                        <label for="email" class="block text-xs font-bold text-slate-700">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm" placeholder="nama@perusahaan.com">
                    </div>
                    <div class="space-y-1">
                        <label for="password" class="block text-xs font-bold text-slate-700">Password</label>
                        <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm" placeholder="Minimal 8 karakter">
                    </div>
                    <div class="space-y-1">
                        <label for="password_confirmation" class="block text-xs font-bold text-slate-700">Konfirmasi Password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm" placeholder="Ulangi password">
                    </div>
                    <div class="flex justify-end sm:col-span-2 lg:col-span-3">
                        <button type="submit" @disabled($availableDudis->isEmpty()) class="rounded-lg bg-[#13294B] px-5 py-2.5 text-sm font-extrabold text-white transition hover:bg-sky-800 disabled:cursor-not-allowed disabled:opacity-50">Buat Akun DUDI</button>
                    </div>
                </form>
            @endif
        </section>

        <section class="space-y-4">
            @forelse ($dudis as $dudi)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">{{ $dudi->nama_dudi }}</h2>
                            <p class="mt-1 text-xs text-slate-500">{{ $dudi->alamat }}</p>
                        </div>
                        <span class="rounded-full px-3 py-1 text-[10px] font-bold {{ $dudi->aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $dudi->aktif ? 'Aktif' : 'Menunggu konfirmasi kerja sama' }}</span>
                    </div>

                    <div class="mt-4 divide-y divide-slate-100">
                        @forelse ($dudi->users as $user)
                            <div class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0">
                                <div>
                                    <p class="text-xs font-bold text-slate-800">{{ $user->name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $user->username }}</p>
                                </div>
                                <form method="POST" action="{{ route('admin.dudi-accounts.detach', [$dudi, $user]) }}" data-disable-on-submit>
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-200 px-3 py-2 text-[11px] font-bold text-rose-700 hover:bg-rose-50">Lepas akun</button>
                                </form>
                            </div>
                        @empty
                            <p class="py-3 text-xs text-amber-700">Belum ada akun pembimbing yang terhubung.</p>
                        @endforelse
                    </div>

                    @if ($availableUsers->isNotEmpty())
                        <form method="POST" action="{{ route('admin.dudi-accounts.attach', $dudi) }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-4" data-disable-on-submit>
                            @csrf
                            <div class="min-w-64 flex-1">
                                <label for="user-{{ $dudi->id }}" class="mb-1 block text-[11px] font-bold text-slate-700">Hubungkan akun yang sudah terdaftar</label>
                                <select id="user-{{ $dudi->id }}" name="user_id" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                                <option value="">Pilih akun Pembimbing DUDI aktif</option>
                                    @foreach ($availableUsers as $availableUser)
                                        <option value="{{ $availableUser->id }}">{{ $availableUser->name }} · {{ $availableUser->username }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="rounded-lg bg-[#13294B] px-4 py-2.5 text-xs font-extrabold text-white hover:bg-sky-800">Hubungkan akun</button>
                        </form>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center text-sm text-slate-500">Belum ada data mitra DUDI.</div>
            @endforelse
        </section>

        <div>{{ $dudis->links() }}</div>
    </div>
@endsection
