@extends('layouts.admin')

@section('title', 'Akun Pembimbing DUDI - PKL.ID')

@section('content')
    <div class="space-y-5">
        <div>
            <p class="text-xs font-semibold text-slate-500">Admin <span class="px-1">/</span> Manajemen Akun DUDI</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Akun Pembimbing DUDI</h1>
            <p class="mt-1 text-sm text-slate-500">Hubungkan satu atau beberapa akun pembimbing ke mitra yang sesuai.</p>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="space-y-4">
            @forelse ($dudis as $dudi)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900">{{ $dudi->nama_dudi }}</h2>
                            <p class="mt-1 text-xs text-slate-500">{{ $dudi->alamat }}</p>
                        </div>
                        <span class="rounded-full px-3 py-1 text-[10px] font-bold {{ $dudi->aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $dudi->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>

                    <div class="mt-4 divide-y divide-slate-100">
                        @forelse ($dudi->users as $user)
                            <div class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0">
                                <div>
                                    <p class="text-xs font-bold text-slate-800">{{ $user->name }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $user->email }}</p>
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

                    <form method="POST" action="{{ route('admin.dudi-accounts.attach', $dudi) }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-4" data-disable-on-submit>
                        @csrf
                        <div class="min-w-64 flex-1">
                            <label for="user-{{ $dudi->id }}" class="mb-1 block text-[11px] font-bold text-slate-700">Tambah akun pembimbing</label>
                            <select id="user-{{ $dudi->id }}" name="user_id" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                                <option value="">Pilih akun yang belum terhubung</option>
                                @foreach ($availableUsers as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }} · {{ $user->email }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" @disabled($availableUsers->isEmpty()) class="rounded-lg bg-[#13294B] px-4 py-2.5 text-xs font-extrabold text-white hover:bg-sky-800 disabled:cursor-not-allowed disabled:opacity-50">Hubungkan akun</button>
                    </form>
                    @if ($availableUsers->isEmpty())
                        <p class="mt-2 text-[11px] text-slate-500">Tidak ada akun Pembimbing DUDI aktif yang belum terhubung.</p>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center text-sm text-slate-500">Belum ada data mitra DUDI.</div>
            @endforelse
        </section>

        <div>{{ $dudis->links() }}</div>
    </div>
@endsection
