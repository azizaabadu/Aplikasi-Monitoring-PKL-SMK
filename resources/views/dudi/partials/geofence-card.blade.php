{{-- Komponen Perbaikan: Titik Kantor Geofence Presensi DUDI --}}
{{-- Pasang di resources/views/dudi/pengaturan.blade.php dengan: @include('dudi.partials.geofence-card', ['dudi' => $dudi ?? null]) --}}
@php
    $userAuth = auth()->user();
    $dudiData = $dudi ?? ($userAuth->dudi ?? null);

    if (!$dudiData && \Illuminate\Support\Facades\Schema::hasTable('dudis')) {
        $q = \Illuminate\Support\Facades\DB::table('dudis');
        if (\Illuminate\Support\Facades\Schema::hasColumn('dudis', 'user_id')) {
            $q->where('user_id', $userAuth->id);
        } elseif (\Illuminate\Support\Facades\Schema::hasColumn('dudis', 'pembimbing_id')) {
            $q->where('pembimbing_id', $userAuth->id);
        }
        $dudiData = $q->first();
    }

    $latSaved = old('latitude', $dudiData->latitude ?? '');
    $lngSaved = old('longitude', $dudiData->longitude ?? '');
    $hasCoords = !empty($latSaved) && !empty($lngSaved);
    $saveUrl = \Illuminate\Support\Facades\Route::has('dudi.pengaturan.geofence')
        ? route('dudi.pengaturan.geofence')
        : url('/dudi/pengaturan/geofence');
@endphp

<div class="card border-0 shadow-sm rounded-4 p-4 mt-4" id="geofence-card-wrapper" data-save-url="{{ $saveUrl }}">
    <div class="d-flex align-items-start gap-3 mb-3">
        <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; flex-shrink: 0;">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                <path d="M8 16s6-5.686 6-10A6 6 0 0 0 2 6c0 4.314 6 10 6 10m0-7a3 3 0 1 1 0-6 3 3 0 0 1 0 6"/>
            </svg>
        </div>
        <div>
            <h6 class="fw-bold mb-1">Titik kantor untuk geofence presensi</h6>
            <p class="text-muted small mb-0">
                Simpan titik ini saat berada di kantor DUDI. Presensi hadir siswa hanya dapat dikirim dalam radius maksimal 5 meter.
            </p>
        </div>
    </div>

    <div id="status-geofence" class="alert {{ $hasCoords ? 'alert-success' : 'alert-warning' }} py-2 px-3 small mb-3">
        @if($hasCoords)
            Titik kantor aktif: <strong>{{ $latSaved }}, {{ $lngSaved }}</strong> (Radius presensi: 5 meter).
        @else
            Titik kantor belum disimpan. Siswa belum dapat mengirim presensi hadir sampai titik ini ditetapkan.
        @endif
    </div>

    <p class="small text-secondary mb-2">
        Ambil koordinat dari perangkat saat berada tepat di kantor DUDI.
    </p>

    <div class="row g-2 mb-3">
        <div class="col-md-6">
            <label for="geofence_latitude" class="form-label small text-muted mb-1">Latitude</label>
            <input type="text"
                   id="geofence_latitude"
                   class="form-control form-control-sm"
                   value="{{ $latSaved }}"
                   placeholder="-6.1753924"
                   autocomplete="off">
        </div>
        <div class="col-md-6">
            <label for="geofence_longitude" class="form-label small text-muted mb-1">Longitude</label>
            <input type="text"
                   id="geofence_longitude"
                   class="form-control form-control-sm"
                   value="{{ $lngSaved }}"
                   placeholder="106.8271528"
                   autocomplete="off">
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-2">
        <button type="button" id="btn-ambil-titik" class="btn btn-outline-primary btn-sm px-3 d-inline-flex align-items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16">
                <path d="M8 1a.5.5 0 0 1 .5.5v1.025a5.5 5.5 0 0 1 4.975 4.975H14.5a.5.5 0 0 1 0 1h-1.025a5.5 5.5 0 0 1-4.975 4.975V14.5a.5.5 0 0 1-1 0v-1.025a5.5 5.5 0 0 1-4.975-4.975H1.5a.5.5 0 0 1 0-1h1.025A5.5 5.5 0 0 1 7.5 2.525V1.5A.5.5 0 0 1 8 1m0 2.5a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9M8 6a2 2 0 1 1 0 4 2 2 0 0 1 0-4"/>
            </svg>
            <span id="btn-ambil-text">Ambil titik kantor</span>
        </button>

        <button type="button"
                id="btn-simpan-titik"
                class="btn {{ $hasCoords ? 'btn-dark' : 'btn-secondary' }} btn-sm px-3 d-inline-flex align-items-center gap-2"
                {{ $hasCoords ? '' : 'disabled' }}>
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16">
                <path d="M2 1a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1H9.5a1 1 0 0 0-1 1v7.293l2.646-2.647a.5.5 0 0 1 .708.708l-3.5 3.5a.5.5 0 0 1-.708 0l-3.5-3.5a.5.5 0 1 1 .708-.708L7.5 9.293V2a2 2 0 0 1 2-2H14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V2a2 2 0 0 1 2-2h2.5a.5.5 0 0 1 0 1z"/>
            </svg>
            <span id="btn-simpan-text">Simpan titik kantor</span>
        </button>
    </div>

    <small class="text-muted d-block">
        Izinkan akses lokasi di browser. GPS paling baik digunakan di perangkat seluler dan halaman HTTPS.
    </small>
