@extends('layouts.dudi')

@section('title', 'Pengaturan Akun - PKL.ID')

@section('content')
    @php
        $histories = $profileHistories ?? collect();
    @endphp

    <div class="mx-auto max-w-6xl space-y-5">
        <header>
            <p class="text-xs font-semibold text-slate-500">DUDI <span class="px-1">/</span> Pengaturan</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Pengaturan Akun &amp; Mitra</h1>
            <p class="mt-1 text-sm text-slate-600">Kelola identitas pembimbing, informasi mitra DUDI, titik lokasi kantor, dan keamanan akun.</p>
        </header>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="space-y-1 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <main class="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white px-5 shadow-sm sm:px-7">
            <section class="py-6" aria-labelledby="dudi-profile-heading">
                <div class="mb-5 flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                        <i class="fa-solid fa-building-user" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h2 id="dudi-profile-heading" class="text-base font-extrabold text-slate-900">Profil dan informasi akun</h2>
                        <p class="mt-0.5 text-sm text-slate-500">Perbarui nama pembimbing serta informasi mitra DUDI yang digunakan di portal PKL.</p>
                    </div>
                </div>

                <dl class="mb-5 grid gap-x-8 gap-y-4 rounded-xl bg-slate-50 p-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="font-semibold text-slate-500">Nama perusahaan / mitra</dt>
                        <dd class="mt-1 font-semibold text-slate-900">{{ $dudi->nama_dudi }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-slate-500">Bidang usaha</dt>
                        <dd class="mt-1 text-slate-800">{{ $dudi->bidang_usaha ?: 'Belum diisi' }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-slate-500">Nama akun pembimbing</dt>
                        <dd class="mt-1 text-slate-800">{{ $user->name ?? 'Belum diisi' }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-slate-500">Kontak / email</dt>
                        <dd class="mt-1 text-slate-800">{{ $dudi->kontak ?: ($user->email ?? 'Belum diisi') }}</dd>
                    </div>
                </dl>

                <form method="POST" action="{{ route('dudi.pengaturan.update') }}" data-disable-on-submit class="grid gap-4 text-sm sm:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="name" class="mb-1.5 block font-bold text-slate-700">Nama pembimbing</label>
                        <input id="name" name="name" value="{{ old('name', $user->name ?? '') }}" required maxlength="255" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-slate-900 focus:border-sky-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    </div>
                    <div>
                        <label for="nama_dudi" class="mb-1.5 block font-bold text-slate-700">Nama mitra DUDI</label>
                        <input id="nama_dudi" name="nama_dudi" value="{{ old('nama_dudi', $dudi->nama_dudi) }}" required maxlength="255" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-slate-900 focus:border-sky-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    </div>
                    <div>
                        <label for="pimpinan" class="mb-1.5 block font-bold text-slate-700">Pimpinan mitra <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input id="pimpinan" name="pimpinan" value="{{ old('pimpinan', $dudi->pimpinan) }}" maxlength="255" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-slate-900 focus:border-sky-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    </div>
                    <div>
                        <label for="kontak" class="mb-1.5 block font-bold text-slate-700">Kontak mitra <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input id="kontak" name="kontak" value="{{ old('kontak', $dudi->kontak) }}" maxlength="50" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-slate-900 focus:border-sky-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="alamat" class="mb-1.5 block font-bold text-slate-700">Alamat mitra</label>
                        <textarea id="alamat" name="alamat" required maxlength="5000" rows="3" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-slate-900 focus:border-sky-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20">{{ old('alamat', $dudi->alamat) }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-[#0F1E38] px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-sky-800">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>Simpan profil
                        </button>
                    </div>
                </form>
            </section>

            <section id="office-location-panel" class="py-6" aria-labelledby="office-location-heading">
                <div class="mb-4 flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                        <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h2 id="office-location-heading" class="text-base font-extrabold text-slate-900">Titik kantor untuk radar &amp; presensi</h2>
                        <p class="mt-0.5 text-sm text-slate-500">Simpan titik ini saat berada di kantor DUDI. Radius kerja dan presensi siswa dibatasi dalam radius maksimal {{ $radiusMeters ?? 100 }} meter.</p>
                    </div>
                </div>

                @if ($officeLocation)
                    <p class="mb-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                        Titik kantor tersimpan: {{ number_format((float) $officeLocation->latitude, 6) }}, {{ number_format((float) $officeLocation->longitude, 6) }}
                        @if (isset($officeLocation->accuracy_meters) && $officeLocation->accuracy_meters !== null)
                            <span class="font-normal">· Akurasi GPS ±{{ number_format((float) $officeLocation->accuracy_meters, 0) }} m</span>
                        @elseif (isset($officeLocation->radius_meters) && $officeLocation->radius_meters !== null)
                            <span class="font-normal">· Radius {{ (int) $officeLocation->radius_meters }} m</span>
                        @endif
                    </p>
                @else
                    <p class="mb-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        Titik kantor belum disimpan. Tetapkan koordinat kantor agar radar dan validasi presensi siswa memiliki titik acuan.
                    </p>
                @endif

                <form id="office-location-form" method="POST" action="{{ route('dudi.pengaturan.lokasi') }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="source" id="office-location-source" value="{{ old('source', 'gps') }}">

                    <div class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <label for="office-latitude" class="mb-1 block text-xs font-bold text-slate-700">Latitude</label>
                            <input type="text" inputmode="decimal" name="latitude" id="office-latitude" value="{{ old('latitude', $officeLocation?->latitude) }}" placeholder="1.118500" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                        </div>
                        <div>
                            <label for="office-longitude" class="mb-1 block text-xs font-bold text-slate-700">Longitude</label>
                            <input type="text" inputmode="decimal" name="longitude" id="office-longitude" value="{{ old('longitude', $officeLocation?->longitude) }}" placeholder="104.103500" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                        </div>
                        <div>
                            <label for="office-accuracy" class="mb-1 block text-xs font-bold text-slate-700">Akurasi GPS (m, maks. {{ $radiusMeters ?? 100 }})</label>
                            <input type="number" step="1" min="0" max="{{ $radiusMeters ?? 100 }}" name="accuracy_meters" id="office-accuracy" value="{{ old('accuracy_meters', min((int) ($radiusMeters ?? 100), max(0, (int) round((float) ($officeLocation?->accuracy_meters ?? ($radiusMeters ?? 100)))))) }}" placeholder="{{ $radiusMeters ?? 100 }}" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold">
                        </div>
                    </div>

                    <p id="office-location-status" role="status" aria-live="polite" class="text-sm text-slate-600">
                        Tekan “Ambil titik kantor” atau isi latitude &amp; longitude secara manual jika GPS perangkat tidak tersedia.
                    </p>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="capture-office-location" class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs font-bold text-sky-800 transition hover:bg-sky-100">
                            <i class="fa-solid fa-crosshairs mr-1.5" aria-hidden="true"></i>Ambil titik kantor
                        </button>
                        <button type="submit" id="save-office-location" disabled class="cursor-not-allowed rounded-xl bg-[#0F1E38] px-4 py-2.5 text-xs font-extrabold text-white opacity-50 transition">
                            <i class="fa-solid fa-floppy-disk mr-1.5" aria-hidden="true"></i>Simpan titik kantor
                        </button>
                    </div>

                    <p class="text-xs leading-relaxed text-slate-500">
                        Izinkan akses lokasi di browser. GPS paling baik digunakan di perangkat seluler dan halaman HTTPS.
                    </p>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-slate-800">GPS kurang akurat di dalam ruangan?</h3>
                                <p class="mt-0.5 text-xs text-slate-500">Pilih titik kantor di Google Maps, lalu salin koordinatnya ke sini.</p>
                            </div>
                            <a href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode($dudi->nama_dudi . ' ' . $dudi->alamat) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-sky-700 hover:underline">
                                Cari {{ $dudi->nama_dudi }} di Google Maps <i class="fa-solid fa-arrow-up-right-from-square ml-1" aria-hidden="true"></i>
                            </a>
                        </div>
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <label for="office-manual-coordinates" class="sr-only">Koordinat kantor dari Google Maps</label>
                            <input id="office-manual-coordinates" type="text" inputmode="decimal" autocomplete="off" placeholder="Contoh: -1.129800, 104.053100" class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs">
                            <button type="button" id="apply-office-manual-location" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-100">
                                Gunakan titik Maps
                            </button>
                        </div>
                    </div>
                </form>

                <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-white px-4 py-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">Peta area kantor</h3>
                            <p id="office-map-caption" class="mt-0.5 text-xs text-slate-500">Peta akan menampilkan pin setelah titik koordinat tersedia.</p>
                        </div>
                        <a id="office-map-open" href="#" target="_blank" rel="noopener noreferrer" class="hidden text-xs font-bold text-sky-700 hover:underline">
                            Buka di Google Maps <i class="fa-solid fa-arrow-up-right-from-square ml-1" aria-hidden="true"></i>
                        </a>
                    </div>
                    <div id="office-map-placeholder" class="flex min-h-56 flex-col items-center justify-center gap-2 px-5 py-8 text-center text-slate-500">
                        <i class="fa-regular fa-map text-3xl text-slate-400" aria-hidden="true"></i>
                        <p class="text-sm font-semibold">Titik kantor belum tersedia di peta</p>
                        <p class="max-w-md text-xs">Klik “Ambil titik kantor” atau masukkan koordinat untuk melihat peta lokasi.</p>
                    </div>
                    <iframe id="office-location-map" title="Peta lokasi kantor DUDI" class="hidden h-72 w-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            </section>

            @if (is_object($histories) && $histories->count() > 0)
                <section class="py-6" aria-labelledby="profile-history-heading">
                    <div class="mb-4">
                        <h2 id="profile-history-heading" class="text-base font-extrabold text-slate-900">Riwayat perubahan profil</h2>
                        <p class="mt-1 text-sm text-slate-500">Catatan perubahan profil mitra beserta waktu pembaruannya.</p>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach ($histories as $history)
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
                                <div class="flex flex-wrap justify-between gap-2 text-sm">
                                    <p class="font-bold text-slate-800">{{ $history->user?->name ?? 'Akun dihapus' }}</p>
                                    <time class="text-slate-500">{{ optional($history->created_at)->translatedFormat('d M Y, H:i') }}</time>
                                </div>
                                <ul class="mt-2 space-y-1 text-xs text-slate-600">
                                    @foreach (($history->changes ?? []) as $field => $change)
                                        <li><strong>{{ $fieldLabels[$field] ?? $field }}:</strong> {{ $change['before'] ?? '—' }} <span class="px-1">→</span> {{ $change['after'] ?? '—' }}</li>
                                    @endforeach
                                </ul>
                            </article>
                        @endforeach
                    </div>
                    @if (method_exists($histories, 'links'))
                        <div class="mt-4">{{ $histories->links() }}</div>
                    @endif
                </section>
            @endif

            <section class="py-6" aria-labelledby="security-heading">
                <div class="mb-5 flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                        <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h2 id="security-heading" class="text-base font-extrabold text-slate-900">Keamanan akun</h2>
                        <p class="text-sm text-slate-500">Gunakan kata sandi yang kuat dan tidak dibagikan.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('dudi.pengaturan.password') }}" data-disable-on-submit class="grid gap-4 text-sm sm:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <div class="sm:col-span-2">
                        <label for="current_password" class="mb-1.5 block font-bold text-slate-700">Kata sandi saat ini</label>
                        <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm sm:max-w-md">
                    </div>
                    <div>
                        <label for="password" class="mb-1.5 block font-bold text-slate-700">Kata sandi baru</label>
                        <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="password_confirmation" class="mb-1.5 block font-bold text-slate-700">Konfirmasi kata sandi baru</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold text-slate-800 hover:bg-slate-50">Perbarui kata sandi</button>
                    </div>
                </form>
            </section>
        </main>
    </div>

    <script>
    (() => {
        const MAX_ACCURACY = {{ (int) ($radiusMeters ?? 100) }};
        const form = document.getElementById('office-location-form');
        const captureBtn = document.getElementById('capture-office-location');
        const saveBtn = document.getElementById('save-office-location');
        const latInput = document.getElementById('office-latitude');
        const lngInput = document.getElementById('office-longitude');
        const accInput = document.getElementById('office-accuracy');
        const sourceInput = document.getElementById('office-location-source');
        const manualInput = document.getElementById('office-manual-coordinates');
        const applyManualBtn = document.getElementById('apply-office-manual-location');
        const statusEl = document.getElementById('office-location-status');
        const mapIframe = document.getElementById('office-location-map');
        const mapPlaceholder = document.getElementById('office-map-placeholder');
        const mapCaption = document.getElementById('office-map-caption');
        const mapOpenLink = document.getElementById('office-map-open');

        if (!form || !captureBtn || !saveBtn || !latInput || !lngInput) return;

        const parseCoord = (raw) => {
            const val = parseFloat(String(raw || '').trim().replace(',', '.'));
            return Number.isFinite(val) ? val : NaN;
        };

        const isValidLatLng = (lat, lng) =>
            Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;

        const clampAccuracy = (val) => {
            const num = Number(val);
            if (!Number.isFinite(num) || num < 0) return MAX_ACCURACY;
            return Math.min(MAX_ACCURACY, Math.round(num));
        };

        const updateMapPreview = (lat, lng) => {
            if (!mapIframe || !mapPlaceholder) return;
            if (!isValidLatLng(lat, lng)) {
                mapIframe.classList.add('hidden');
                mapIframe.removeAttribute('src');
                mapPlaceholder.classList.remove('hidden');
                if (mapOpenLink) mapOpenLink.classList.add('hidden');
                return;
            }
            const fixedLat = lat.toFixed(6);
            const fixedLng = lng.toFixed(6);
            mapIframe.src = `https://maps.google.com/maps?q=${encodeURIComponent(fixedLat + ',' + fixedLng)}&z=17&output=embed`;
            mapIframe.classList.remove('hidden');
            mapPlaceholder.classList.add('hidden');
            if (mapCaption) mapCaption.textContent = `Koordinat aktif: ${fixedLat}, ${fixedLng}`;
            if (mapOpenLink) {
                mapOpenLink.href = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(fixedLat + ',' + fixedLng)}`;
                mapOpenLink.classList.remove('hidden');
            }
        };

        const syncSaveButton = () => {
            const lat = parseCoord(latInput.value);
            const lng = parseCoord(lngInput.value);
            const valid = isValidLatLng(lat, lng);

            saveBtn.disabled = !valid;
            saveBtn.classList.toggle('cursor-not-allowed', !valid);
            saveBtn.classList.toggle('opacity-50', !valid);
            saveBtn.classList.toggle('hover:bg-sky-800', valid);
            updateMapPreview(lat, lng);
        };

        if (applyManualBtn && manualInput) {
            applyManualBtn.addEventListener('click', () => {
                const parts = String(manualInput.value || '').split(',').map((p) => p.trim());
                if (parts.length !== 2) {
                    if (statusEl) statusEl.textContent = 'Format koordinat harus dipisahkan koma, contoh: -1.129800, 104.053100.';
                    return;
                }
                const lat = parseCoord(parts[0]);
                const lng = parseCoord(parts[1]);
                if (!isValidLatLng(lat, lng)) {
                    if (statusEl) statusEl.textContent = 'Koordinat latitude atau longitude di luar rentang yang valid.';
                    return;
                }
                latInput.value = lat.toFixed(6);
                lngInput.value = lng.toFixed(6);
                if (sourceInput) sourceInput.value = 'google_maps';
                if (statusEl) statusEl.textContent = `Koordinat Google Maps diterapkan (${latInput.value}, ${lngInput.value}). Klik “Simpan titik kantor”.`;
                syncSaveButton();
            });
        }

        form.addEventListener('submit', () => {
            if (latInput.value) latInput.value = String(latInput.value).trim().replace(',', '.');
            if (lngInput.value) lngInput.value = String(lngInput.value).trim().replace(',', '.');
            if (accInput) {
                accInput.value = String(clampAccuracy(accInput.value));
            }
        });

        latInput.addEventListener('input', syncSaveButton);
        lngInput.addEventListener('input', syncSaveButton);
        if (accInput) {
            accInput.addEventListener('input', () => {
                if (accInput.value !== '') {
                    accInput.value = String(clampAccuracy(accInput.value));
                }
            });
        }

        captureBtn.addEventListener('click', () => {
            if (!navigator.geolocation) {
                if (statusEl) statusEl.textContent = 'Browser tidak mendukung GPS/Geolocation. Silakan ketik latitude & longitude manual.';
                syncSaveButton();
                return;
            }

            if (statusEl) statusEl.textContent = 'Sedang mengambil koordinat perangkat...';
            captureBtn.disabled = true;

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    captureBtn.disabled = false;
                    const { latitude, longitude, accuracy } = pos.coords;
                    const rawAccuracy = Math.round(accuracy);
                    latInput.value = latitude.toFixed(6);
                    lngInput.value = longitude.toFixed(6);
                    if (sourceInput) sourceInput.value = 'gps';
                    if (accInput) {
                        accInput.value = String(clampAccuracy(rawAccuracy));
                    }
                    if (statusEl) {
                        const accNote = rawAccuracy > MAX_ACCURACY
                            ? `akurasi GPS asli ±${rawAccuracy} m, disesuaikan ke maks. ${MAX_ACCURACY} m untuk validasi`
                            : `akurasi ±${rawAccuracy} m`;
                        statusEl.textContent = `Koordinat terbaca (${latInput.value}, ${lngInput.value}, ${accNote}). Klik “Simpan titik kantor”.`;
                    }
                    syncSaveButton();
                },
                (err) => {
                    captureBtn.disabled = false;
                    if (statusEl) {
                        if (err.code === err.PERMISSION_DENIED) {
                            statusEl.textContent = 'Izin lokasi ditolak di browser. Aktifkan izin lokasi atau isi latitude & longitude manual.';
                        } else if (err.code === err.TIMEOUT) {
                            statusEl.textContent = 'Permintaan GPS habis waktu. Coba lagi atau ketik latitude & longitude manual.';
                        } else {
                            statusEl.textContent = 'Gagal membaca GPS perangkat. Ketik latitude & longitude secara manual lalu klik “Simpan titik kantor”.';
                        }
                    }
                    syncSaveButton();
                },
                { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
            );
        });

        syncSaveButton();
    })();
    </script>
@endsection