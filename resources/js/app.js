import './shared/ui.js';

let mobileMenuLocksBodyScroll = false;

const closeMobileMenu = () => {
    const menu = document.querySelector('[data-mobile-menu]');
    const toggle = document.querySelector('[data-mobile-menu-toggle]');
    const backdrop = document.querySelector('[data-mobile-menu-close]');

    if (!menu || !backdrop || !toggle) {
        return;
    }

    menu.classList.add('-translate-x-full');
    backdrop.classList.add('hidden');
    toggle.setAttribute('aria-expanded', 'false');
    if (mobileMenuLocksBodyScroll) {
        document.body.classList.remove('overflow-hidden');
        mobileMenuLocksBodyScroll = false;
    }
};

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const toggle = event.target.closest('[data-mobile-menu-toggle]');

    if (toggle) {
        const menu = document.querySelector('[data-mobile-menu]');
        const backdrop = document.querySelector('[data-mobile-menu-close]');
        const isOpen = toggle.getAttribute('aria-expanded') === 'true';

        if (!menu || !backdrop) {
            return;
        }

        if (!isOpen) {
            mobileMenuLocksBodyScroll = !document.body.classList.contains('overflow-hidden');
        }

        menu.classList.toggle('-translate-x-full', isOpen);
        backdrop.classList.toggle('hidden', isOpen);
        toggle.setAttribute('aria-expanded', String(!isOpen));
        if (!isOpen) {
            document.body.classList.add('overflow-hidden');
        } else {
            closeMobileMenu();
        }

        return;
    }

    if (event.target.closest('[data-mobile-menu-close]')) {
        closeMobileMenu();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeMobileMenu();
    }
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
