<div data-mobile-menu-backdrop class="fixed inset-0 z-40 hidden bg-slate-950/50 lg:hidden" aria-hidden="true"></div>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const menu = document.querySelector('[data-mobile-menu]');
        const toggle = document.querySelector('[data-mobile-menu-toggle]');
        const backdrop = document.querySelector('[data-mobile-menu-backdrop]');

        if (!menu || !toggle || !backdrop) {
            return;
        }

        const setMenuOpen = (open) => {
            menu.classList.toggle('-translate-x-full', !open);
            backdrop.classList.toggle('hidden', !open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        };

        toggle.addEventListener('click', () => {
            setMenuOpen(toggle.getAttribute('aria-expanded') !== 'true');
        });
        backdrop.addEventListener('click', () => setMenuOpen(false));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                setMenuOpen(false);
            }
        });
    });
</script
<button type="button" data-mobile-menu-close aria-label="Tutup menu navigasi" class="fixed inset-0 z-40 hidden bg-slate-950/45 backdrop-blur-sm lg:hidden"></button>
