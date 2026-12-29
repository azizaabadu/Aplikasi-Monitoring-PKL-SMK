@extends('layouts.admin')

@section('title', 'Mitra DUDI - PKL.ID')

@section('content')
    @php
        $credentialsData = $credentials ?? null;
        $similarList = $similarDudis ?? collect();
        $reopenRegisterDialog = $errors->hasAny([
            'nama_dudi',
            'nomor_identitas_usaha',
            'bidang_usaha',
            'alamat',
            'pimpinan',
            'kontak',
            'jurusan',
            'username',
            'kuota',
        ]);
    @endphp

    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-slate-500">Admin / Mitra DUDI</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Direktori Mitra DUDI</h1>
                <p class="mt-1 text-sm text-slate-600">Cari profil usaha, ajukan kemitraan, atau daftarkan DUDI baru untuk sekolah ini.</p>
            </div>
        </header>

        @if (session('status'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
        @endif

        @if ($credentialsData)
            <section class="rounded-xl border border-amber-200 bg-amber-50 p-5" aria-labelledby="dudi-credentials-title">
                <h2 id="dudi-credentials-title" class="font-bold text-amber-950">Kredensial akun DUDI</h2>
                <p class="mt-1 text-sm text-amber-900">Simpan sekarang. Password tidak akan ditampilkan lagi.</p>
                <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
                    <div><dt class="text-xs font-semibold text-amber-800">DUDI</dt><dd class="mt-1 font-semibold text-slate-900">{{ $credentialsData['dudi'] ?? '-' }}</dd></div>
                    <div><dt class="text-xs font-semibold text-amber-800">Username</dt><dd class="mt-1 font-mono font-semibold text-slate-900">{{ $credentialsData['username'] ?? '-' }}</dd></div>
                    <div><dt class="text-xs font-semibold text-amber-800">Password awal</dt><dd class="mt-1 break-all font-mono font-semibold text-slate-900">{{ $credentialsData['password'] ?? '-' }}</dd></div>
                </dl>
            </section>
        @endif

        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <article class="min-h-28 rounded-xl border border-slate-200 bg-white p-3 sm:p-4"><p class="min-h-8 text-[11px] font-semibold leading-4 text-slate-500 sm:text-xs">Kemitraan aktif</p><p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $totalDudiAktif }}</p></article>
            <article class="min-h-28 rounded-xl border border-slate-200 bg-white p-3 sm:p-4"><p class="min-h-8 text-[11px] font-semibold leading-4 text-slate-500 sm:text-xs">Menunggu persetujuan</p><p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $totalUsulanMitra }}</p></article>
            <article class="min-h-28 rounded-xl border border-slate-200 bg-white p-3 sm:p-4"><p class="min-h-8 text-[11px] font-semibold leading-4 text-slate-500 sm:text-xs">Kuota sekolah untuk periode ini</p><p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $totalKuota }}</p></article>
            <article class="min-h-28 rounded-xl border border-slate-200 bg-white p-3 sm:p-4"><p class="min-h-8 text-[11px] font-semibold leading-4 text-slate-500 sm:text-xs">Penempatan periode ini</p><p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $totalTerisi }} <span class="text-sm font-semibold text-slate-500">({{ number_format($persentaseTerisi, 1, ',', '.') }}%)</span></p></article>
        </section>

        @if ($similarList->isNotEmpty())
            <section class="rounded-xl border border-amber-200 bg-amber-50 p-5" aria-labelledby="similar-dudi-title">
                <h2 id="similar-dudi-title" class="font-bold text-amber-950">Periksa DUDI yang mirip</h2>
                <p class="mt-1 text-sm text-amber-900">Pilih profil yang sudah terdaftar untuk mengajukan kemitraan, atau ubah data DUDI baru.</p>
                <div class="mt-4 space-y-3">
                    @foreach ($similarList as $candidate)
                        <article class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-200 bg-white p-4">
                            <div>
                                <h3 class="font-semibold text-slate-900">{{ $candidate->nama_dudi }}</h3>
                                <p class="mt-1 text-xs text-slate-600">{{ $candidate->bidang_usaha ?? 'Bidang usaha belum diisi' }} · {{ $candidate->alamat }}</p>
                            </div>
                            @if ($candidate->aktif)
                                <form method="POST" action="{{ route('admin.dudi-mou.partnership', $candidate) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-[#13294B] px-4 py-2 text-sm font-bold text-white hover:bg-[#1E3F73] focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">Gunakan DUDI ini</button>
                                </form>
                            @else
                                <span class="text-sm text-slate-500">Profil DUDI nonaktif</span>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.dudi-mou') }}" class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_200px_220px_auto_auto] lg:items-end">
                <div>
                    <label for="searchDudi" class="mb-1.5 block text-sm font-semibold text-slate-700">Nama, kota/alamat, atau nomor identitas usaha</label>
                    <input id="searchDudi" name="q" value="{{ $filters['q'] ?? '' }}" type="search" maxlength="100" placeholder="Cari profil DUDI" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                </div>
                <div>
                    <label for="filterPartnership" class="mb-1.5 block text-sm font-semibold text-slate-700">Kemitraan sekolah</label>
                    <select id="filterPartnership" name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <option value="">Semua</option>
                        @foreach (['aktif' => 'Aktif', 'menunggu' => 'Menunggu', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan', 'belum' => 'Belum bermitra'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filterPeriod" class="mb-1.5 block text-sm font-semibold text-slate-700">Periode kuota</label>
                    <select id="filterPeriod" name="periode_pkl_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <option value="">Periode aktif</option>
                        @foreach ($periods as $option)
                            <option value="{{ $option->id }}" @selected((string) ($filters['periode_pkl_id'] ?? '') === (string) $option->id)>{{ $option->tahun_ajaran }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-bold text-white hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">Cari</button>
                <a href="{{ route('admin.dudi-mou') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">Reset</a>
            </form>
        </section>

        <section class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
            <div><h2 class="font-bold text-slate-900">Belum menemukan mitra?</h2><p class="mt-1 text-sm text-slate-600">Daftarkan DUDI baru. Sekolah ini akan menjadi pemilik profilnya.</p></div>
            <button type="button" id="open-register-dudi" class="inline-flex items-center gap-2 rounded-lg bg-[#13294B] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#1E3F73] focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2"><i class="fa-solid fa-plus" aria-hidden="true"></i>Daftarkan DUDI baru</button>
        </section>

        <dialog
            id="register-dudi-dialog"
            data-reopen-on-error="{{ $reopenRegisterDialog ? '1' : '0' }}"
            aria-labelledby="register-dudi-title"
            class="m-auto w-[min(42rem,calc(100%-2rem))] max-h-[90vh] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/50"
        >
            <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
                <div><h2 id="register-dudi-title" class="text-lg font-bold">Daftarkan DUDI baru</h2><p class="mt-1 text-sm text-slate-600">Sekolah ini menjadi pemilik profil DUDI.</p></div>
                <button type="button" id="close-register-dudi" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-700" aria-label="Tutup popup"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            <form method="POST" action="{{ route('admin.dudi-mou.store') }}" class="grid gap-4 p-5 md:grid-cols-2">
                @csrf
                @foreach ([['nama_dudi', 'Nama perusahaan', 'text'], ['nomor_identitas_usaha', 'Nomor identitas usaha', 'text'], ['bidang_usaha', 'Bidang usaha', 'text'], ['alamat', 'Alamat lengkap (termasuk kota)', 'text'], ['pimpinan', 'Nama pembimbing / PIC', 'text'], ['kontak', 'Kontak', 'tel'], ['jurusan', 'Bidang/jurusan yang sesuai', 'text'], ['username', 'Username akun DUDI', 'text']] as [$name, $label, $type])
                    <div>
                        <label for="new-{{ $name }}" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ $label }}@if (in_array($name, ['nama_dudi', 'alamat', 'pimpinan', 'username'], true)) <span aria-hidden="true">*</span>@endif</label>
                        <input id="new-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name) }}" @required(in_array($name, ['nama_dudi', 'alamat', 'pimpinan', 'username'], true)) maxlength="{{ $name === 'alamat' ? 5000 : 255 }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    </div>
                @endforeach
                @if ($period)
                    <div>
                        <label for="new-kuota" class="mb-1.5 block text-sm font-semibold text-slate-700">Kuota {{ $period->tahun_ajaran }} <span class="font-normal text-slate-500">(boleh dikosongkan)</span></label>
                        <input id="new-kuota" name="kuota" type="number" min="0" max="65535" value="{{ old('kuota') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    </div>
                @endif
                <p class="text-sm text-slate-600 md:col-span-2">Password awal dibuat otomatis dan hanya ditampilkan sekali setelah profil tersimpan.</p>
                <div class="flex justify-end md:col-span-2"><button type="submit" class="rounded-lg bg-[#13294B] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#1E3F73] focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">Buat Profil dan Akun</button></div>
            </form>
        </dialog>

        <section class="space-y-4">
            @forelse ($dudis as $dudi)
                @php
                    $partnership = $dudi->kemitraanSekolah->first();
                    $quota = $dudi->kuotas->first();
                    $placed = $dudi->periode_penempatans_count ?? 0;
                    $isOwner = (int) $dudi->dibuat_oleh_sekolah_id === (int) $schoolId;
                    $partnershipLabel = match ($partnership?->status) {
                        'aktif' => 'Aktif',
                        'menunggu' => 'Menunggu',
                        'ditolak' => 'Ditolak',
                        'dibatalkan' => 'Dibatalkan',
                        default => 'Belum bermitra',
                    };
                @endphp
                <article class="space-y-4 rounded-xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-bold text-slate-900">{{ $dudi->nama_dudi }}</h2>
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $partnership?->status === 'aktif' ? 'bg-emerald-50 text-emerald-800' : ($partnership?->status === 'menunggu' ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-700') }}">{{ $partnershipLabel }}</span>
                                @if (! $dudi->aktif)<span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700">Profil nonaktif</span>@endif
                            </div>
                            <p class="mt-2 text-sm text-slate-600">{{ $dudi->bidang_usaha ?: 'Bidang usaha belum diisi' }}</p>
                            <p class="mt-1 text-sm text-slate-600">{{ $dudi->alamat }}</p>
                            <p class="mt-1 text-sm text-slate-600">Kontak: {{ $dudi->kontak ?: 'Belum diisi' }}@if ($dudi->nomor_identitas_usaha) <span class="mx-1">·</span>No. identitas: {{ $dudi->nomor_identitas_usaha }}@endif</p>
                            <p class="mt-2 text-xs font-semibold text-slate-500">Kemitraan sekolah ini: {{ $partnershipLabel }}</p>
                        </div>
                        @if ($partnership?->status === 'aktif' && $period)
                            <div class="min-w-52 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm">
                                <p class="text-xs font-semibold text-slate-500">Kuota sekolah · {{ $period->tahun_ajaran }}</p>
                                <p class="mt-1 font-bold text-slate-900">{{ $quota ? $quota->kuota.' kursi' : 'Tanpa batas kuota' }}</p>
                                @if ($quota)<p class="mt-1 text-xs text-slate-600">Terisi {{ $placed }} / {{ $quota->kuota }}</p>@endif
                            </div>
                        @endif
                    </div>

                    @if (! $isOwner && $partnership?->status !== 'aktif' && $dudi->aktif)
                        <form method="POST" action="{{ route('admin.dudi-mou.partnership', $dudi) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-[#13294B] px-4 py-2 text-sm font-bold text-white hover:bg-[#1E3F73] focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">{{ in_array($partnership?->status, ['ditolak', 'dibatalkan'], true) ? 'Ajukan kemitraan kembali' : 'Ajukan kemitraan' }}</button>
                        </form>
                    @endif

                    @if ($partnership?->status === 'aktif' && $period)
                        <form method="POST" action="{{ route('admin.dudis.kuota.update', [$dudi, $period]) }}" class="grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-[minmax(0,1fr)_180px_auto] sm:items-end">
                            @csrf
                            @method('PUT')
                            <p class="text-sm text-slate-600">Kuota berlaku untuk {{ $period->tahun_ajaran }} dan sekolah ini saja.</p>
                            <div><label for="quota-{{ $dudi->id }}" class="mb-1 block text-xs font-semibold text-slate-700">Jumlah kursi</label><input id="quota-{{ $dudi->id }}" name="kuota" type="number" min="0" max="65535" value="{{ $quota?->kuota ?? '' }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></div>
                            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-sky-700">Simpan Kuota</button>
                        </form>
                    @endif

                    @if ($isOwner)
                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                            <details class="w-full rounded-lg border border-slate-200 p-4">
                                <summary class="cursor-pointer text-sm font-semibold text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-700">Ubah profil DUDI</summary>
                                <form method="POST" action="{{ route('admin.dudis.update', $dudi) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                                    @csrf
                                    @method('PATCH')
                                    @foreach (['nama_dudi' => 'Nama perusahaan', 'nomor_identitas_usaha' => 'Nomor identitas usaha', 'bidang_usaha' => 'Bidang usaha', 'alamat' => 'Alamat', 'pimpinan' => 'Nama PIC', 'kontak' => 'Kontak', 'jurusan' => 'Bidang/jurusan'] as $field => $label)
                                        <div><label for="edit-{{ $dudi->id }}-{{ $field }}" class="mb-1 block text-xs font-semibold text-slate-700">{{ $label }}</label><input id="edit-{{ $dudi->id }}-{{ $field }}" name="{{ $field }}" value="{{ $dudi->{$field} }}" maxlength="{{ $field === 'alamat' ? 5000 : 255 }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></div>
                                    @endforeach
                                    <div class="flex justify-end sm:col-span-2"><button type="submit" class="rounded-lg bg-[#13294B] px-4 py-2 text-sm font-bold text-white focus:outline-none focus:ring-2 focus:ring-sky-700">Simpan Profil</button></div>
                                </form>
                            </details>
                        </div>
                    @endif

                    @if ($partnership?->status === 'aktif')
                        <details class="rounded-lg border border-slate-200 p-4">
                            <summary class="cursor-pointer text-sm font-semibold text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-700">Ajukan pembatalan kemitraan sekolah ini</summary>
                            <form method="POST" action="{{ route('admin.dudi-mou.cancellation', $dudi) }}" class="mt-3 space-y-3">
                                @csrf
                                <div><label for="reason-{{ $dudi->id }}" class="mb-1 block text-xs font-semibold text-slate-700">Alasan</label><textarea id="reason-{{ $dudi->id }}" name="reason" rows="3" required minlength="5" maxlength="1000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></textarea></div>
                                <button type="submit" class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-700">Kirim permintaan</button>
                            </form>
                        </details>
                    @endif
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center text-sm text-slate-500">Tidak ada DUDI yang cocok dengan pencarian ini.</div>
            @endforelse
        </section>
        <div>{{ $dudis->links() }}</div>
    </div>

    <script>
        (() => {
            const registerDudiDialog = document.getElementById('register-dudi-dialog');
            document.getElementById('open-register-dudi')?.addEventListener('click', () => registerDudiDialog?.showModal());
            document.getElementById('close-register-dudi')?.addEventListener('click', () => registerDudiDialog?.close());
            registerDudiDialog?.addEventListener('click', (event) => {
                if (event.target === registerDudiDialog) {
                    registerDudiDialog.close();
                }
            });
            if (registerDudiDialog?.dataset.reopenOnError === '1') {
                registerDudiDialog.showModal();
            }
        })();
    </script>
@endsection