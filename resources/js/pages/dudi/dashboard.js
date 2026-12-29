document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-disable-on-submit')) {
        return;
    }

    const submitButton = event.submitter ?? form.querySelector('button[type="submit"]');

    if (!(submitButton instanceof HTMLButtonElement)) {
        return;
    }

    submitButton.disabled = true;
    submitButton.setAttribute('aria-disabled', 'true');
    submitButton.classList.add('cursor-wait', 'opacity-70');
});

const officeLocationButton = document.getElementById('capture-office-location');
const officeLocationForm = document.getElementById('office-location-form');
const officeLocationPanel = document.getElementById('office-location-panel');
const officeLocationMap = document.getElementById('office-location-map');
const officeMapPlaceholder = document.getElementById('office-map-placeholder');
const officeMapCaption = document.getElementById('office-map-caption');
const officeMapOpen = document.getElementById('office-map-open');
const manualCoordinatesInput = document.getElementById('office-manual-coordinates');
const manualLocationButton = document.getElementById('apply-office-manual-location');

const showOfficeLocationOnMap = (latitude, longitude, accuracy = null, isSaved = false) => {
    if (!officeLocationMap || !officeMapPlaceholder || !officeMapOpen || !officeMapCaption) {
        return;
    }

    const lat = Number(latitude);
    const lon = Number(longitude);

    if (!Number.isFinite(lat) || !Number.isFinite(lon)) {
        return;
    }

    const coordinates = `${lat.toFixed(7)}%2C${lon.toFixed(7)}`;
    const mapUrl = `https://maps.google.com/maps?q=${coordinates}&z=17&output=embed`;
    const openUrl = `https://www.google.com/maps/search/?api=1&query=${coordinates}`;

    officeLocationMap.src = mapUrl;
    officeLocationMap.classList.remove('hidden');
    officeMapPlaceholder.classList.add('hidden');
    officeMapOpen.href = openUrl;
    officeMapOpen.textContent = 'Buka di Google Maps';
    officeMapOpen.classList.remove('hidden');
    officeMapCaption.textContent = isSaved
        ? `Pin tetap tersimpan · ${lat.toFixed(6)}, ${lon.toFixed(6)}${accuracy !== null ? ` · akurasi GPS ±${Math.round(Number(accuracy))} m` : ''}`
        : `Pratinjau titik GPS · ${lat.toFixed(6)}, ${lon.toFixed(6)}${accuracy !== null ? ` · akurasi ±${Math.round(Number(accuracy))} m` : ''}. Simpan agar menjadi titik tetap.`;
};

if (officeLocationPanel?.dataset.savedLatitude && officeLocationPanel?.dataset.savedLongitude) {
    showOfficeLocationOnMap(
        officeLocationPanel.dataset.savedLatitude,
        officeLocationPanel.dataset.savedLongitude,
        officeLocationPanel.dataset.savedAccuracy || null,
        true,
    );
}

manualLocationButton?.addEventListener('click', () => {
    const status = document.getElementById('office-location-status');
    const saveButton = document.getElementById('save-office-location');
    const coordinates = manualCoordinatesInput.value.trim().match(/^(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)$/);

    if (!coordinates) {
        status.textContent = 'Koordinat tidak sesuai format. Tempel dua angka dari Google Maps, dipisahkan koma.';
        return;
    }

    const latitude = Number(coordinates[1]);
    const longitude = Number(coordinates[2]);

    if (latitude < -90 || latitude > 90 || longitude < -180 || longitude > 180) {
        status.textContent = 'Koordinat berada di luar rentang yang valid.';
        return;
    }

    document.getElementById('office-latitude').value = latitude;
    document.getElementById('office-longitude').value = longitude;
    document.getElementById('office-accuracy').value = '';
    document.getElementById('office-location-source').value = 'google_maps';
    status.textContent = `Koordinat Google Maps ${latitude.toFixed(6)}, ${longitude.toFixed(6)} dipilih. Periksa pin pada peta, lalu simpan jika sudah tepat.`;
    showOfficeLocationOnMap(latitude, longitude);
    saveButton.disabled = false;
    saveButton.classList.remove('cursor-not-allowed', 'opacity-50');
    saveButton.classList.add('hover:bg-sky-800');
});

officeLocationButton?.addEventListener('click', () => {
    const status = document.getElementById('office-location-status');
    const saveButton = document.getElementById('save-office-location');

    if (!navigator.geolocation) {
        status.textContent = 'Browser ini tidak mendukung pembacaan lokasi.';
        return;
    }

    officeLocationButton.disabled = true;
    saveButton.disabled = true;
    saveButton.classList.add('cursor-not-allowed', 'opacity-50');
    saveButton.classList.remove('hover:bg-sky-800');
    document.getElementById('office-latitude').value = '';
    document.getElementById('office-longitude').value = '';
    document.getElementById('office-accuracy').value = '';
    document.getElementById('office-location-source').value = 'gps';
    status.textContent = 'Mencari koordinat kantor...';

    navigator.geolocation.getCurrentPosition((position) => {
        const maxAccuracy = Number(officeLocationPanel?.dataset.maxAccuracy || 100);

        if (position.coords.accuracy > maxAccuracy) {
            status.textContent = `Akurasi GPS ±${Math.round(position.coords.accuracy)} meter masih terlalu rendah. Maksimal ${maxAccuracy} meter; coba lagi di dekat jendela atau pilih titik kantor dari Google Maps di bawah.`;
            officeLocationButton.disabled = false;
            return;
        }

        document.getElementById('office-latitude').value = position.coords.latitude;
        document.getElementById('office-longitude').value = position.coords.longitude;
        document.getElementById('office-accuracy').value = position.coords.accuracy;
        document.getElementById('office-location-source').value = 'gps';
        status.textContent = `Koordinat terbaca ${position.coords.latitude.toFixed(6)}, ${position.coords.longitude.toFixed(6)} · akurasi GPS ±${Math.round(position.coords.accuracy)} meter. Pastikan Anda sedang di kantor sebelum menyimpan.`;
        showOfficeLocationOnMap(position.coords.latitude, position.coords.longitude, position.coords.accuracy);
        saveButton.disabled = false;
        saveButton.classList.remove('cursor-not-allowed', 'opacity-50');
        saveButton.classList.add('hover:bg-sky-800');
        officeLocationButton.disabled = false;
    }, (error) => {
        const errorMessages = {
            1: 'Izin lokasi ditolak. Izinkan lokasi pada browser lalu coba lagi.',
            2: 'Lokasi tidak tersedia. Coba aktifkan GPS atau gunakan perangkat lain.',
            3: 'Pencarian lokasi melewati batas waktu. Coba lagi di luar ruangan.',
        };
        status.textContent = `${errorMessages[error.code] ?? 'Lokasi kantor gagal dibaca. Coba lagi.'} Atau pilih titik kantor dari Google Maps di bawah.`;
        officeLocationButton.disabled = false;
    }, { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 });
});

officeLocationForm?.addEventListener('submit', (event) => {
    const latitude = document.getElementById('office-latitude').value;
    const longitude = document.getElementById('office-longitude').value;

    if (!latitude || !longitude) {
        event.preventDefault();
        document.getElementById('office-location-status').textContent = 'Ambil koordinat kantor terlebih dahulu.';
    }
});

