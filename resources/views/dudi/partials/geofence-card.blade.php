{{-- Letakkan / include file ini di halaman resources/views/dudi/pengaturan.blade.php --}}
<div class="card border-0 shadow-sm rounded-4 p-4 mt-4" id="geofence-card">
    <div class="d-flex align-items-start gap-3 mb-3">
        <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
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

    @if(session('success_geofence'))
        <div class="alert alert-success py-2 px-3 small mb-3">
            {{ session('success_geofence') }}
        </div>
    @endif

    @if($errors->has('latitude') || $errors->has('longitude'))
        <div class="alert alert-danger py-2 px-3 small mb-3">
            {{ $errors->first('latitude') ?: $errors->first('longitude') }}
        </div>
    @endif

    @php
        $latSaved = old('latitude', $dudi->latitude ?? null);
        $lngSaved = old('longitude', $dudi->longitude ?? null);
    @endphp

    @if(empty($latSaved) || empty($lngSaved))
        <div id="status-geofence" class="alert alert-warning py-2 px-3 small mb-3">
            Titik kantor belum disimpan. Siswa belum dapat mengirim presensi hadir sampai titik ini ditetapkan.
        </div>
    @else
        <div id="status-geofence" class="alert alert-success py-2 px-3 small mb-3">
            Titik kantor aktif: <strong>{{ $latSaved }}, {{ $lngSaved }}</strong> (Radius presensi: 5 meter).
        </div>
    @endif

    <form action="{{ route('dudi.pengaturan.geofence') }}" method="POST" id="form-geofence">
        @csrf
        @method('PUT')

        <p class="small text-secondary mb-2">
            Ambil koordinat dari perangkat saat berada tepat di kantor DUDI.
        </p>

        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label for="geofence_latitude" class="form-label small text-muted mb-1">Latitude</label>
                <input type="text"
                       name="latitude"
                       id="geofence_latitude"
                       class="form-control form-control-sm"
                       value="{{ $latSaved }}"
                       placeholder="Contoh: -6.1753924"
                       required>
            </div>
            <div class="col-md-6">
                <label for="geofence_longitude" class="form-label small text-muted mb-1">Longitude</label>
                <input type="text"
                       name="longitude"
                       id="geofence_longitude"
                       class="form-control form-control-sm"
                       value="{{ $lngSaved }}"
                       placeholder="Contoh: 106.8271528"
                       required>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-2">
            <button type="button" id="btn-ambil-titik" class="btn btn-outline-primary btn-sm px-3 d-inline-flex align-items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M8 1a.5.5 0 0 1 .5.5v1.025a5.5 5.5 0 0 1 4.975 4.975H14.5a.5.5 0 0 1 0 1h-1.025a5.5 5.5 0 0 1-4.975 4.975V14.5a.5.5 0 0 1-1 0v-1.025a5.5 5.5 0 0 1-4.975-4.975H1.5a.5.5 0 0 1 0-1h1.025A5.5 5.5 0 0 1 7.5 2.525V1.5A.5.5 0 0 1 8 1m0 2.5a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9M8 6a2 2 0 1 1 0 4 2 2 0 0 1 0-4"/>
                </svg>
                <span id="btn-ambil-text">Ambil titik kantor</span>
            </button>

            <button type="submit"
                    id="btn-simpan-titik"
                    class="btn {{ (!empty($latSaved) && !empty($lngSaved)) ? 'btn-dark' : 'btn-secondary' }} btn-sm px-3 d-inline-flex align-items-center gap-2"
                    {{ (empty($latSaved) || empty($lngSaved)) ? 'disabled' : '' }}>
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M2 1a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1H9.5a1 1 0 0 0-1 1v7.293l2.646-2.647a.5.5 0 0 1 .708.708l-3.5 3.5a.5.5 0 0 1-.708 0l-3.5-3.5a.5.5 0 1 1 .708-.708L7.5 9.293V2a2 2 0 0 1 2-2H14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V2a2 2 0 0 1 2-2h2.5a.5.5 0 0 1 0 1z"/>
                </svg>
                <span>Simpan titik kantor</span>
            </button>
        </div>

        <small class="text-muted d-block">
            Izinkan akses lokasi di browser. GPS paling baik digunakan di perangkat seluler dan halaman HTTPS.
        </small>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnAmbil = document.getElementById('btn-ambil-titik');
    const btnAmbilText = document.getElementById('btn-ambil-text');
    const btnSimpan = document.getElementById('btn-simpan-titik');
    const inputLat = document.getElementById('geofence_latitude');
    const inputLng = document.getElementById('geofence_longitude');
    const statusBox = document.getElementById('status-geofence');

    if (!btnAmbil || !btnSimpan || !inputLat || !inputLng) return;

    function syncSaveButton() {
        const latVal = parseFloat(inputLat.value.trim());
        const lngVal = parseFloat(inputLng.value.trim());
        const valid = !isNaN(latVal) && !isNaN(lngVal) && latVal >= -90 && latVal <= 90 && lngVal >= -180 && lngVal <= 180;

        btnSimpan.disabled = !valid;
        if (valid) {
            btnSimpan.classList.remove('btn-secondary');
            btnSimpan.classList.add('btn-dark');
        } else {
            btnSimpan.classList.remove('btn-dark');
            btnSimpan.classList.add('btn-secondary');
        }
    }

    inputLat.addEventListener('input', syncSaveButton);
    inputLng.addEventListener('input', syncSaveButton);

    function onSuccess(position) {
        const lat = position.coords.latitude.toFixed(7);
        const lng = position.coords.longitude.toFixed(7);
        const acc = Math.round(position.coords.accuracy || 0);

        inputLat.value = lat;
        inputLng.value = lng;
        syncSaveButton();

        statusBox.className = 'alert alert-info py-2 px-3 small mb-3';
        statusBox.innerHTML = `Koordinat ditemukan: <strong>${lat}, ${lng}</strong> (akurasi ±${acc}m). Klik <strong>Simpan titik kantor</strong> untuk menyimpan.`;

        btnAmbil.disabled = false;
        btnAmbilText.textContent = 'Ambil titik kantor';
    }

    function onError(error) {
        let reason = 'Gagal membaca lokasi perangkat.';
        if (error && error.code === 1) {
            reason = 'Izin lokasi ditolak oleh browser. Klik ikon gembok/pengaturan di sebelah URL lalu izinkan Location.';
        } else if (error && error.code === 2) {
            reason = 'Sinyal lokasi tidak tersedia dari perangkat ini.';
        } else if (error && error.code === 3) {
            reason = 'Waktu pencarian GPS habis (timeout).';
        }

        statusBox.className = 'alert alert-danger py-2 px-3 small mb-3';
        statusBox.textContent = reason + ' Anda juga dapat mengisi Latitude dan Longitude secara manual dari Google Maps.';

        btnAmbil.disabled = false;
        btnAmbilText.textContent = 'Ambil titik kantor';
    }

    btnAmbil.addEventListener('click', function () {
        if (!navigator.geolocation) {
            statusBox.className = 'alert alert-danger py-2 px-3 small mb-3';
            statusBox.textContent = 'Browser tidak mendukung fitur Geolocation.';
            return;
        }

        btnAmbil.disabled = true;
        btnAmbilText.textContent = 'Mengambil koordinat...';

        // Coba akurasi tinggi terlebih dahulu; jika gagal/timeout di PC/laptop, fallback ke mode standar
        navigator.geolocation.getCurrentPosition(
            onSuccess,
            function () {
                navigator.geolocation.getCurrentPosition(
                    onSuccess,
                    onError,
                    { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 }
                );
            },
            { enableHighAccuracy: true, timeout: 6000, maximumAge: 0 }
        );
    });
});
</script>
