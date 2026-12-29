const LOCATION_READING_KEY = 'student-geofence-reading';
const radar = document.getElementById('student-geofence-radar');
const scanLocationButton = document.getElementById('scan-student-location');
const radiusMeters = Number(radar?.dataset.radiusMeters ?? 100);
const locationStatus = document.getElementById('logbook-location-status');
let currentLocationReading = readStoredLocation();

function readStoredLocation() {
    try {
        const storedReading = JSON.parse(sessionStorage.getItem(LOCATION_READING_KEY) ?? 'null');

        return storedReading && Date.now() - storedReading.checkedAt <= 60000 ? storedReading : null;
    } catch {
        return null;
    }
}

function distanceBetweenCoordinates(latitudeA, longitudeA, latitudeB, longitudeB) {
    const earthRadiusMeters = 6371000;
    const latitudeDelta = (latitudeB - latitudeA) * Math.PI / 180;
    const longitudeDelta = (longitudeB - longitudeA) * Math.PI / 180;
    const value = Math.sin(latitudeDelta / 2) ** 2
        + Math.cos(latitudeA * Math.PI / 180) * Math.cos(latitudeB * Math.PI / 180)
        * Math.sin(longitudeDelta / 2) ** 2;

    return earthRadiusMeters * 2 * Math.atan2(Math.sqrt(value), Math.sqrt(1 - value));
}

function writeLocationToForms(reading) {
    document.querySelectorAll('#createLogbookForm, #editForm').forEach((form) => {
        form.querySelector('[name="latitude"]').value = reading?.insideZone ? reading.latitude : '';
        form.querySelector('[name="longitude"]').value = reading?.insideZone ? reading.longitude : '';
        form.querySelector('[name="accuracy_meters"]').value = reading?.insideZone ? reading.accuracy : '';
        form.querySelector('[name="location_checked_at"]').value = reading?.insideZone ? Math.floor(reading.checkedAt / 1000) : '';
    });
}

function updateLogbookLocationStatus() {
    if (!locationStatus) {
        return;
    }

    const message = locationStatus.querySelector('span');
    const isValidReading = currentLocationReading?.insideZone
        && Date.now() - currentLocationReading.checkedAt <= 60000;

    message.textContent = isValidReading
        ? `Lokasi sudah diperiksa dan berada dalam radius DUDI. Hasil berlaku hingga ${new Date(currentLocationReading.checkedAt + 60000).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })}.`
        : 'Periksa lokasi dari halaman Presensi sebelum mengirim jurnal. Pemeriksaan berlaku selama satu menit.';
    locationStatus.classList.toggle('border-emerald-200', Boolean(isValidReading));
    locationStatus.classList.toggle('bg-emerald-50', Boolean(isValidReading));
    locationStatus.classList.toggle('text-emerald-900', Boolean(isValidReading));
}

writeLocationToForms(currentLocationReading);
updateLogbookLocationStatus();

