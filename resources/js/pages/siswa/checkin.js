const form = document.getElementById('student-checkin-form');
const radar = document.getElementById('student-geofence-radar');
const LOCATION_READING_KEY = 'student-geofence-reading';

if (form && radar) {
    const radiusMeters = Number(radar.dataset.radiusMeters || 100);
    const locationButton = document.getElementById('scan-student-location');
    const locationMessage = document.getElementById('geofence-message');
    const zoneStatus = document.getElementById('geofence-zone-status');
    const camera = document.getElementById('attendance-camera');
    const canvas = document.getElementById('attendance-camera-canvas');
    const selfieInput = document.getElementById('attendance-selfie-file');
    const cameraPlaceholder = document.getElementById('attendance-camera-placeholder');
    const preview = document.getElementById('attendance-selfie-preview');
    const cameraButton = document.getElementById('start-attendance-camera');
    const captureButton = document.getElementById('capture-attendance-selfie');
    const retakeButton = document.getElementById('retake-attendance-selfie');
    const selfieStatus = document.getElementById('attendance-selfie-status');
    let cameraStream = null;
    let locationReading = null;
    let previewUrl = null;

    function selectedStatus() {
        return form.querySelector('[name="status"]:checked')?.value || 'Hadir';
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

    function placeRadarMarker(marker, latitudeDifference, longitudeDifference, distance, insideZone) {
        const stage = radar.querySelector('[data-radar-stage]');
        const zone = radar.querySelector('[data-geofence-zone]');
        const direction = Math.atan2(-latitudeDifference, longitudeDifference);
        const markerRadius = marker.offsetWidth / 2;
        const zoneRadius = zone.offsetWidth / 2;
        const maximumRadius = Math.min(stage.clientWidth, stage.clientHeight) / 2 - markerRadius - 8;
        const markerDistance = insideZone
            ? Math.min(zoneRadius - markerRadius - 4, (distance / radiusMeters) * (zoneRadius - markerRadius - 4))
            : Math.min(maximumRadius, zoneRadius + markerRadius + 8);

        marker.style.left = `${stage.clientWidth / 2 + Math.cos(direction) * markerDistance}px`;
        marker.style.top = `${stage.clientHeight / 2 + Math.sin(direction) * markerDistance}px`;
        marker.classList.toggle('bg-emerald-500', insideZone);
        marker.classList.toggle('ring-emerald-500/20', insideZone);
        marker.classList.toggle('bg-rose-600', !insideZone);
        marker.classList.toggle('ring-rose-600/20', !insideZone);
    }

    function writeLocationToForm(reading) {
        form.querySelector('[name="latitude"]').value = reading?.insideZone ? reading.latitude : '';
        form.querySelector('[name="longitude"]').value = reading?.insideZone ? reading.longitude : '';
        form.querySelector('[name="accuracy_meters"]').value = reading?.insideZone ? reading.accuracy : '';
        form.querySelector('[name="location_checked_at"]').value = reading?.insideZone
            ? Math.floor(reading.checkedAt / 1000)
            : '';
    }

    function showTemporaryZonePreview() {
        const officeLatitude = Number(radar.dataset.officeLatitude);
        const officeLongitude = Number(radar.dataset.officeLongitude);
        const marker = document.getElementById('student-radar-marker');

        locationReading = null;
        writeLocationToForm(null);
        marker.classList.remove('hidden');
        marker.style.left = '50%';
        marker.style.top = '50%';
        document.getElementById('gps-accuracy').textContent = 'Pratinjau simulasi';
        document.getElementById('geofence-coordinates').textContent = `${Math.abs(officeLatitude).toFixed(6)}° ${officeLatitude >= 0 ? 'N' : 'S'}, ${Math.abs(officeLongitude).toFixed(6)}° ${officeLongitude >= 0 ? 'E' : 'W'} (uji)`;
        document.getElementById('geofence-distance').textContent = '0 meter (simulasi)';
        zoneStatus.textContent = '● Di Dalam Zona · SIMULASI';
        zoneStatus.className = 'absolute right-3 top-3 z-10 rounded-full bg-emerald-600 px-3 py-1 text-[11px] font-extrabold text-white';
        locationMessage.textContent = 'Pratinjau radar saja. Untuk mengirim presensi Hadir, periksa lokasi GPS aktual terlebih dahulu.';
    }

    function setStatusNeeds() {
        const isAttendance = selectedStatus() === 'Hadir';
        document.getElementById('selfie-help').textContent = 'Foto selfie wajib untuk status Hadir, Izin, maupun Sakit. Aktifkan kamera, lalu ambil foto sebelum menyimpan presensi.';
        locationMessage.textContent = isAttendance
            ? 'Periksa lokasi saat berada di kantor DUDI. Lokasi hanya berlaku selama 1 menit.'
            : 'Pemeriksaan lokasi kantor hanya diwajibkan untuk status Hadir.';
    }

    function syncSelectedCards() {
        form.querySelectorAll('input[type="radio"][name="status"], input[type="radio"][name="kondisi"]').forEach((input) => {
            const label = input.closest('label');
            if (!label) {
                return;
            }

            label.classList.toggle('ring-2', input.checked);
            label.classList.toggle('ring-sky-500', input.checked && input.name === 'status');
            label.classList.toggle('ring-emerald-500', input.checked && input.name === 'kondisi');
        });
    }

    function stopCamera() {
        cameraStream?.getTracks().forEach((track) => track.stop());
        cameraStream = null;
        camera.srcObject = null;
        camera.classList.add('hidden');
        captureButton.disabled = true;
        captureButton.classList.add('cursor-not-allowed', 'text-sky-400');
        captureButton.classList.remove('bg-sky-700', 'text-white', 'hover:bg-sky-800');
    }

    async function startCamera() {
        if (!navigator.mediaDevices?.getUserMedia) {
            selfieStatus.textContent = 'Kamera tidak tersedia. Buka halaman melalui HTTPS atau localhost, atau pilih foto dari perangkat.';
            selfieStatus.classList.add('text-rose-600');
            cameraPlaceholder.classList.remove('hidden');
            selfieInput.click();

            return;
        }

        stopCamera();

        try {
            try {
                cameraStream = await navigator.mediaDevices.getUserMedia({
                    audio: false,
                    video: { facingMode: 'user' },
                });
            } catch (constraintError) {
                if (constraintError?.name === 'NotAllowedError' || constraintError?.name === 'NotFoundError') {
                    throw constraintError;
                }

                cameraStream = await navigator.mediaDevices.getUserMedia({
                    audio: false,
                    video: true,
                });
            }
            camera.srcObject = cameraStream;
            camera.classList.remove('hidden');
            await camera.play?.();
            cameraPlaceholder.classList.add('hidden');
            preview.classList.add('hidden');
            captureButton.disabled = false;
            captureButton.classList.remove('cursor-not-allowed', 'text-sky-400');
            captureButton.classList.add('bg-sky-700', 'text-white', 'hover:bg-sky-800');
            selfieStatus.textContent = 'Kamera aktif. Posisikan wajah, lalu tekan Ambil foto.';
            selfieStatus.classList.remove('text-rose-600');
        } catch (error) {
            const messages = {
                NotAllowedError: 'Izin kamera ditolak. Izinkan akses kamera di browser lalu coba lagi.',
                NotFoundError: 'Kamera tidak ditemukan pada perangkat ini.',
                NotReadableError: 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.',
            };
            selfieStatus.textContent = messages[error.name]
                || 'Kamera gagal diaktifkan. Periksa izin kamera atau pilih foto dari perangkat.';
            selfieStatus.classList.add('text-rose-600');
            cameraPlaceholder.classList.remove('hidden');
            selfieInput.click();
        }
    }

    function chooseSelfieFile() {
        selfieInput.click();
    }

    function displaySelfie(file) {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }

        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        preview.classList.remove('hidden');
        cameraPlaceholder.classList.add('hidden');
        selfieStatus.textContent = `Foto siap dikirim (${(file.size / 1024).toFixed(0)} KB).`;
        selfieStatus.classList.remove('text-rose-600');
        retakeButton.classList.remove('hidden');
    }

    function captureSelfie() {
        if (!camera.videoWidth || !camera.videoHeight) {
            selfieStatus.textContent = 'Tunggu sampai pratinjau kamera tampil, lalu ambil foto.';

            return;
        }

        canvas.width = camera.videoWidth;
        canvas.height = camera.videoHeight;
        canvas.getContext('2d').drawImage(camera, 0, 0, canvas.width, canvas.height);
        canvas.toBlob((blob) => {
            if (!blob) {
                selfieStatus.textContent = 'Foto gagal diproses. Silakan coba lagi.';

                return;
            }

            const file = new File([blob], `presensi-${Date.now()}.jpg`, { type: 'image/jpeg' });
            const transfer = new DataTransfer();
            transfer.items.add(file);
            selfieInput.files = transfer.files;
            displaySelfie(file);
            stopCamera();
        }, 'image/jpeg', 0.88);
    }

    function updateLocation(position) {
        const latitude = position.coords.latitude;
        const longitude = position.coords.longitude;
        const accuracy = position.coords.accuracy;
        const officeLatitude = Number(radar.dataset.officeLatitude);
        const officeLongitude = Number(radar.dataset.officeLongitude);
        const distance = distanceBetweenCoordinates(officeLatitude, officeLongitude, latitude, longitude);
        const insideZone = distance <= radiusMeters;
        const latitudeDifference = (latitude - officeLatitude) * Math.PI / 180 * 6371000;
        const longitudeDifference = (longitude - officeLongitude) * Math.PI / 180
            * 6371000 * Math.cos(officeLatitude * Math.PI / 180);
        const marker = document.getElementById('student-radar-marker');

        marker.classList.remove('hidden');
        placeRadarMarker(marker, latitudeDifference, longitudeDifference, distance, insideZone);
        document.getElementById('gps-accuracy').textContent = `Akurasi GPS ± ${Math.round(accuracy)} meter`;
        document.getElementById('geofence-coordinates').textContent = `${Math.abs(latitude).toFixed(6)}° ${latitude >= 0 ? 'N' : 'S'}, ${Math.abs(longitude).toFixed(6)}° ${longitude >= 0 ? 'E' : 'W'}`;
        document.getElementById('geofence-distance').textContent = `${Math.round(distance)} meter (${insideZone ? 'Aman' : 'Di luar zona'})`;
        zoneStatus.textContent = insideZone ? '● Di Dalam Zona' : '● Di Luar Zona';
        zoneStatus.className = `absolute right-3 top-3 z-10 rounded-full px-3 py-1 text-[11px] font-extrabold text-white ${insideZone ? 'bg-emerald-600' : 'bg-rose-600'}`;
        locationMessage.textContent = insideZone
            ? `Lokasi terdeteksi dalam radius kerja ${radiusMeters} meter. Akurasi GPS ±${Math.round(accuracy)} meter.`
            : `Anda sekitar ${Math.round(distance)} meter dari kantor. Presensi Hadir hanya dapat dikirim dalam radius ${radiusMeters} meter.`;

        locationReading = { latitude, longitude, accuracy, insideZone, checkedAt: Date.now() };
        try {
            sessionStorage.setItem(LOCATION_READING_KEY, JSON.stringify({ ...locationReading, distance }));
        } catch {
            // Lokasi tetap dapat dipakai pada halaman ini meski penyimpanan sesi dinonaktifkan.
        }
        writeLocationToForm(locationReading);
        locationButton.disabled = false;
    }

    locationButton.addEventListener('click', () => {
        if (!radar.dataset.officeLatitude || !radar.dataset.officeLongitude) {
            locationMessage.textContent = 'Titik koordinat kantor DUDI belum tersedia. Minta pembimbing menyetelnya di menu Pengaturan.';

            return;
        }

        locationReading = null;
        writeLocationToForm(null);
        document.getElementById('student-radar-marker').classList.add('hidden');
        document.getElementById('geofence-coordinates').textContent = 'Mencari lokasi...';
        document.getElementById('geofence-distance').textContent = '—';
        document.getElementById('gps-accuracy').textContent = 'Akurasi GPS ± — meter';
        zoneStatus.textContent = 'Memeriksa lokasi';
        zoneStatus.className = 'absolute right-3 top-3 z-10 rounded-full bg-slate-500 px-3 py-1 text-[11px] font-extrabold text-white';

        if (!navigator.geolocation) {
            locationMessage.textContent = 'Browser ini tidak mendukung GPS. Gunakan browser atau perangkat yang mendukung lokasi.';
            zoneStatus.textContent = 'GPS tidak tersedia';

            return;
        }

        locationButton.disabled = true;
        locationMessage.textContent = 'Mencari posisi GPS Anda...';

        navigator.geolocation.getCurrentPosition(updateLocation, (error) => {
            const messages = {
                1: 'Izin lokasi ditolak. Izinkan akses lokasi di browser lalu coba lagi.',
                2: 'GPS belum mendapatkan lokasi. Aktifkan lokasi dan coba lagi di area terbuka.',
                3: 'Pencarian GPS melewati batas waktu. Coba periksa lokasi lagi.',
            };

            locationReading = null;
            try {
                sessionStorage.removeItem(LOCATION_READING_KEY);
            } catch {
                // Penyimpanan sesi tidak diperlukan untuk menampilkan pesan kegagalan GPS.
            }
            writeLocationToForm(null);
            locationMessage.textContent = messages[error.code] || 'Lokasi gagal diperiksa. Coba lagi.';
            zoneStatus.textContent = 'Lokasi gagal diperiksa';
            locationButton.disabled = false;
        }, { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 });
    });

    cameraButton.addEventListener('click', startCamera);
    captureButton.addEventListener('click', captureSelfie);
    retakeButton.addEventListener('click', startCamera);
    document.getElementById('choose-attendance-selfie')?.addEventListener('click', chooseSelfieFile);
    selfieInput.addEventListener('change', () => {
        const file = selfieInput.files?.[0];
        if (file) {
            stopCamera();
            displaySelfie(file);
        }
    });

    form.querySelectorAll('[name="status"]').forEach((input) => input.addEventListener('change', () => {
        setStatusNeeds();
        syncSelectedCards();
    }));
    form.querySelectorAll('[name="kondisi"]').forEach((input) => input.addEventListener('change', syncSelectedCards));
    form.addEventListener('submit', (event) => {
        if (!selfieInput.files?.length) {
            event.preventDefault();
            selfieStatus.textContent = 'Aktifkan kamera dan ambil foto selfie sebelum menyimpan presensi.';
            selfieStatus.classList.add('text-rose-600');
            document.getElementById('attendance-selfie-section').scrollIntoView({ behavior: 'auto', block: 'start' });

            return;
        }

        if (selectedStatus() !== 'Hadir') {
            return;
        }

        const locationIsRecent = locationReading && Date.now() - locationReading.checkedAt <= 60000;

        if (!locationIsRecent || !locationReading.insideZone) {
            event.preventDefault();
            locationMessage.textContent = 'Periksa lokasi terlebih dahulu. Lokasi wajib berada dalam radius kantor DUDI dan hanya berlaku 1 menit.';
            radar.scrollIntoView({ behavior: 'auto', block: 'start' });

            return;
        }
    });

    window.addEventListener('pagehide', () => {
        stopCamera();
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }
    });

    setStatusNeeds();
    syncSelectedCards();

    if (radar.dataset.temporaryTestLocation === 'true') {
        showTemporaryZonePreview();
    }
}
