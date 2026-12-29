@extends('layouts.admin')

@section('title', 'Akun Pengguna - PKL.ID')

@section('content')
    <div class="space-y-5">
        <div>
            <p class="text-xs font-semibold text-slate-500">Admin <span class="px-1">/</span> Akun Pembimbing DUDI</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Akun Pengguna</h1>
            <p class="mt-1 text-sm text-slate-500">Daftar akun dikelompokkan menurut peran. Pengelolaan status dan profil tersedia di Manajemen Akun.</p>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Akun menurut peran">
            @foreach ($roles as $role => $label)
                @php($roleAccounts = $accountsByRole->get($role, collect()))
                <details class="group border-b border-slate-100 last:border-b-0">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-600">
                        <span class="flex items-center gap-3"><i class="fa-solid fa-chevron-right text-xs text-slate-400 transition group-open:rotate-90" aria-hidden="true"></i><span class="font-bold text-slate-900">{{ $label }}</span></span>
                        <span class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-bold text-sky-800">{{ $roleAccounts->count() }} akun</span>
                    </summary>
                    <div class="divide-y divide-slate-100 border-t border-slate-100 bg-slate-50/60 px-5 sm:pl-11">
                        @forelse ($roleAccounts as $account)
                            <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                                <div><p class="text-sm font-semibold text-slate-900">{{ $account->name }}</p><p class="mt-0.5 text-xs text-slate-500">{{ '@'.$account->username }}@if($account->dudiProfiles->isNotEmpty()) · {{ $account->dudiProfiles->pluck('nama_dudi')->join(', ') }}@endif</p></div>
                                <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $account->aktif ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $account->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                            </div>
                        @empty
                            <p class="py-4 text-xs text-slate-500">Belum ada akun untuk peran ini.</p>
                        @endforelse
                    </div>
                </details>
            @endforeach
        </section>

    </div>
@endsection