scanLocationButton?.addEventListener('click', () => {
    const officeLatitude = Number(radar.dataset.officeLatitude);
    const officeLongitude = Number(radar.dataset.officeLongitude);
    const message = document.getElementById('geofence-message');
    const zoneStatus = document.getElementById('geofence-zone-status');

    if (!radar.dataset.officeLatitude || !radar.dataset.officeLongitude) {
        message.textContent = 'Titik koordinat kantor DUDI belum tersedia. Minta pembimbing menyetelnya di Pengaturan.';
        return;
    }

    if (!navigator.geolocation) {
        message.textContent = 'Browser ini tidak mendukung GPS. Gunakan browser/perangkat yang mendukung lokasi.';
        return;
    }

    scanLocationButton.disabled = true;
    message.textContent = 'Mencari posisi GPS Anda...';
    zoneStatus.textContent = 'Memeriksa lokasi';
    zoneStatus.className = 'absolute right-3 top-3 z-10 rounded-full bg-slate-500 px-3 py-1 text-[11px] font-extrabold text-white';

    navigator.geolocation.getCurrentPosition((position) => {
        const latitude = position.coords.latitude;
        const longitude = position.coords.longitude;
        const accuracy = position.coords.accuracy;
        const distance = distanceBetweenCoordinates(officeLatitude, officeLongitude, latitude, longitude);
        const insideZone = distance <= radiusMeters;
        const latitudeDifference = (latitude - officeLatitude) * Math.PI / 180 * 6371000;
        const longitudeDifference = (longitude - officeLongitude) * Math.PI / 180 * 6371000 * Math.cos(officeLatitude * Math.PI / 180);
        const marker = document.getElementById('student-radar-marker');
        const markerLeft = Math.max(3, Math.min(97, 50 + longitudeDifference / (radiusMeters * 2) * 100));
        const markerTop = Math.max(3, Math.min(97, 50 - latitudeDifference / (radiusMeters * 2) * 100));

        marker.classList.remove('hidden');
        marker.style.left = `${markerLeft}%`;
        marker.style.top = `${markerTop}%`;
        document.getElementById('gps-accuracy').textContent = `Akurasi GPS ± ${Math.round(accuracy)} meter`;
        document.getElementById('geofence-coordinates').textContent = `${Math.abs(latitude).toFixed(6)}° ${latitude >= 0 ? 'N' : 'S'}, ${Math.abs(longitude).toFixed(6)}° ${longitude >= 0 ? 'E' : 'W'}`;
        document.getElementById('geofence-distance').textContent = `${Math.round(distance)} meter (${insideZone ? 'Aman' : 'Di luar zona'})`;

        zoneStatus.textContent = insideZone ? '● Di Dalam Zona' : '● Di Luar Zona';
        zoneStatus.className = `absolute right-3 top-3 z-10 rounded-full px-3 py-1 text-[11px] font-extrabold text-white ${insideZone ? 'bg-emerald-600' : 'bg-rose-600'}`;
        message.textContent = insideZone
            ? `Lokasi terdeteksi dalam radius kerja ${radiusMeters} meter. Akurasi GPS ±${Math.round(accuracy)} meter. Kamu dapat mengirim jurnal.`
            : `Kamu terdeteksi sekitar ${Math.round(distance)} meter dari kantor DUDI. Dekati kantor hingga maksimal ${radiusMeters} meter untuk mengirim jurnal.`;

        currentLocationReading = { latitude, longitude, accuracy, distance, insideZone, checkedAt: Date.now() };
        sessionStorage.setItem(LOCATION_READING_KEY, JSON.stringify(currentLocationReading));
        scanLocationButton.disabled = false;
    }, (error) => {
        const errors = {
            1: 'Izin lokasi ditolak. Izinkan akses lokasi di browser lalu coba lagi.',
            2: 'GPS belum mendapatkan lokasi. Aktifkan lokasi dan coba lagi di area terbuka.',
            3: 'Pencarian GPS melewati batas waktu. Coba periksa lokasi lagi.',
        };

        currentLocationReading = null;
        sessionStorage.removeItem(LOCATION_READING_KEY);
        message.textContent = errors[error.code] ?? 'Lokasi gagal diperiksa. Coba lagi.';
        zoneStatus.textContent = 'Lokasi gagal diperiksa';
        scanLocationButton.disabled = false;
    }, { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 });
});

document.querySelectorAll('#createLogbookForm, #editForm').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (event.submitter?.value !== 'submit') {
            return;
        }

        const readingIsRecent = currentLocationReading && Date.now() - currentLocationReading.checkedAt <= 60000;

        if (!readingIsRecent || !currentLocationReading.insideZone) {
            event.preventDefault();
            const message = locationStatus?.querySelector('span');
            if (message) {
                message.textContent = 'Periksa lokasi terlebih dahulu di halaman Presensi. Lokasi harus berada dalam radius kantor DUDI dan berlaku selama satu menit.';
            }
            locationStatus?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
});
