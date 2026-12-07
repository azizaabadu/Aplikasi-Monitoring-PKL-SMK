<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Admin - PKL.ID</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 px-4 py-10 text-slate-900">
    <main class="mx-auto w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <header class="mb-6">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-sky-800">PKL.ID</p>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight">Daftar Admin</h1>
            <p class="mt-1 text-sm text-slate-600">Registrasi ini hanya untuk membuat akun admin pertama.</p>
        </header>

        @if ($errors->any())
            <div role="alert" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-inside list-disc space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form action="{{ route('register.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="name" class="mb-1.5 block text-sm font-semibold text-slate-700">Nama</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="255" autocomplete="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-100">
            </div>
            <div>
                <label for="username" class="mb-1.5 block text-sm font-semibold text-slate-700">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" maxlength="100" autocomplete="username" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-100">
            </div>
            <div>
                <label for="password" class="mb-1.5 block text-sm font-semibold text-slate-700">Password</label>
                <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-100">
            </div>
            <div>
                <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold text-slate-700">Konfirmasi password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-100">
            </div>
            <div>
                <label for="registration_code" class="mb-1.5 block text-sm font-semibold text-slate-700">Kode registrasi</label>
                <input id="registration_code" name="registration_code" type="password" autocomplete="off" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('registration_code')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="w-full rounded-lg bg-[#13294B] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#1E3F73]">Buat Akun Admin</button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600"><a href="{{ route('login') }}" class="font-semibold text-sky-800 hover:underline">Kembali ke Masuk</a></p>
    </main>
</body>
</html>