</div>

<script>
(function () {
    function initGeofenceCard() {
        const wrapper = document.getElementById('geofence-card-wrapper');
        if (!wrapper || wrapper.dataset.initialized === '1') return;
        wrapper.dataset.initialized = '1';

        const btnAmbil = document.getElementById('btn-ambil-titik');
        const btnAmbilText = document.getElementById('btn-ambil-text');
        const btnSimpan = document.getElementById('btn-simpan-titik');
        const btnSimpanText = document.getElementById('btn-simpan-text');
        const inputLat = document.getElementById('geofence_latitude');
        const inputLng = document.getElementById('geofence_longitude');
        const statusBox = document.getElementById('status-geofence');
        const saveUrl = wrapper.dataset.saveUrl;

        function isValidCoords() {
            const lat = parseFloat(inputLat.value.trim());
            const lng = parseFloat(inputLng.value.trim());
            return !isNaN(lat) && !isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;
        }

        function syncSaveButton() {
            const valid = isValidCoords();
            btnSimpan.disabled = !valid;
            btnSimpan.classList.toggle('btn-dark', valid);
            btnSimpan.classList.toggle('btn-secondary', !valid);
        }

        inputLat.addEventListener('input', syncSaveButton);
        inputLng.addEventListener('input', syncSaveButton);

        function onLocationSuccess(pos) {
            const lat = pos.coords.latitude.toFixed(7);
            const lng = pos.coords.longitude.toFixed(7);
            const acc = Math.round(pos.coords.accuracy || 0);

            inputLat.value = lat;
            inputLng.value = lng;
            syncSaveButton();

            statusBox.className = 'alert alert-info py-2 px-3 small mb-3';
            statusBox.innerHTML = 'Koordinat ditemukan: <strong>' + lat + ', ' + lng + '</strong> (akurasi ±' + acc + 'm). Klik <strong>Simpan titik kantor</strong> untuk menyimpan.';

            btnAmbil.disabled = false;
            btnAmbilText.textContent = 'Ambil titik kantor';
        }

        function onLocationError(err) {
            let msg = 'Gagal mengambil koordinat dari perangkat.';
            if (err && err.code === 1) {
                msg = 'Izin lokasi ditolak browser. Klik ikon pengaturan di sebelah kiri URL lalu ubah Location menjadi Allow.';
            } else if (err && err.code === 2) {
                msg = 'Lokasi perangkat tidak tersedia (pastikan Location Services Windows/HP aktif).';
            } else if (err && err.code === 3) {
                msg = 'Waktu pencarian lokasi habis (timeout).';
            }

            statusBox.className = 'alert alert-danger py-2 px-3 small mb-3';
            statusBox.textContent = msg + ' Anda tetap bisa menyalin Latitude & Longitude dari Google Maps ke kolom di atas lalu klik Simpan.';

            btnAmbil.disabled = false;
            btnAmbilText.textContent = 'Ambil titik kantor';
        }

        btnAmbil.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();

            if (!navigator.geolocation) {
                statusBox.className = 'alert alert-danger py-2 px-3 small mb-3';
                statusBox.textContent = 'Browser tidak mendukung Geolocation. Silakan isi Latitude & Longitude secara manual.';
                return;
            }

            btnAmbil.disabled = true;
            btnAmbilText.textContent = 'Mengambil koordinat...';

            navigator.geolocation.getCurrentPosition(
                onLocationSuccess,
                function () {
                    navigator.geolocation.getCurrentPosition(
                        onLocationSuccess,
                        onLocationError,
                        { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 }
                    );
                },
                { enableHighAccuracy: true, timeout: 6000, maximumAge: 0 }
            );
        });

        btnSimpan.addEventListener('click', async function (e) {
            e.preventDefault();
            e.stopPropagation();

            if (!isValidCoords()) return;

            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const csrfInput = document.querySelector('input[name="_token"]');
            const token = csrfMeta ? csrfMeta.getAttribute('content') : (csrfInput ? csrfInput.value : '');

            btnSimpan.disabled = true;
            btnSimpanText.textContent = 'Menyimpan...';

            try {
                const response = await fetch(saveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify({
                        _method: 'PUT',
                        latitude: inputLat.value.trim(),
                        longitude: inputLng.value.trim()
                    })
                });

                const data = await response.json().catch(() => ({}));

                if (response.ok) {
                    statusBox.className = 'alert alert-success py-2 px-3 small mb-3';
                    statusBox.innerHTML = 'Titik kantor aktif: <strong>' + inputLat.value.trim() + ', ' + inputLng.value.trim() + '</strong> (Radius presensi: 5 meter).';
                } else {
                    const errorMsg = data.message || 'Gagal menyimpan koordinat ke server.';
                    statusBox.className = 'alert alert-danger py-2 px-3 small mb-3';
                    statusBox.textContent = errorMsg;
                }
            } catch (err) {
                statusBox.className = 'alert alert-danger py-2 px-3 small mb-3';
                statusBox.textContent = 'Terjadi kesalahan jaringan saat menyimpan titik kantor.';
            } finally {
                btnSimpan.disabled = false;
                btnSimpanText.textContent = 'Simpan titik kantor';
                syncSaveButton();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initGeofenceCard);
    } else {
        initGeofenceCard();
    }
})();
</script>
