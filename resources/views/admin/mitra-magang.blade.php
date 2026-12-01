@extends('layouts.admin')

@section('title', 'Daftar Mitra Magang')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
        <div><h1 class="text-xl font-black text-slate-900">Daftar Mitra Magang</h1><p class="mt-1 text-xs text-slate-500">Kelola mitra, kapasitas penempatan, dan lokasi presensi siswa.</p></div>
        <form method="GET" action="{{ route('admin.mitra-magang') }}" class="flex gap-2">
            <input name="search" value="{{ request('search') }}" placeholder="Cari nama mitra" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <button class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white">Cari</button>
        </form>
    </div>

    <details class="rounded-2xl border border-sky-200 bg-sky-50 p-4">
        <summary class="cursor-pointer text-sm font-bold text-slate-900">Tambah mitra magang</summary>
        <form data-dudi-form data-url="{{ route('admin.dudis.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @csrf
            <input name="nama_dudi" required placeholder="Nama mitra" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input name="alamat" required placeholder="Alamat mitra" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs sm:col-span-2">
            <input name="kuota" type="number" min="0" required placeholder="Kuota" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input name="pimpinan" placeholder="Nama pembimbing" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input name="kontak" placeholder="Kontak" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input name="latitude" type="number" step="any" placeholder="Latitude lokasi" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input name="longitude" type="number" step="any" placeholder="Longitude lokasi" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <select name="radius_presensi" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs"><option value="7">Radius presensi 7 meter</option><option value="5">Radius presensi 5 meter</option></select>
            <button class="rounded-xl bg-sky-700 px-4 py-2 text-xs font-bold text-white sm:col-span-2 lg:col-span-3">Simpan mitra</button>
        </form>
    </details>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto"><table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-[10px] uppercase text-slate-500"><tr><th class="px-4 py-3">Mitra</th><th class="px-4 py-3">Penempatan</th><th class="px-4 py-3">Lokasi presensi</th><th class="px-4 py-3">Radius</th><th class="px-4 py-3">Status</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($dudis as $dudi)
                    <tr>
                        <td class="px-4 py-3"><strong class="text-slate-900">{{ $dudi->nama_dudi }}</strong><span class="block max-w-sm text-[10px] text-slate-500">{{ $dudi->alamat }}</span></td>
                        <td class="px-4 py-3">{{ $dudi->penempatans_count }} penempatan / {{ $dudi->kuota }} kuota</td>
                        <td colspan="2" class="px-4 py-3">
                            <form data-dudi-form data-method="PATCH" data-url="{{ route('admin.dudis.update', $dudi) }}" class="flex min-w-[25rem] flex-wrap gap-2">
                                @csrf
                                <input type="hidden" name="nama_dudi" value="{{ $dudi->nama_dudi }}"><input type="hidden" name="alamat" value="{{ $dudi->alamat }}"><input type="hidden" name="kuota" value="{{ $dudi->kuota }}">
                                <input name="latitude" type="number" step="any" value="{{ $dudi->latitude }}" placeholder="Latitude" aria-label="Latitude {{ $dudi->nama_dudi }}" class="w-28 rounded-lg border border-slate-200 px-2 py-1.5 text-[10px]">
                                <input name="longitude" type="number" step="any" value="{{ $dudi->longitude }}" placeholder="Longitude" aria-label="Longitude {{ $dudi->nama_dudi }}" class="w-28 rounded-lg border border-slate-200 px-2 py-1.5 text-[10px]">
                                <select name="radius_presensi" class="rounded-lg border border-slate-200 px-2 py-1.5 text-[10px]"><option value="7" @selected(($dudi->radius_presensi ?? 7) === 7)>7 meter</option><option value="5" @selected(($dudi->radius_presensi ?? 7) === 5)>5 meter</option></select>
                                <button class="rounded-lg bg-slate-800 px-2.5 py-1.5 text-[10px] font-bold text-white">Simpan lokasi</button>
                            </form>
                        </td>
                        <td class="px-4 py-3">{{ $dudi->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada mitra.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-slate-100 p-4">{{ $dudis->links() }}</div>
    </div>
</div>

<script>
document.querySelectorAll('[data-dudi-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const data = Object.fromEntries(new FormData(form).entries());
        delete data._token;
        data.kuota = Number(data.kuota);
        data.radius_presensi = Number(data.radius_presensi);
        if (data.latitude === '') delete data.latitude;
        if (data.longitude === '') delete data.longitude;
        const response = await fetch(form.dataset.url, {
            method: form.dataset.method || 'POST',
            headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value},
            body: JSON.stringify(data),
        });
        if (response.ok) {
            window.location.reload();
            return;
        }
        const result = await response.json();
        alert(Object.values(result.errors ?? {}).flat().join('\n') || result.message || 'Mitra gagal disimpan.');
    });
});
</script>
@endsection
