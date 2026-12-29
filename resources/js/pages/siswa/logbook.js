const createModal = document.getElementById('createModal');
const editModal = document.getElementById('editModal');

function openCreateModal() {
    createModal?.classList.remove('hidden');
}

function closeCreateModal() {
    createModal?.classList.add('hidden');
}

function openEditModal(logbook, updateUrl = '') {
    const editForm = document.getElementById('editForm');

    if (!editModal || !editForm) {
        return;
    }

    editForm.action = updateUrl || `${window.location.pathname}/${encodeURIComponent(logbook.id)}`;
    document.getElementById('editJamMulai').value = logbook.jam_mulai ? logbook.jam_mulai.substring(0, 5) : '08:00';
    document.getElementById('editJamSelesai').value = logbook.jam_selesai ? logbook.jam_selesai.substring(0, 5) : '17:00';
    document.getElementById('editKegiatan').value = logbook.kegiatan || '';
    document.getElementById('editHasil').value = logbook.hasil || '';
    document.getElementById('editKendala').value = logbook.kendala || '';

    editModal.classList.remove('hidden');
}

function closeEditModal() {
    editModal?.classList.add('hidden');
}

document.querySelectorAll('[data-edit-logbook]').forEach((button) => {
    button.addEventListener('click', () => {
        try {
            const logbook = JSON.parse(button.dataset.logbook || '{}');
            openEditModal(logbook, button.dataset.updateUrl || '');
        } catch (error) {
            console.error('Gagal membaca data logbook:', error);
        }
    });
});

[createModal, editModal].forEach((modal) => {
    modal?.addEventListener('click', (event) => {
        if (event.target === modal) {
            modal.classList.add('hidden');
        }
    });
});

Object.assign(window, { openCreateModal, closeCreateModal, openEditModal, closeEditModal });

import './student-geofence.js';


