@extends('layouts.admin')

@section('title', 'Impor Siswa dari Excel - PKL.ID')

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <header>
        <h1 class="text-xl font-black text-slate-900">Impor Data Siswa</h1>
        <p class="mt-1 text-sm text-slate-600">Unggah satu file Excel untuk menambahkan banyak data siswa sekaligus.</p>
    </header>

    @if (session('status'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
            <p class="font-bold">Impor belum disimpan. Perbaiki data berikut lalu unggah ulang:</p>
            <ul class="mt-2 list-inside list-disc space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(280px,0.8fr)]">
        <form method="POST" action="{{ route('admin.impor-siswa.store') }}" enctype="multipart/form-data" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            <div>
                <label for="fileSiswa" class="mb-1 block text-sm font-bold text-slate-700">File siswa (.xlsx atau .csv)</label>
                <input id="fileSiswa" name="file_siswa" type="file" accept=".xlsx,.csv" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-sky-50 file:px-3 file:py-2 file:text-xs file:font-bold file:text-sky-700">
                <p class="mt-1 text-xs text-slate-500">Maksimal 1.000 baris siswa dan 10 MB per file. Data disimpan sekaligus; jika ada kesalahan, seluruh impor dibatalkan.</p>
            </div>
            <button type="submit" class="rounded-xl bg-[#13294B] px-4 py-2.5 text-sm font-extrabold text-white hover:bg-[#1E3F73]">Impor Data Siswa</button>
        </form>

        <aside class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div>
                <h2 class="text-sm font-black text-slate-900">Format kolom template</h2>
                <p class="mt-1 text-xs text-slate-600">Isi mulai dari baris kedua. Jangan mengubah urutan atau nama header pada baris pertama.</p>
            </div>
            <div class="overflow-hidden rounded-xl border border-slate-200">
                <table class="w-full text-left text-[11px]">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-3 py-2 font-bold">Kolom</th>
                            <th class="px-3 py-2 font-bold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach ([
                            ['nis', 'Wajib'],
                            ['nama', 'Wajib'],
                            ['kelas', 'Wajib'],
                            ['jurusan', 'Wajib'],
                            ['asal_sekolah', 'Opsional'],
                            ['alamat', 'Opsional'],
                            ['kontak', 'Opsional'],
                        ] as [$column, $status])
                            <tr>
                                <td class="px-3 py-2 font-mono">{{ $column }}</td>
                                <td class="px-3 py-2">
                                    <span class="{{ $status === 'Wajib' ? 'text-rose-700' : 'text-slate-500' }}">{{ $status }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <a href="{{ route('admin.impor-siswa.template') }}" class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800 hover:bg-emerald-100"><i class="fa-solid fa-file-excel"></i> Unduh Template Excel</a>
            <p class="rounded-lg bg-sky-50 p-3 text-[11px] leading-relaxed text-sky-900">Setel kolom NIS sebagai teks agar angka nol di depan tidak hilang. Jika data dengan NIS yang sama sudah terhubung ke akun siswa, file tidak akan disimpan.</p>
        </aside>
    </section>
    <a href="{{ route('admin.manajemen-siswa') }}" class="inline-flex text-xs font-bold text-sky-700 hover:underline">← Kembali ke manajemen penempatan</a>
</div>
@endsection
