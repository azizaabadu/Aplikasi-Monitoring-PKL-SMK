@extends('layouts.admin')

@section('title', 'Manajemen Akun - PKL.ID')

@section('content')
    @php
        $credentialsData = $credentials ?? null;
        $roleLabels = $roles ?? \App\Models\User::ROLES;
    @endphp

    <div class="space-y-5">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-slate-500">Admin / Manajemen Akun</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Manajemen Akun</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola akun seluruh peran dan informasi profilnya.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.accounts.import') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 shadow-sm transition hover:border-sky-200 hover:bg-sky-50 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2"><i class="fa-solid fa-file-arrow-up text-sky-700" aria-hidden="true"></i>Impor Massal</a>
                <a href="{{ route('admin.accounts.create') }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#13294B] px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-[#1E3F73] focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2"><i class="fa-solid fa-user-plus" aria-hidden="true"></i>Tambah Akun</a>
            </div>
        </header>

        @if (session('status'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
        @endif

        @if ($credentialsData)
            <section class="rounded-xl border border-amber-200 bg-amber-50 p-5" aria-labelledby="credentials-title">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="credentials-title" class="text-sm font-bold text-amber-950">Kredensial akun — salin sekarang</h2>
                        <p class="mt-1 text-xs text-amber-900">Password hanya ditampilkan pada halaman ini. Simpan dan berikan kepada pemilik akun.</p>
                    </div>
                    <button type="button" id="copyCredentials" class="rounded-lg border border-amber-300 bg-white px-3 py-2 text-xs font-bold text-amber-950 hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-700 focus:ring-offset-2">Salin kredensial</button>
                </div>
                <dl id="credentialsValues" class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-xs font-semibold text-amber-800">Nama</dt><dd class="mt-1 font-semibold text-slate-900">{{ $credentialsData['name'] ?? '-' }}</dd></div>
                    <div><dt class="text-xs font-semibold text-amber-800">Role</dt><dd class="mt-1 font-semibold text-slate-900">{{ $credentialsData['role'] ?? '-' }}</dd></div>
                    <div><dt class="text-xs font-semibold text-amber-800">Username</dt><dd id="credentialUsername" class="mt-1 font-mono font-semibold text-slate-900">{{ $credentialsData['username'] ?? '-' }}</dd></div>
                    <div><dt class="text-xs font-semibold text-amber-800">Password</dt><dd id="credentialPassword" class="mt-1 break-all font-mono font-semibold text-slate-900">{{ $credentialsData['password'] ?? '-' }}</dd></div>
                </dl>
            </section>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-label="Filter akun">
            <form method="GET" action="{{ route('admin.accounts.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_210px_180px_auto_auto]">
                <label class="relative block sm:col-span-2 xl:col-span-1" for="accountSearch"><span class="sr-only">Cari nama atau username</span><i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                <input id="accountSearch" name="q" value="{{ $filters['q'] ?? '' }}" type="search" maxlength="100" placeholder="Cari nama atau username" class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-3 text-sm text-slate-900 transition placeholder:text-slate-400 focus:border-sky-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100"></label>
                <label class="sr-only" for="accountRole">Filter peran</label>
                <select id="accountRole" name="peran" aria-label="Filter peran" class="min-h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 transition focus:border-sky-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                    <option value="">Semua peran</option>
                    @foreach ($roleLabels as $role => $label)
                        <option value="{{ $role }}" @selected(($filters['peran'] ?? '') === $role)>{{ $label }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="accountStatus">Filter status</label>
                <select id="accountStatus" name="status" aria-label="Filter status" class="min-h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 transition focus:border-sky-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected(($filters['status'] ?? '') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(($filters['status'] ?? '') === 'nonaktif')>Nonaktif</option>
                </select>
                <button type="submit" class="min-h-11 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-sky-800 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">Cari</button>
                <a href="{{ route('admin.accounts.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-center text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">Reset</a>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                <div><h2 class="font-extrabold text-slate-900">Daftar pengguna per peran</h2><p class="mt-1 text-xs text-slate-500">Klik peran untuk membuka akun. Maksimal lima akun per halaman.</p></div>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="rounded-full bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-800">{{ $totalAccounts }} akun sesuai filter</span>
                    @if (count($filters) > 0)
                        <a href="{{ route('admin.accounts.index') }}" class="text-sm font-semibold text-sky-700 underline decoration-sky-300 underline-offset-4 hover:text-sky-900">Hapus semua filter</a>
                    @endif
                </div>
            </div>
            @foreach ($accountsByRole as $role => $accounts)
            <details class="group border-b border-slate-100 last:border-0" @if (($filters['peran'] ?? null) === $role || (($filters['peran'] ?? null) === null && $loop->first)) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-600">
                    <span class="flex items-center gap-3"><i class="fa-solid fa-chevron-right text-xs text-slate-400 transition group-open:rotate-90" aria-hidden="true"></i><span class="font-bold text-slate-900">{{ $roleLabels[$role] ?? $role }}</span></span>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">{{ $accountCountsByRole->get($role, 0) }} akun</span>
                </summary>
                <div class="border-t border-slate-100 bg-slate-50/50">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/90 text-left text-[11px] font-extrabold uppercase tracking-[0.08em] text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3">Nama</th>
                            <th scope="col" class="px-5 py-3">Username</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3">Dibuat pada</th>
                            <th scope="col" class="w-48 px-5 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($accounts as $account)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-sky-100 to-blue-50 text-sm font-extrabold text-sky-800">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($account->name, 0, 1)) }}</span><p class="font-bold text-slate-900">{{ $account->name }}</p></div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 font-mono text-xs text-slate-700">{{ $account->username }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $account->aktif ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $account->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-xs text-slate-600">{{ $account->created_at?->format('d M Y H:i') ?? '—' }}</td>
                                <td class="px-5 py-4">
                                    <div class="grid grid-cols-[repeat(3,2.5rem)] justify-end gap-2">
                                        <a href="{{ route('admin.accounts.edit', $account) }}" aria-label="Edit akun {{ $account->name }}" title="Edit akun" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition hover:border-sky-200 hover:bg-sky-50 hover:text-sky-800 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-1"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></a>
                                        <form method="POST" action="{{ route('admin.accounts.reset-password', $account) }}" data-confirm="Reset password akun ini?">
                                            @csrf
                                            <button type="submit" aria-label="Reset password {{ $account->name }}" title="Reset password" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition hover:border-amber-200 hover:bg-amber-50 hover:text-amber-800 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-1"><i class="fa-solid fa-key" aria-hidden="true"></i></button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.accounts.status', $account) }}" data-confirm="{{ $account->aktif ? 'Nonaktifkan' : 'Aktifkan' }} akun ini?">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="aktif" value="{{ $account->aktif ? 0 : 1 }}">
                                            <button type="submit" aria-label="{{ $account->aktif ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $account->name }}" title="{{ $account->aktif ? 'Nonaktifkan akun' : 'Aktifkan akun' }}" class="inline-flex h-10 w-10 items-center justify-center rounded-xl transition focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-1 {{ $account->aktif ? 'border border-rose-200 text-rose-700 hover:bg-rose-50' : 'border border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}"><i class="fa-solid {{ $account->aktif ? 'fa-user-slash' : 'fa-user-check' }}" aria-hidden="true"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">
                                @if (count($filters) > 0)
                                    <span>Filter saat ini tidak menemukan akun pada peran ini.</span>
                                    <a href="{{ route('admin.accounts.index') }}" class="ml-1 font-semibold text-sky-700 underline underline-offset-4 hover:text-sky-900">Tampilkan semua akun</a>
                                @else
                                    Belum ada akun untuk peran ini.
                                @endif
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
                @if ($accounts->hasPages())<div class="border-t border-slate-100 bg-white px-5 py-3">{{ $accounts->links() }}</div>@endif
                </div>
            </details>
            @endforeach
        </section>
    </div>

    <script>
        (() => {
            document.querySelectorAll('form[data-confirm]').forEach((form) => {
                form.addEventListener('submit', (event) => {
                    const message = form.dataset.confirm;
                    if (message && !window.confirm(message)) {
                        event.preventDefault();
                    }
                });
            });

            const copyButton = document.getElementById('copyCredentials');
            copyButton?.addEventListener('click', async () => {
                const username = document.getElementById('credentialUsername')?.textContent?.trim() ?? '';
                const password = document.getElementById('credentialPassword')?.textContent?.trim() ?? '';
                const credentialsText = `Username: ${username}\nPassword: ${password}`;

                try {
                    if (navigator.clipboard?.writeText) {
                        await navigator.clipboard.writeText(credentialsText);
                    } else {
                        const temporaryField = document.createElement('textarea');
                        temporaryField.value = credentialsText;
                        temporaryField.setAttribute('readonly', '');
                        temporaryField.style.position = 'fixed';
                        temporaryField.style.opacity = '0';
                        document.body.append(temporaryField);
                        temporaryField.select();
                        const copied = document.execCommand('copy');
                        temporaryField.remove();

                        if (!copied) {
                            throw new Error('Clipboard tidak tersedia.');
                        }
                    }

                    copyButton.textContent = 'Berhasil disalin';
                } catch {
                    copyButton.textContent = 'Salin manual';
                    window.prompt('Salin kredensial berikut:', credentialsText);
                }
            });
        })();
    </script>
@endsection