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

    const sidebarToggle = event.target.closest('[data-mobile-sidebar-toggle]');
    const sidebarClose = event.target.closest('[data-mobile-sidebar-close]');
    const sidebarLink = event.target.closest('[data-mobile-sidebar-link]');

    if (sidebarToggle) {
        const drawer = document.getElementById(sidebarToggle.dataset.mobileSidebarToggle);

        if (!drawer) {
            return;
        }

        const isOpening = drawer.classList.contains('hidden');
        drawer.classList.toggle('hidden', !isOpening);
        drawer.setAttribute('aria-hidden', String(!isOpening));
        sidebarToggle.setAttribute('aria-expanded', String(isOpening));

        if (isOpening) {
            drawer.querySelector('[data-mobile-sidebar-link]')?.focus();
        }

        return;
    }

    if (sidebarClose || sidebarLink) {
        const drawer = event.target.closest('[id][aria-hidden]') ?? document.querySelector('[id][aria-hidden="false"]');

        if (drawer) {
            drawer.classList.add('hidden');
            drawer.setAttribute('aria-hidden', 'true');
            document.querySelector(`[data-mobile-sidebar-toggle="${drawer.id}"]`)?.setAttribute('aria-expanded', 'false');
        }
    }

    const menuToggle = event.target.closest('[data-mobile-menu-toggle]');

    if (menuToggle) {
        const menu = document.querySelector('[data-mobile-menu]');
        const backdrop = document.querySelector('[data-mobile-menu-close]');
        const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';

        if (!menu || !backdrop) {
            return;
        }

        if (!isOpen) {
            mobileMenuLocksBodyScroll = !document.body.classList.contains('overflow-hidden');
        }

        menu.classList.toggle('-translate-x-full', isOpen);
        backdrop.classList.toggle('hidden', isOpen);
        menuToggle.setAttribute('aria-expanded', String(!isOpen));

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

    closeMobileMenu();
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
const loadPageModule = [...pageModules.entries()]
    .find(([path]) => currentPath === path || currentPath.endsWith(path))?.[1];

if (loadPageModule) {
    loadPageModule().catch((error) => {
        console.error(`Gagal memuat interaksi halaman ${currentPath}.`, error);
    });
}
