const inputSiswaId = document.getElementById('inputSiswaId');
const inputMitraSiswa = document.getElementById('inputMitraSiswa');
const searchSiswaPenempatan = document.getElementById('searchSiswaPenempatan');
const siswaRowsPerPage = 5;
let currentSiswaPage = 1;

searchSiswaPenempatan?.addEventListener('input', () => {
  const query = searchSiswaPenempatan.value.trim().toLowerCase();
  const options = [...(inputSiswaId?.options || [])].slice(1);
  let visibleOptions = 0;

  options.forEach((option) => {
    const matches = (option.dataset.search || '').includes(query);
    option.hidden = !matches;
    if (matches) {
      visibleOptions += 1;
    }
  });

  if (inputSiswaId?.selectedOptions[0]?.hidden) {
    inputSiswaId.value = '';
  }

  if (inputSiswaId?.options[0]) {
    inputSiswaId.options[0].textContent = query && visibleOptions === 0 ? 'Siswa tidak ditemukan' : 'Pilih siswa';
  }
});

inputSiswaId?.addEventListener('change', () => {
  const selectedStudent = inputSiswaId.selectedOptions[0];
  inputMitraSiswa.value = '';
  const studentMajor = (selectedStudent?.dataset.jurusan || '').trim().toLowerCase();
  [...inputMitraSiswa.options].forEach((option, index) => {
    const acceptedMajors = (option.dataset.jurusan || '').split(/[,;|]/).map((major) => major.trim().toLowerCase()).filter(Boolean);
    option.hidden = index > 0 && (!studentMajor || !acceptedMajors.includes(studentMajor));
  });
});

function toggleAllSiswa(master) {
  document.querySelectorAll('.siswa-check').forEach((checkbox) => {
    checkbox.checked = master.checked;
  });
}

function filterSiswaTable() {
  const query = (document.getElementById('siswaSearchInput')?.value || '').toLowerCase();
  const major = (document.getElementById('siswaJurusanSelect')?.value || '').toLowerCase();
  const status = (document.getElementById('siswaStatusSelect')?.value || '').toLowerCase();
  const matchingRows = [...document.querySelectorAll('.siswa-row')].filter((row) => {
    const text = row.innerText.toLowerCase();
    return (!query || text.includes(query)) && (!major || text.includes(major)) && (!status || text.includes(status));
  });

  const pageCount = Math.max(1, Math.ceil(matchingRows.length / siswaRowsPerPage));
  currentSiswaPage = Math.min(currentSiswaPage, pageCount);
  const firstVisibleIndex = (currentSiswaPage - 1) * siswaRowsPerPage;
  const visibleRows = new Set(matchingRows.slice(firstVisibleIndex, firstVisibleIndex + siswaRowsPerPage));

  document.querySelectorAll('.siswa-row').forEach((row) => {
    row.classList.toggle('hidden', !visibleRows.has(row));
  });

  const emptyState = document.getElementById('siswaNoSearchResults');
  emptyState?.classList.toggle('hidden', matchingRows.length > 0);

  renderSiswaPagination(matchingRows.length, pageCount);
}

