@extends('layouts.admin')

@php($selectedRole = old('peran', $user?->peran ?? 'siswa'))

@section('title', $user ? 'Edit Akun - PKL.ID' : 'Tambah Akun - PKL.ID')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <header>
            <p class="text-xs font-semibold text-slate-500"><a href="{{ route('admin.accounts.index') }}" class="hover:underline">Manajemen Akun</a> / {{ $user ? 'Edit Akun' : 'Tambah Akun' }}</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">{{ $user ? 'Edit Akun' : 'Tambah Akun' }}</h1>
            <p class="mt-1 text-sm text-slate-600">Data profil disimpan bersama akun sesuai role.</p>
        </header>

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="font-bold">Periksa isian berikut.</p>
                <ul class="mt-2 list-inside list-disc space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ $user ? route('admin.accounts.update', $user) : route('admin.accounts.store') }}" class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 sm:p-7">
            @csrf
            @if ($user)
                @method('PATCH')
                <input type="hidden" name="peran" value="{{ $user->peran }}">
            @endif

            <section class="space-y-4">
                <h2 class="border-b border-slate-200 pb-3 text-sm font-bold text-slate-900">Data akun</h2>

                @if ($user)
                    <div>
                        <span class="block text-sm font-semibold text-slate-700">Role</span>
                        <p class="mt-1 text-sm text-slate-900">{{ $roles[$user->peran] ?? $user->peran }}</p>
                    </div>
                @else
                    <div>
                        <label for="peran" class="mb-1 block text-sm font-semibold text-slate-700">Role</label>
                        <select id="peran" name="peran" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                            @foreach ($roles as $role => $label)
                                <option value="{{ $role }}" @selected($selectedRole === $role)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label for="name" class="mb-1 block text-sm font-semibold text-slate-700">Nama</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user?->name) }}" maxlength="255" required autocomplete="name" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-900 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    @error('name')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="username" class="mb-1 block text-sm font-semibold text-slate-700">Username</label>
                    <input id="username" name="username" type="text" value="{{ old('username', $user?->username) }}" maxlength="100" required autocomplete="username" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-900 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    @error('username')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                @unless ($user)
                    <div>
                        <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                            <label for="password" class="text-sm font-semibold text-slate-700">Password</label>
                            <button type="button" id="generatePassword" class="text-xs font-bold text-sky-800 hover:underline focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">Buat password acak</button>
                        </div>
                        <input id="password" name="password" type="text" minlength="8" maxlength="255" required autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 font-mono text-sm text-slate-900 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <p class="mt-1 text-xs text-slate-500">Password akan ditampilkan sekali setelah akun dibuat.</p>
                        @error('password')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                    </div>
                @endunless
            </section>

            <section class="space-y-4">
                <h2 class="border-b border-slate-200 pb-3 text-sm font-bold text-slate-900">Data profil</h2>

                <fieldset data-role-fields="siswa" @if($selectedRole !== 'siswa') hidden @endif class="space-y-4">
                    <legend class="sr-only">Profil siswa</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="nis" class="mb-1 block text-sm font-semibold text-slate-700">NIS</label>
                            <input id="nis" name="nis" value="{{ old('nis', $user?->siswa?->nis) }}" maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                            @error('nis')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="kelas" class="mb-1 block text-sm font-semibold text-slate-700">Kelas</label>
                            <input id="kelas" name="kelas" value="{{ old('kelas', $user?->siswa?->kelas) }}" maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                            @error('kelas')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="jurusan" class="mb-1 block text-sm font-semibold text-slate-700">Jurusan</label>
                            <select id="jurusan" name="jurusan" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                                <option value="">Pilih jurusan</option>
                                @foreach ($jurusanOptions as $jurusan)
                                    <option value="{{ $jurusan->nama_jurusan }}" @selected(old('jurusan', $user?->siswa?->jurusan) === $jurusan->nama_jurusan)>{{ $jurusan->nama_jurusan }}</option>
                                @endforeach
                            </select>
                            @error('jurusan')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="kontak_siswa" class="mb-1 block text-sm font-semibold text-slate-700">Kontak siswa</label>
                            <input id="kontak_siswa" name="kontak" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('kontak', $user?->siswa?->kontak) }}" maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        </div>
                        <div>
                            <label for="guru_id" class="mb-1 block text-sm font-semibold text-slate-700">Guru pembimbing</label>
                            <select id="guru_id" name="guru_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                                <option value="">Belum ditentukan</option>
                                @foreach ($teacherOptions as $teacher)
                                    <option value="{{ $teacher->id }}" @selected((string) old('guru_id', $user?->siswa?->guru_id) === (string) $teacher->id)>{{ $teacher->nama }}{{ $teacher->nip ? ' · '.$teacher->nip : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="alamat_siswa" class="mb-1 block text-sm font-semibold text-slate-700">Alamat</label>
                        <textarea id="alamat_siswa" name="alamat" rows="2" maxlength="5000" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">{{ old('alamat', $user?->siswa?->alamat) }}</textarea>
                    </div>
                </fieldset>

                <fieldset data-role-fields="orang_tua" @if($selectedRole !== 'orang_tua') hidden @endif class="space-y-4">
                    <legend class="sr-only">Profil orang tua atau wali</legend>
                    <div>
                        <label for="siswa_ids" class="mb-1 block text-sm font-semibold text-slate-700">Siswa yang terhubung</label>
                        <select id="siswa_ids" name="siswa_ids[]" multiple size="5" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                            @foreach ($studentOptions as $student)
                                <option value="{{ $student->id }}" @selected(in_array($student->id, old('siswa_ids', $linkedStudentIds), true))>{{ $student->nama }} · NIS {{ $student->nis }} · {{ $student->kelas }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Pilih satu atau beberapa siswa untuk akun wali ini.</p>
                        @error('siswa_ids')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                        @error('siswa_ids.*')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label for="nama_ayah" class="mb-1 block text-sm font-semibold text-slate-700">Nama ayah</label><input id="nama_ayah" name="nama_ayah" value="{{ old('nama_ayah', $user?->orangTua->first()?->nama_ayah) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></div>
                        <div><label for="nama_ibu" class="mb-1 block text-sm font-semibold text-slate-700">Nama ibu</label><input id="nama_ibu" name="nama_ibu" value="{{ old('nama_ibu', $user?->orangTua->first()?->nama_ibu) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></div>
                        <div><label for="nama_wali" class="mb-1 block text-sm font-semibold text-slate-700">Nama wali</label><input id="nama_wali" name="nama_wali" value="{{ old('nama_wali', $user?->orangTua->first()?->nama_wali) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></div>
                        <div><label for="kontak_wali" class="mb-1 block text-sm font-semibold text-slate-700">Kontak</label><input id="kontak_wali" name="kontak" value="{{ old('kontak', $user?->orangTua->first()?->kontak) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></div>
                    </div>
                    <div><label for="alamat_wali" class="mb-1 block text-sm font-semibold text-slate-700">Alamat</label><textarea id="alamat_wali" name="alamat" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">{{ old('alamat', $user?->orangTua->first()?->alamat) }}</textarea></div>
                </fieldset>

                <fieldset data-role-fields="guru" @if($selectedRole !== 'guru') hidden @endif class="grid gap-4 sm:grid-cols-2">
                    <legend class="sr-only">Profil guru pembimbing</legend>
                    <div><label for="nip" class="mb-1 block text-sm font-semibold text-slate-700">NIP (opsional)</label><input id="nip" name="nip" value="{{ old('nip', $user?->guru?->nip) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></div>
                    <div><label for="kontak_guru" class="mb-1 block text-sm font-semibold text-slate-700">Kontak</label><input id="kontak_guru" name="kontak" value="{{ old('kontak', $user?->guru?->kontak) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></div>
                </fieldset>

                <fieldset data-role-fields="pembimbing_dudi" @if($selectedRole !== 'pembimbing_dudi') hidden @endif class="space-y-4">
                    <legend class="sr-only">Profil pembimbing DUDI</legend>
                    <div>
                        <label for="dudi_id" class="mb-1 block text-sm font-semibold text-slate-700">Mitra DUDI</label>
                        <select id="dudi_id" name="dudi_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                            <option value="">Pilih mitra aktif</option>
                            @foreach ($dudiOptions as $dudi)
                                <option value="{{ $dudi->id }}" @selected((string) old('dudi_id', $user?->dudiProfiles->first()?->id) === (string) $dudi->id)>{{ $dudi->nama_dudi }}</option>
                            @endforeach
                        </select>
                        @error('dudi_id')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                    </div>
                </fieldset>

                <fieldset data-role-fields="admin kepala_sekolah" @if(!in_array($selectedRole, ['admin', 'kepala_sekolah'], true)) hidden @endif class="rounded-lg bg-slate-50 p-4 text-sm text-slate-600">
                    Profil tambahan tidak diperlukan untuk role ini.
                </fieldset>
            </section>

            <div class="flex flex-wrap justify-end gap-3 border-t border-slate-200 pt-5">
                <a href="{{ route('admin.accounts.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">Batal</a>
                <button type="submit" class="rounded-lg bg-[#13294B] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#1E3F73] focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">{{ $user ? 'Simpan Perubahan' : 'Buat Akun' }}</button>
            </div>
        </form>
    </div>

    <script>
        const roleSelector = document.getElementById('peran');
        const rolePanels = document.querySelectorAll('[data-role-fields]');

        function updateRolePanels() {
            const role = roleSelector?.value ?? @json($selectedRole);

            rolePanels.forEach((panel) => {
                const visible = panel.dataset.roleFields.split(' ').includes(role);
                panel.hidden = !visible;
                panel.querySelectorAll('input, select, textarea').forEach((field) => {
                    if (!field.dataset.originalName && field.name) {
                        field.dataset.originalName = field.name;
                    }
                    if (!field.dataset.originalRequired && field.required) {
                        field.dataset.originalRequired = 'true';
                    }
                    if (visible) {
                        field.name = field.dataset.originalName;
                        field.required = field.dataset.originalRequired === 'true';
                    } else {
                        field.removeAttribute('name');
                        field.required = false;
                    }
                });
            });
        }

        roleSelector?.addEventListener('change', updateRolePanels);
        updateRolePanels();

        document.getElementById('generatePassword')?.addEventListener('click', () => {
            document.getElementById('password').value = crypto.randomUUID().replaceAll('-', '');
        });
    </script>
@endsection
