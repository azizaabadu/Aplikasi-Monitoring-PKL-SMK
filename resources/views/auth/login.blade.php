<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - PKL.ID</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-100 px-4 py-10 text-slate-900">
    <main class="mx-auto w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <header class="mb-6">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-sky-800">PKL.ID</p>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight">Masuk</h1>
            <p class="mt-1 text-sm text-slate-600">Masukkan role dan data akun Anda.</p>
        </header>

        @if (session('error'))
            <div role="alert" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">Role, username, atau password salah</div>
        @endif
        @if (session('status'))
            <div role="status" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        <nav class="mb-5 flex gap-5 border-b border-slate-200" aria-label="Autentikasi">
            <span class="border-b-2 border-sky-800 px-1 pb-2 text-sm font-bold text-sky-900" aria-current="page">Masuk</span>
            @if ($canRegisterAdmin)
                <template id="admin-registration-tab-template">
                    <a id="admin-registration-tab" href="{{ route('register') }}" class="border-b-2 border-transparent px-1 pb-2 text-sm font-semibold text-slate-600 hover:border-sky-700 hover:text-sky-900">Daftar</a>
                </template>
                <span id="admin-registration-tab-slot"></span>
            @endif
        </nav>

        <form action="{{ route('login.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="peran" class="mb-1.5 block text-sm font-semibold text-slate-700">Role</label>
                <select id="peran" name="peran" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    @foreach ($roles as $role => $label)
                        <option value="{{ $role }}" @selected(old('peran', 'siswa') === $role)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="username" class="mb-1.5 block text-sm font-semibold text-slate-700">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" maxlength="255" autocomplete="username" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-100">
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-sm font-semibold text-slate-700">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-100">
            </div>

            <button type="submit" class="w-full rounded-lg bg-[#13294B] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#1E3F73] focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2">Masuk</button>
        </form>
    </main>

    @if ($canRegisterAdmin)
        <script>
            const roleSelect = document.getElementById('peran');
            const tabSlot = document.getElementById('admin-registration-tab-slot');
            const tabTemplate = document.getElementById('admin-registration-tab-template');

            function updateAdminRegistrationTab() {
                const isAdmin = roleSelect.value === 'admin';
                const tab = document.getElementById('admin-registration-tab');

                if (isAdmin && !tab) {
                    tabSlot.replaceChildren(tabTemplate.content.cloneNode(true));
                } else if (!isAdmin && tab) {
                    tab.remove();
                }
            }

            roleSelect.addEventListener('change', updateAdminRegistrationTab);
            updateAdminRegistrationTab();
        </script>
    @endif
</body>
</html>