function renderSiswaPagination(totalRows, pageCount) {
  const container = document.getElementById('siswaPagination');
  if (!container) {
    return;
  }

  if (pageCount <= 1) {
    container.replaceChildren();
    container.classList.add('hidden');
    return;
  }

  container.classList.remove('hidden');
  const startPage = Math.max(1, currentSiswaPage - 3);
  const endPage = Math.min(pageCount, currentSiswaPage + 3);
  const pageButtons = Array.from({ length: endPage - startPage + 1 }, (_, index) => {
    const page = startPage + index;
    const isCurrentPage = page === currentSiswaPage;
    const button = document.createElement('button');
    button.type = 'button';
    button.dataset.page = String(page);
    button.setAttribute('aria-label', `Ke halaman ${page}`);
    if (isCurrentPage) {
      button.setAttribute('aria-current', 'page');
    }
    button.className = `flex h-10 min-w-12 items-center justify-center border-r border-slate-600 px-3 text-sm font-semibold transition ${isCurrentPage ? 'bg-slate-600 text-white' : 'text-slate-200 hover:bg-slate-700'}`;
    button.textContent = String(page);

    return button;
  });
  const nav = document.createElement('nav');
  nav.setAttribute('aria-label', 'Halaman data siswa');
  nav.className = 'flex flex-col items-center justify-between gap-3 sm:flex-row';
  const summary = document.createElement('p');
  const firstItem = (currentSiswaPage - 1) * siswaRowsPerPage + 1;
  const lastItem = Math.min(currentSiswaPage * siswaRowsPerPage, totalRows);
  summary.className = 'text-[11px] font-medium text-slate-500';
  summary.textContent = `Menampilkan ${firstItem}–${lastItem} dari ${totalRows} siswa`;

  const buttons = document.createElement('div');
  buttons.className = 'inline-flex min-w-max overflow-hidden rounded-lg border border-slate-600 bg-slate-800 shadow-sm';
  buttons.append(createPageButton(currentSiswaPage - 1, '‹', 'Halaman sebelumnya', currentSiswaPage === 1));
  pageButtons.forEach((button) => buttons.append(button));
  buttons.append(createPageButton(currentSiswaPage + 1, '›', 'Halaman berikutnya', currentSiswaPage === pageCount));
  buttons.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-page]');
    if (!button || button.disabled) {
      return;
    }

    currentSiswaPage = Number(button.dataset.page);
    filterSiswaTable();
  });

  nav.append(summary, buttons);
  container.replaceChildren(nav);
}

function createPageButton(page, label, accessibleLabel, disabled) {
  const button = document.createElement('button');
  button.type = 'button';
  button.dataset.page = String(page);
  button.setAttribute('aria-label', accessibleLabel);
  button.disabled = disabled;
  button.className = `flex h-10 w-11 items-center justify-center ${label === '‹' ? 'border-r border-slate-600' : ''} ${disabled ? 'cursor-not-allowed bg-slate-700 text-slate-500' : 'bg-slate-800 text-slate-200 transition hover:bg-slate-700'}`;
  button.textContent = label;

  return button;
}

function resetSiswaFilter() {
  document.getElementById('siswaSearchInput').value = '';
  document.getElementById('siswaJurusanSelect').value = '';
  document.getElementById('siswaStatusSelect').value = '';
  filterSiswaTable();
}

function appendSelectedStudents(form) {
  const selectedIds = [...document.querySelectorAll('.siswa-check:checked')].map((checkbox) => checkbox.value).filter(Boolean);
  if (selectedIds.length === 0) {
    showToast('Pilih sekurangnya satu siswa terlebih dahulu.');
    return false;
  }
  const container = form.querySelector('.selected-student-ids');
  container.replaceChildren(...selectedIds.map((id) => {
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'siswa_ids[]';
    input.value = id;
    return input;
  }));

  return true;
}

async function handlePlottingMasal(event) {
  event.preventDefault();
  const form = event.currentTarget;
  const selectedDays = [...form.querySelectorAll('input[name="hari_kerja"]:checked')].map((input) => Number(input.value));
  if (!form.dataset.endpoint) {
    showToast('Periode PKL belum tersedia. Atur periode terlebih dahulu.');
    return;
  }
  if (selectedDays.length === 0) {
    showToast('Pilih sekurangnya satu hari kerja.');
    return;
  }

  try {
    const response = await fetch(form.dataset.endpoint, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.dataset.csrf },
      body: JSON.stringify({
        siswa_id: Number(document.getElementById('inputSiswaId').value),
        dudi_id: Number(document.getElementById('inputMitraSiswa').value),
        guru_id: Number(document.getElementById('inputGuruPembimbing').value),
        alasan: document.getElementById('alasanPenempatan').value,
        hari_kerja: selectedDays,
      }),
    });
    const result = await response.json();
    if (!response.ok) {
      showToast(Object.values(result.errors || {}).flat()[0] || result.message || 'Penempatan belum dapat disimpan.');
      return;
    }
    window.location.reload();
  } catch {
    showToast('Koneksi bermasalah. Silakan coba kembali.');
  }
}

Object.assign(window, { toggleAllSiswa, filterSiswaTable, resetSiswaFilter, appendSelectedStudents, handlePlottingMasal });

filterSiswaTable();
