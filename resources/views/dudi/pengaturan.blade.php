@extends('layouts.dudi')

@section('title', 'Pengaturan DUDI - PKL.ID')

@section('content')
    @php
        $histories = $profileHistories ?? collect();
    @endphp

    <div class="mx-auto max-w-5xl space-y-5">
        <div>
            <p class="text-xs font-semibold text-slate-500">DUDI <span class="px-1">/</span> Pengaturan</p>
            <h1 class="mt-1 text-2xl font-black text-slate-900">Pengaturan Akun &amp; Mitra</h1>
            <p class="mt-1 text-sm text-slate-500">Perbarui profil pembimbing, informasi tempat PKL, titik lokasi kantor, dan keamanan akun.</p>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="space-y-1 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-5 flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                    <i class="fa-solid fa-building-user" aria-hidden="true"></i>
                </span>
                <div>
                    <h2 class="text-sm font-black text-slate-900">Profil pembimbing dan mitra</h2>
                    <p class="text-xs text-slate-500">Informasi ini digunakan di portal PKL.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('dudi.pengaturan.update') }}" data-disable-on-submit class="grid gap-4 sm:grid-cols-2">
                @csrf
                @method('PUT')
                <div>
                    <label for="name" class="mb-1.5 block text-xs font-bold text-slate-700">Nama pembimbing</label>
                    <input id="name" name="name" value="{{ old('name', $user->name ?? '') }}" required maxlength="255" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="nama_dudi" class="mb-1.5 block text-xs font-bold text-slate-700">Nama mitra DUDI</label>
                    <input id="nama_dudi" name="nama_dudi" value="{{ old('nama_dudi', $dudi->nama_dudi) }}" required maxlength="255" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="pimpinan" class="mb-1.5 block text-xs font-bold text-slate-700">Pimpinan mitra <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="pimpinan" name="pimpinan" value="{{ old('pimpinan', $dudi->pimpinan) }}" maxlength="255" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="kontak" class="mb-1.5 block text-xs font-bold text-slate-700">Kontak mitra <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="kontak" name="kontak" value="{{ old('kontak', $dudi->kontak) }}" maxlength="50" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label for="alamat" class="mb-1.5 block text-xs font-bold text-slate-700">Alamat mitra</label>
                    <textarea id="alamat" name="alamat" required maxlength="5000" rows="3" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">{{ old('alamat', $dudi->alamat) }}</textarea>
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="rounded-xl bg-[#0F1E38] px-4 py-2.5 text-xs font-extrabold text-white hover:bg-sky-800">
                        <i class="fa-solid fa-floppy-disk mr-1.5" aria-hidden="true"></i>Simpan profil
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-sky-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-4 flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                    <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i>
                </span>
                <div>
                    <h2 class="text-sm font-black text-slate-900">Titik kantor untuk radar &amp; presensi</h2>
                    <p class="text-xs text-slate-500">Simpan titik ini saat berada di kantor DUDI. Radius kerja dan presensi siswa dibatasi dalam radius maksimal {{ $radiusMeters ?? 100 }} meter.</p>
                </div>
            </div>

            @if ($officeLocation)
                <p class="mb-3 rounded-xl bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800">
                    Titik kantor tersimpan: {{ number_format((float) $officeLocation->latitude, 6) }}, {{ number_format((float) $officeLocation->longitude, 6) }}
                    @if (isset($officeLocation->accuracy_meters) && $officeLocation->accuracy_meters !== null)
                        · Akurasi GPS ±{{ number_format((float) $officeLocation->accuracy_meters, 0) }} m
                    @elseif (isset($officeLocation->radius_meters) && $officeLocation->radius_meters !== null)
                        · Radius {{ (int) $officeLocation->radius_meters }} m
                    @endif
                </p>
            @else
                <p class="mb-3 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800">Titik kantor belum disimpan. Tetapkan koordinat kantor agar radar dan validasi presensi siswa memiliki titik acuan.</p>
            @endif

            <form id="office-location-form" method="POST" action="{{ route('dudi.pengaturan.lokasi') }}" class="space-y-3">
                @csrf
                @method('PUT')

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

                <p id="office-location-status" role="status" class="text-xs text-slate-600">Tekan “Ambil titik kantor” atau isi latitude &amp; longitude secara manual jika GPS perangkat tidak tersedia.</p>

                <div class="flex flex-wrap gap-2">
                    <button type="button" id="capture-office-location" class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs font-bold text-sky-800 hover:bg-sky-100">
                        <i class="fa-solid fa-crosshairs mr-1.5" aria-hidden="true"></i>Ambil titik kantor
                    </button>
                    <button type="submit" id="save-office-location" disabled class="cursor-not-allowed rounded-xl bg-[#0F1E38] px-4 py-2.5 text-xs font-extrabold text-white opacity-50 transition">
                        <i class="fa-solid fa-floppy-disk mr-1.5" aria-hidden="true"></i>Simpan titik kantor
                    </button>
                </div>

                <p class="text-[10px] text-slate-500">Izinkan akses lokasi di browser. GPS paling baik digunakan di perangkat seluler dan halaman HTTPS.</p>
            </form>
        </section>

        @if (is_object($histories) && $histories->count() > 0)
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5">
                    <h2 class="text-sm font-black text-slate-900">Riwayat perubahan profil</h2>
                    <p class="mt-1 text-xs text-slate-500">Catatan perubahan menyimpan siapa yang mengubah profil mitra dan kapan.</p>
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
                            <div class="flex flex-wrap justify-between gap-2 text-xs">
                                <p class="font-bold text-slate-800">{{ $history->user?->name ?? 'Akun dihapus' }}</p>
                                <time class="text-slate-500">{{ optional($history->created_at)->translatedFormat('d M Y, H:i') }}</time>
                            </div>
                            <ul class="mt-2 space-y-1 text-[11px] text-slate-600">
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

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-5 flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                </span>
                <div>
                    <h2 class="text-sm font-black text-slate-900">Keamanan akun</h2>
                    <p class="text-xs text-slate-500">Gunakan kata sandi yang kuat dan tidak dibagikan.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('dudi.pengaturan.password') }}" data-disable-on-submit class="grid gap-4 sm:grid-cols-2">
                @csrf
                @method('PUT')
                <div class="sm:col-span-2">
                    <label for="current_password" class="mb-1.5 block text-xs font-bold text-slate-700">Kata sandi saat ini</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm sm:max-w-md">
                </div>
                <div>
                    <label for="password" class="mb-1.5 block text-xs font-bold text-slate-700">Kata sandi baru</label>
                    <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="password_confirmation" class="mb-1.5 block text-xs font-bold text-slate-700">Konfirmasi kata sandi baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold text-slate-800 hover:bg-slate-50">Perbarui kata sandi</button>
                </div>
            </form>
        </section>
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
        const statusEl = document.getElementById('office-location-status');

        if (!form || !captureBtn || !saveBtn || !latInput || !lngInput) return;

        const clampAccuracy = (val) => {
            const num = Number(val);
            if (!Number.isFinite(num) || num < 0) return MAX_ACCURACY;
            return Math.min(MAX_ACCURACY, Math.round(num));
        };

        const syncSaveButton = () => {
            const lat = parseFloat(String(latInput.value || '').trim().replace(',', '.'));
            const lng = parseFloat(String(lngInput.value || '').trim().replace(',', '.'));
            const valid = Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;

            saveBtn.disabled = !valid;
            saveBtn.classList.toggle('cursor-not-allowed', !valid);
            saveBtn.classList.toggle('opacity-50', !valid);
            saveBtn.classList.toggle('hover:bg-sky-800', valid);
        };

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