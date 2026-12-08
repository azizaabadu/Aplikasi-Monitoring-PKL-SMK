@extends('layouts.admin')

@section('title', 'Manajemen Akun - PKL.ID')

@section('content')
    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-slate-500">Admin / Manajemen Akun</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Manajemen Akun</h1>
                <p class="mt-1 text-sm text-slate-600">Buat akun dan atur profil pengguna PKL.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.accounts.import') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">Impor Massal</a>
                <a href="{{ route('admin.accounts.create') }}" class="inline-flex items-center justify-center rounded-lg bg-[#13294B] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#1E3F73] focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">Tambah Akun</a>
            </div>
        </header>

        @if (session('status'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
        @endif

        @if ($credentials)
            <section class="rounded-xl border border-amber-200 bg-amber-50 p-5" aria-labelledby="credentials-title">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="credentials-title" class="text-sm font-bold text-amber-950">Kredensial akun — salin sekarang</h2>
                        <p class="mt-1 text-xs text-amber-900">Password hanya ditampilkan pada halaman ini. Simpan dan berikan kepada pemilik akun.</p>
                    </div>
                    <button type="button" id="copyCredentials" class="rounded-lg border border-amber-300 bg-white px-3 py-2 text-xs font-bold text-amber-950 hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-700 focus:ring-offset-2">Salin kredensial</button>
                </div>
                <dl id="credentialsValues" class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-xs font-semibold text-amber-800">Nama</dt><dd class="mt-1 font-semibold text-slate-900">{{ $credentials['name'] }}</dd></div>
                    <div><dt class="text-xs font-semibold text-amber-800">Role</dt><dd class="mt-1 font-semibold text-slate-900">{{ $credentials['role'] }}</dd></div>
                    <div><dt class="text-xs font-semibold text-amber-800">Username</dt><dd id="credentialUsername" class="mt-1 font-mono font-semibold text-slate-900">{{ $credentials['username'] }}</dd></div>
                    <div><dt class="text-xs font-semibold text-amber-800">Password</dt><dd id="credentialPassword" class="mt-1 break-all font-mono font-semibold text-slate-900">{{ $credentials['password'] }}</dd></div>
                </dl>
            </section>
        @endif

        <section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.accounts.index') }}" class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_200px_170px_auto_auto]">
                <label class="sr-only" for="accountSearch">Cari nama atau username</label>
                <input id="accountSearch" name="q" value="{{ $filters['q'] ?? '' }}" type="search" maxlength="100" placeholder="Cari nama atau username" class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-900 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                <label class="sr-only" for="accountRole">Filter role</label>
                <select id="accountRole" name="peran" class="rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">Semua role</option>
                    @foreach ($roles as $role => $label)
                        <option value="{{ $role }}" @selected(($filters['peran'] ?? '') === $role)>{{ $label }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="accountStatus">Filter status</label>
                <select id="accountStatus" name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected(($filters['status'] ?? '') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(($filters['status'] ?? '') === 'nonaktif')>Nonaktif</option>
                </select>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-bold text-white hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">Cari</button>
                <a href="{{ route('admin.accounts.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">Reset</a>
            </form>
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3">Nama</th>
                            <th scope="col" class="px-5 py-3">Username</th>
                            <th scope="col" class="px-5 py-3">Peran</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3">Dibuat pada</th>
                            <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($users as $account)
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-900">{{ $account->name }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 font-mono text-xs text-slate-700">{{ $account->username }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-700">{{ $roles[$account->peran] ?? $account->peran }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $account->aktif ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $account->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-xs text-slate-600">{{ $account->created_at?->format('d M Y H:i') ?? '—' }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a href="{{ route('admin.accounts.edit', $account) }}" class="rounded-md border border-slate-300 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-1">Edit</a>
                                        <form method="POST" action="{{ route('admin.accounts.reset-password', $account) }}" onsubmit="return confirm('Reset password akun ini?')">
                                            @csrf
                                            <button type="submit" class="rounded-md border border-slate-300 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-1">Reset Password</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.accounts.status', $account) }}" onsubmit="return confirm('{{ $account->aktif ? 'Nonaktifkan' : 'Aktifkan' }} akun ini?')">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="aktif" value="{{ $account->aktif ? 0 : 1 }}">
                                            <button type="submit" class="rounded-md px-2.5 py-1.5 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-1 {{ $account->aktif ? 'border border-rose-200 text-rose-700 hover:bg-rose-50' : 'border border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}">{{ $account->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada akun yang sesuai dengan filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-5 py-4">{{ $users->links() }}</div>
        </section>
    </div>

    @if ($credentials)
        <script>
            document.getElementById('copyCredentials')?.addEventListener('click', async () => {
                const username = document.getElementById('credentialUsername')?.textContent?.trim() ?? '';
                const password = document.getElementById('credentialPassword')?.textContent?.trim() ?? '';
                await navigator.clipboard.writeText(`Username: ${username}\nPassword: ${password}`);
                document.getElementById('copyCredentials').textContent = 'Tersalin';
            });
        </script>
    @endif
@endsection
