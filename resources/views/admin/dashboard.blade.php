@extends('layouts.admin')

@section('title', 'Dashboard Admin - PKL.ID')

@section('content')
    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-slate-500">Admin / Beranda</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Dashboard Admin</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola akun dan akses seluruh pengguna PKL.</p>
            </div>
            <a href="{{ route('admin.accounts.create') }}" class="inline-flex items-center justify-center rounded-lg bg-[#13294B] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#1E3F73]">Tambah Akun</a>
        </header>

        <section class="grid gap-4 sm:grid-cols-3" aria-label="Ringkasan akun">
            @foreach ([['Total akun', $totalAccounts], ['Akun aktif', $activeAccounts], ['Akun nonaktif', $inactiveAccounts]] as [$label, $value])
                <article class="rounded-xl border border-slate-200 bg-white p-5">
                    <p class="text-sm font-medium text-slate-600">{{ $label }}</p>
                    <p class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900">{{ number_format($value) }}</p>
                </article>
            @endforeach
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Akun berdasarkan role</h2>
                    <p class="mt-1 text-xs text-slate-500">Jumlah akun dan status aktif pada setiap role.</p>
                </div>
                <a href="{{ route('admin.accounts.index') }}" class="text-sm font-bold text-sky-800 hover:underline">Buka Manajemen Akun</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                        <tr><th class="px-5 py-3">Role</th><th class="px-5 py-3">Total</th><th class="px-5 py-3">Aktif</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($roles as $role)
                            <tr>
                                <td class="px-5 py-3 font-semibold text-slate-800">{{ $role['label'] }}</td>
                                <td class="px-5 py-3 text-slate-700">{{ number_format($role['total']) }}</td>
                                <td class="px-5 py-3 text-slate-700">{{ number_format($role['aktif']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-bold text-slate-900">Akun terbaru</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($recentAccounts as $account)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $account->name }}</p>
                            <p class="text-xs text-slate-500">{{ $account->username }} · {{ \App\Models\User::ROLES[$account->peran] ?? $account->peran }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $account->aktif ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $account->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                @empty
                    <p class="px-5 py-6 text-sm text-slate-500">Belum ada akun.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
