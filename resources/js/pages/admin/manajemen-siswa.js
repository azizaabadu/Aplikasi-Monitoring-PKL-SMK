const inputSiswaId = document.getElementById('inputSiswaId');
const inputMitraSiswa = document.getElementById('inputMitraSiswa');
const searchSiswaPenempatan = document.getElementById('searchSiswaPenempatan');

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
  document.querySelectorAll('.siswa-row').forEach((row) => {
    const text = row.innerText.toLowerCase();
    const matches = (!query || text.includes(query)) && (!major || text.includes(major)) && (!status || text.includes(status));
    row.classList.toggle('hidden', !matches);
  });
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
