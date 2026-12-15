import './shared/ui.js';

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-mobile-sidebar-toggle]');
    const close = event.target.closest('[data-mobile-sidebar-close]');
    const drawerLink = event.target.closest('[data-mobile-sidebar-link]');

    if (toggle) {
        const drawer = document.getElementById(toggle.dataset.mobileSidebarToggle);

        if (!drawer) {
            return;
        }

        const isOpening = drawer.classList.contains('hidden');
        drawer.classList.toggle('hidden', !isOpening);
        drawer.setAttribute('aria-hidden', String(!isOpening));
        toggle.setAttribute('aria-expanded', String(isOpening));

        if (isOpening) {
            drawer.querySelector('[data-mobile-sidebar-link]')?.focus();
        }

        return;
    }

    if (close || drawerLink) {
        const drawer = event.target.closest('[id][aria-hidden]') ?? document.querySelector('[id][aria-hidden="false"]');

        if (drawer) {
            drawer.classList.add('hidden');
            drawer.setAttribute('aria-hidden', 'true');
            document.querySelector(`[data-mobile-sidebar-toggle="${drawer.id}"]`)?.setAttribute('aria-expanded', 'false');
        }
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    document.querySelectorAll('[data-mobile-sidebar-toggle][aria-expanded="true"]').forEach((toggle) => {
        const drawer = document.getElementById(toggle.dataset.mobileSidebarToggle);

        drawer?.classList.add('hidden');
        drawer?.setAttribute('aria-hidden', 'true');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
    });
});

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
]);

const currentPath = window.location.pathname.replace(/\/+$/, '') || '/';
const loadPageModule = pageModules.get(currentPath);

if (loadPageModule) {
    loadPageModule().catch((error) => {
        console.error(`Gagal memuat interaksi halaman ${currentPath}.`, error);
    });
}
