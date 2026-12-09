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
    status.textContent = 'Mencari koordinat kantor...';

    navigator.geolocation.getCurrentPosition((position) => {
        if (position.coords.accuracy > 5) {
            status.textContent = `Akurasi GPS ±${Math.round(position.coords.accuracy)} meter masih terlalu rendah. Maksimal 5 meter; coba lagi di area terbuka.`;
            officeLocationButton.disabled = false;
            return;
        }

        document.getElementById('office-latitude').value = position.coords.latitude;
        document.getElementById('office-longitude').value = position.coords.longitude;
        document.getElementById('office-accuracy').value = position.coords.accuracy;
        status.textContent = `Koordinat terbaca ${position.coords.latitude.toFixed(6)}, ${position.coords.longitude.toFixed(6)} · akurasi GPS ±${Math.round(position.coords.accuracy)} meter. Pastikan Anda sedang di kantor sebelum menyimpan.`;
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
        status.textContent = errorMessages[error.code] ?? 'Lokasi kantor gagal dibaca. Coba lagi.';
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

