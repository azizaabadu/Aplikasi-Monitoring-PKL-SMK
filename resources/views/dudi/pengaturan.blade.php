@extends('layouts.dudi')

@section('title', 'Pengaturan DUDI - PKL.ID')

@section('content')
    <div class="mx-auto max-w-5xl space-y-5">
        <div><p class="text-xs font-semibold text-slate-500">DUDI <span class="px-1">/</span> Pengaturan</p><h1 class="mt-1 text-2xl font-black text-slate-900">Pengaturan Akun</h1><p class="mt-1 text-sm text-slate-500">Ubah nama akun dan kata sandi. Perubahan profil perusahaan dikelola admin sekolah pembuat.</p></div>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-5 flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-700"><i class="fa-solid fa-building-user" aria-hidden="true"></i></span><div><h2 class="text-sm font-black text-slate-900">Profil perusahaan</h2><p class="text-xs text-slate-500">Hubungi admin sekolah pembuat untuk memperbarui informasi perusahaan.</p></div></div>
            <dl class="mb-5 grid gap-3 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-2">
                <div><dt class="text-xs font-semibold text-slate-500">Nama perusahaan</dt><dd class="mt-1 font-semibold text-slate-800">{{ $dudi->nama_dudi }}</dd></div>
                <div><dt class="text-xs font-semibold text-slate-500">Bidang usaha</dt><dd class="mt-1 text-slate-800">{{ $dudi->bidang_usaha ?: 'Belum diisi' }}</dd></div>
                <div><dt class="text-xs font-semibold text-slate-500">Alamat</dt><dd class="mt-1 text-slate-800">{{ $dudi->alamat }}</dd></div>
                <div><dt class="text-xs font-semibold text-slate-500">Kontak</dt><dd class="mt-1 text-slate-800">{{ $dudi->kontak ?: 'Belum diisi' }}</dd></div>
            </dl>
            <form method="POST" action="{{ route('dudi.pengaturan.update') }}" data-disable-on-submit class="grid gap-4 sm:grid-cols-2">
                @csrf @method('PUT')
                <div><label for="name" class="mb-1.5 block text-xs font-bold text-slate-700">Nama pembimbing</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></div>
                <div class="sm:col-span-2"><button type="submit" class="rounded-xl bg-[#0F1E38] px-4 py-2.5 text-xs font-extrabold text-white hover:bg-sky-800">Simpan nama akun</button></div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-5">
                <h2 class="text-sm font-black text-slate-900">Riwayat perubahan profil</h2>
                <p class="mt-1 text-xs text-slate-500">Catatan perubahan menyimpan siapa yang mengubah profil mitra dan kapan.</p>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($profileHistories as $history)
                    @php
                        $fieldLabels = [
                            'nama_pembimbing' => 'Nama pembimbing',
                            'nama_dudi' => 'Nama mitra',
                            'alamat' => 'Alamat',
                            'pimpinan' => 'Pimpinan',
                            'kontak' => 'Kontak',
                        ];
                    @endphp
                    <article class="py-3 first:pt-0 last:pb-0">
                        <div class="flex flex-wrap justify-between gap-2 text-xs">
                            <p class="font-bold text-slate-800">{{ $history->user?->name ?? 'Akun dihapus' }}</p>
                            <time class="text-slate-500">{{ $history->created_at->translatedFormat('d M Y, H:i') }}</time>
                        </div>
                        <ul class="mt-2 space-y-1 text-[11px] text-slate-600">
                            @foreach ($history->changes as $field => $change)
                                <li><strong>{{ $fieldLabels[$field] ?? $field }}:</strong> {{ $change['before'] ?? '—' }} <span class="px-1">→</span> {{ $change['after'] ?? '—' }}</li>
                            @endforeach
                        </ul>
                    </article>
                @empty
                    <p class="py-3 text-xs text-slate-500">Belum ada perubahan profil yang tercatat.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $profileHistories->links() }}</div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-5 flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span><div><h2 class="text-sm font-black text-slate-900">Keamanan akun</h2><p class="text-xs text-slate-500">Gunakan kata sandi yang kuat dan tidak dibagikan.</p></div></div>
            <form method="POST" action="{{ route('dudi.pengaturan.password') }}" data-disable-on-submit class="grid gap-4 sm:grid-cols-2">
                @csrf @method('PUT')
                <div class="sm:col-span-2"><label for="current_password" class="mb-1.5 block text-xs font-bold text-slate-700">Kata sandi saat ini</label><input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm sm:max-w-md"></div>
                <div><label for="password" class="mb-1.5 block text-xs font-bold text-slate-700">Kata sandi baru</label><input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></div>
                <div><label for="password_confirmation" class="mb-1.5 block text-xs font-bold text-slate-700">Konfirmasi kata sandi baru</label><input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm"></div>
                <div class="sm:col-span-2"><button type="submit" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold text-slate-800 hover:bg-slate-50">Perbarui kata sandi</button></div>
            </form>
        </section>
    </div>
@endsection
