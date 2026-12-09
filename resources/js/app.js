import './shared/ui.js';

const pageModules = new Map([
    ['/admin/kemitraan-dudi', () => import('./pages/admin/dudi-mou.js')],
    ['/admin/manajemen-siswa', () => import('./pages/admin/manajemen-siswa.js')],
    ['/dudi/dashboard', () => import('./pages/dudi/dashboard.js')],
    ['/dudi/logbook', () => import('./pages/dudi/dashboard.js')],
    ['/dudi/umpan-balik', () => import('./pages/dudi/dashboard.js')],
    ['/dudi/penilaian', () => import('./pages/dudi/dashboard.js')],
    ['/dudi/pengaturan', () => import('./pages/dudi/dashboard.js')],
    ['/siswa/checkin', () => import('./pages/siswa/checkin.js')],
    ['/siswa/logbook', () => import('./pages/siswa/logbook.js')],
    ['/siswa/checkin', () => import('./pages/siswa/student-geofence.js')],
]);

const currentPath = window.location.pathname.replace(/\/+$/, '') || '/';
const loadPageModule = pageModules.get(currentPath);

if (loadPageModule) {
    loadPageModule().catch((error) => {
        console.error(`Gagal memuat interaksi halaman ${currentPath}.`, error);
    });
}
