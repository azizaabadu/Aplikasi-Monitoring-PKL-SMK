function exportDudiRekap() {
    const rows = [
      ['Nama Mitra', 'Bidang Usaha', 'Jurusan Awal', 'Status', 'Kuota', 'Terisi'],
      ...[...document.querySelectorAll('.dudi-card')].map((card) => [
        card.dataset.nama,
        card.dataset.bidang,
        card.dataset.jurusan,
        card.dataset.status,
        card.dataset.kuota,
        card.dataset.terisi,
      ]),
    ];
    const csv = rows.map((row) => row.map((value) => `"${String(value ?? '').replace(/"/g, '""')}"`).join(',')).join('\n');
    triggerDownload('data-mitra-kuota-pkl.csv', csv, 'text/csv;charset=utf-8;');
    showToast('Data mitra & kuota berhasil diekspor.');
  }

  function applyDudiFilter() {
    const q = (document.getElementById('dudiSearchInput').value || '').toLowerCase();
    const jurusan = (document.getElementById('dudiJurusanSelect').value || '').toLowerCase();
    const status = (document.getElementById('dudiStatusSelect').value || '').toLowerCase();

    document.querySelectorAll('.dudi-card').forEach(card => {
      const text = card.innerText.toLowerCase();
      const match = (!q || text.includes(q)) && (!jurusan || text.includes(jurusan)) && (!status || text.includes(status));
      card.classList.toggle('hidden', !match);
    });
  }

  function resetDudiFilter() {
    document.getElementById('dudiSearchInput').value = '';
    document.getElementById('dudiJurusanSelect').value = '';
    document.getElementById('dudiStatusSelect').value = '';
    applyDudiFilter();
    showToast('Filter mitra DUDI direset.');
  }

  function handleTambahPembimbingDudi(e) {
    e.preventDefault();
    e.target.reset();
    closeModal('modalTambahPembimbingDudi');
    showToast('Akun Pembimbing Lapangan DUDI berhasil dibuat.');
  }

Object.assign(window, { exportDudiRekap, applyDudiFilter, resetDudiFilter, handleTambahPembimbingDudi });

