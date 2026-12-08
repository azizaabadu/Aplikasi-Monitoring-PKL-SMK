@extends('layouts.admin')

@section('title', 'Impor Akun - PKL.ID')

@section('content')
    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-slate-500">Admin / Manajemen Akun / Impor</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Impor Akun</h1>
                <p class="mt-1 text-sm text-slate-600">Unggah satu file untuk satu peran. Semua baris diperiksa sebelum disimpan.</p>
            </div>
            <a href="{{ route('admin.accounts.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">Kembali ke Manajemen Akun</a>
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

        @if ($credentialsAvailable)
            <section class="rounded-xl border border-amber-200 bg-amber-50 p-5" aria-labelledby="download-credentials-title">
                <h2 id="download-credentials-title" class="text-base font-bold text-amber-950">Kredensial impor siap diunduh</h2>
                <p class="mt-1 text-sm text-amber-900">Berkas berisi password awal dan hanya dapat diunduh satu kali.</p>
                <a href="{{ route('admin.accounts.import.credentials') }}" class="mt-4 inline-flex rounded-lg bg-[#13294B] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#1E3F73] focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">Unduh Kredensial CSV</a>
            </section>
        @endif

        <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Template</h2>
            <p class="mt-1 text-sm text-slate-600">Gunakan kolom sesuai peran dan jangan menambah kolom sekolah_id.</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($roles as $role)
                    <div class="rounded-lg border border-slate-200 p-4">
                        <h3 class="font-semibold text-slate-900">{{ $roleLabels[$role] }}</h3>
                        <p class="mt-2 break-words text-xs leading-5 text-slate-600">{{ implode('; ', $columns[$role]) }}</p>
                        <div class="mt-4 flex gap-2">
                            <a href="{{ route('admin.accounts.import.template', [$role, 'xlsx']) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-sky-700">XLSX</a>
                            <a href="{{ route('admin.accounts.import.template', [$role, 'csv']) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-sky-700">CSV</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Pilih file</h2>
            <form method="POST" action="{{ route('admin.accounts.import.preview') }}" enctype="multipart/form-data" class="mt-4 grid gap-4 md:grid-cols-[220px_minmax(0,1fr)_auto] md:items-end">
                @csrf
                <div>
                    <label for="peran" class="mb-1.5 block text-sm font-semibold text-slate-700">Peran</label>
                    <select id="peran" name="peran" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected(old('peran', $preview['role'] ?? '') === $role)>{{ $roleLabels[$role] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="file" class="mb-1.5 block text-sm font-semibold text-slate-700">File .xlsx atau .csv (maksimal 10 MB)</label>
                    <input id="file" name="file" type="file" required accept=".xlsx,.csv" class="block w-full rounded-lg border border-slate-300 text-sm text-slate-700 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 focus:outline-none focus:ring-2 focus:ring-sky-700">
                </div>
                <button type="submit" class="rounded-lg bg-[#13294B] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#1E3F73] focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2">Validasi dan Pratinjau</button>
            </form>
        </section>

        @if ($preview)
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white" aria-labelledby="preview-title">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 id="preview-title" class="font-bold text-slate-900">Pratinjau: {{ $roleLabels[$preview['role']] }}</h2>
                        <p class="mt-1 text-sm text-slate-600">{{ count($preview['preview_rows']) }} baris; {{ count($preview['errors']) }} kesalahan.</p>
                    </div>
                    @if ($preview['errors'] === [])
                        <form method="POST" action="{{ route('admin.accounts.import.store') }}">
                            @csrf
                            <input type="hidden" name="token" value="{{ $preview['token'] }}">
                            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-700 focus:ring-offset-2">Simpan Semua Akun</button>
                        </form>
                    @else
                        <p class="text-sm font-semibold text-rose-700">Tidak ada data yang disimpan.</p>
                    @endif
                </div>
                <div class="max-h-[70vh] overflow-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="sticky top-0 bg-slate-50 text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                            <tr><th scope="col" class="px-4 py-3">Baris</th><th scope="col" class="px-4 py-3">Status</th><th scope="col" class="px-4 py-3">Data</th><th scope="col" class="px-4 py-3">Kolom</th><th scope="col" class="px-4 py-3">Alasan dan tindakan</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($preview['preview_rows'] as $row)
                                <tr class="align-top">
                                    <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-700">{{ $row['row'] }}</td>
                                    <td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $row['errors'] === [] ? 'bg-emerald-50 text-emerald-800' : 'bg-rose-50 text-rose-800' }}">{{ $row['errors'] === [] ? 'Valid' : 'Perlu diperbaiki' }}</span></td>
                                    <td class="min-w-64 px-4 py-3 text-xs text-slate-600">
                                        @foreach ($columns[$preview['role']] as $column)
                                            @if (($row['values'][$column] ?? '') !== '')<div><span class="font-semibold">{{ $column }}:</span> {{ $row['values'][$column] }}</div>@endif
                                        @endforeach
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-700">@foreach ($row['errors'] as $error)<div>{{ $error['column'] }}</div>@endforeach</td>
                                    <td class="min-w-72 px-4 py-3 text-xs text-slate-700">
                                        @foreach ($row['errors'] as $error)
                                            <div class="mb-2"><span class="font-semibold">{{ $error['reason'] }}</span><br>{{ $error['action'] }}</div>
                                        @endforeach
                                        @if ($row['errors'] === [])<span class="text-slate-400">—</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
