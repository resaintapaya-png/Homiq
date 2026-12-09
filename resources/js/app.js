import '@fontsource-variable/fraunces/opsz.css';
import '@fontsource-variable/plus-jakarta-sans';

import Alpine from 'alpinejs';

/**
 * Staff shell: the sidebar is a drawer below the lg breakpoint.
 * While closed on small screens it is inert, so its links are not tabbable.
 */
Alpine.data('shell', () => ({
    navOpen: false,
    isDesktop: true,

    init() {
        const query = window.matchMedia('(min-width: 64rem)');
        const sync = () => {
            this.isDesktop = query.matches;
            if (this.isDesktop) this.navOpen = false;
        };
        sync();
        query.addEventListener('change', sync);

        this.$watch('navOpen', (open) => {
            document.body.classList.toggle('overflow-hidden', open);
            this.$nextTick(() => (open ? this.$refs.navClose : this.$refs.navToggle)?.focus());
        });
    },

    get navHidden() {
        return !this.isDesktop && !this.navOpen;
    },
}));

window.Alpine = Alpine;
Alpine.start();
