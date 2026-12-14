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

        <section class="rounded-2xl border border-sky-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-4 flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-700"><i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i></span><div><h2 class="text-sm font-black text-slate-900">Titik kantor untuk geofence presensi</h2><p class="text-xs text-slate-500">Simpan titik ini saat berada di kantor DUDI. Presensi hadir siswa hanya dapat dikirim dalam radius maksimal 5 meter.</p></div></div>
            @if ($officeLocation)
                <p class="mb-3 rounded-xl bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800">
                    Titik kantor tersimpan: {{ number_format((float) $officeLocation->latitude, 6) }}, {{ number_format((float) $officeLocation->longitude, 6) }}
                    @if ($officeLocation->accuracy_meters !== null)
                        · Akurasi GPS ±{{ number_format((float) $officeLocation->accuracy_meters, 0) }} m
                    @endif
                </p>
            @else
                <p class="mb-3 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800">Titik kantor belum disimpan. Siswa belum dapat mengirim presensi hadir sampai titik ini ditetapkan.</p>
            @endif
            <form id="office-location-form" method="POST" action="{{ route('dudi.pengaturan.lokasi') }}" class="space-y-3">
                @csrf @method('PUT')
                <input type="hidden" name="latitude" id="office-latitude" value="{{ old('latitude', $officeLocation->latitude ?? '') }}" required>
                <input type="hidden" name="longitude" id="office-longitude" value="{{ old('longitude', $officeLocation->longitude ?? '') }}" required>
                <input type="hidden" name="accuracy_meters" id="office-accuracy" value="{{ old('accuracy_meters', $officeLocation->accuracy_meters ?? '') }}">
                <p id="office-location-status" role="status" class="text-xs text-slate-600">Ambil koordinat dari perangkat saat berada tepat di kantor DUDI.</p>

                <div id="manual-coords-box" class="hidden grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-2">
                    <div>
                        <label for="manual-latitude" class="mb-1 block text-[11px] font-bold text-slate-700">Latitude (Manual / Google Maps)</label>
                        <input type="text" id="manual-latitude" inputmode="decimal" placeholder="Contoh: -6.175392" value="{{ old('latitude', $officeLocation->latitude ?? '') }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label for="manual-longitude" class="mb-1 block text-[11px] font-bold text-slate-700">Longitude (Manual / Google Maps)</label>
                        <input type="text" id="manual-longitude" inputmode="decimal" placeholder="Contoh: 106.827153" value="{{ old('longitude', $officeLocation->longitude ?? '') }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="capture-office-location" class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs font-bold text-sky-800 hover:bg-sky-100"><i class="fa-solid fa-crosshairs mr-1.5" aria-hidden="true"></i>Ambil titik kantor</button>
                    <button type="submit" id="save-office-location" disabled class="cursor-not-allowed rounded-xl bg-[#0F1E38] px-4 py-2.5 text-xs font-extrabold text-white opacity-50"><i class="fa-solid fa-floppy-disk mr-1.5" aria-hidden="true"></i>Simpan titik kantor</button>
                    <button type="button" id="toggle-manual-coords" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Input koordinat manual</button>
                </div>
                <p class="text-[10px] text-slate-500">Izinkan akses lokasi di browser. GPS paling baik digunakan di perangkat seluler dan halaman HTTPS.</p>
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const captureBtn = document.getElementById('capture-office-location');
    const saveBtn = document.getElementById('save-office-location');
    const toggleManualBtn = document.getElementById('toggle-manual-coords');
    const manualBox = document.getElementById('manual-coords-box');
    const latInput = document.getElementById('office-latitude');
    const lngInput = document.getElementById('office-longitude');
    const accInput = document.getElementById('office-accuracy');
    const manualLat = document.getElementById('manual-latitude');
    const manualLng = document.getElementById('manual-longitude');
    const statusEl = document.getElementById('office-location-status');

    if (!captureBtn || !saveBtn || !latInput || !lngInput) return;

    function enableSaveButton(enabled) {
        saveBtn.disabled = !enabled;
        if (enabled) {
            saveBtn.classList.remove('cursor-not-allowed', 'opacity-50');
            saveBtn.classList.add('hover:bg-sky-800');
        } else {
            saveBtn.classList.add('cursor-not-allowed', 'opacity-50');
            saveBtn.classList.remove('hover:bg-sky-800');
        }
    }

    function validateManualInputs() {
        const lat = parseFloat(manualLat.value.trim());
        const lng = parseFloat(manualLng.value.trim());
        const valid = !isNaN(lat) && !isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;

        if (valid) {
            latInput.value = lat.toFixed(7);
            lngInput.value = lng.toFixed(7);
            accInput.value = '';
            statusEl.className = 'rounded-xl bg-sky-50 px-3 py-2 text-xs font-semibold text-sky-800';
            statusEl.textContent = 'Koordinat manual siap disimpan: ' + latInput.value + ', ' + lngInput.value + '. Klik Simpan titik kantor.';
        }
        enableSaveButton(valid);
    }

    if (toggleManualBtn && manualBox) {
        toggleManualBtn.addEventListener('click', function () {
            manualBox.classList.toggle('hidden');
            if (!manualBox.classList.contains('hidden')) {
                manualLat.focus();
            }
        });
    }

    if (manualLat && manualLng) {
        manualLat.addEventListener('input', validateManualInputs);
        manualLng.addEventListener('input', validateManualInputs);
    }

    function handleLocationSuccess(position) {
        const lat = position.coords.latitude.toFixed(7);
        const lng = position.coords.longitude.toFixed(7);
        const acc = position.coords.accuracy ? Math.round(position.coords.accuracy) : null;

        latInput.value = lat;
        lngInput.value = lng;
        accInput.value = acc !== null ? acc : '';

        if (manualLat) manualLat.value = lat;
        if (manualLng) manualLng.value = lng;

        enableSaveButton(true);

        statusEl.className = 'rounded-xl bg-sky-50 px-3 py-2 text-xs font-semibold text-sky-800';
        statusEl.textContent = 'Koordinat berhasil diambil: ' + lat + ', ' + lng + (acc !== null ? ' (akurasi ±' + acc + ' m)' : '') + '. Klik Simpan titik kantor untuk menyimpan.';

        captureBtn.disabled = false;
        captureBtn.innerHTML = '<i class="fa-solid fa-crosshairs mr-1.5" aria-hidden="true"></i>Ambil titik kantor';
    }

    function handleLocationError(error) {
        let message = 'Gagal mengambil koordinat dari perangkat.';
        if (error && error.code === 1) {
            message = 'Izin lokasi ditolak browser. Klik ikon pengaturan di sebelah kiri URL lalu izinkan Location.';
        } else if (error && error.code === 2) {
            message = 'Lokasi perangkat tidak tersedia (pastikan Location Services Windows/HP aktif).';
        } else if (error && error.code === 3) {
            message = 'Waktu pencarian lokasi habis (timeout).';
        }

        statusEl.className = 'rounded-xl bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700';
        statusEl.textContent = message + ' Anda dapat memasukkan Latitude & Longitude secara manual di bawah ini.';

        if (manualBox) {
            manualBox.classList.remove('hidden');
        }

        captureBtn.disabled = false;
        captureBtn.innerHTML = '<i class="fa-solid fa-crosshairs mr-1.5" aria-hidden="true"></i>Ambil titik kantor';
    }

    captureBtn.addEventListener('click', function () {
        if (!navigator.geolocation) {
            statusEl.className = 'rounded-xl bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700';
            statusEl.textContent = 'Browser tidak mendukung Geolocation. Silakan gunakan Input koordinat manual.';
            if (manualBox) manualBox.classList.remove('hidden');
            return;
        }

        captureBtn.disabled = true;
        captureBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1.5" aria-hidden="true"></i>Mengambil koordinat...';
        statusEl.className = 'text-xs text-slate-600';
        statusEl.textContent = 'Sedang membaca titik koordinat perangkat...';

        navigator.geolocation.getCurrentPosition(
            handleLocationSuccess,
            function () {
                navigator.geolocation.getCurrentPosition(
                    handleLocationSuccess,
                    handleLocationError,
                    { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 }
                );
            },
            { enableHighAccuracy: true, timeout: 6000, maximumAge: 0 }
        );
    });
});
</script>
@endpush
