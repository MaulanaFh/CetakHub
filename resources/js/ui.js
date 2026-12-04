const sidebar = document.querySelector('[data-sidebar]');
const workspace = document.querySelector('[data-workspace]');
const toggle = document.querySelector('[data-menu-toggle]');
const close = document.querySelector('[data-menu-close]');
const backdrop = document.querySelector('[data-menu-backdrop]');

if (sidebar && workspace && toggle && close && backdrop && 'inert' in HTMLElement.prototype) {
    const mobile = window.matchMedia('(width < 64rem)');
    const root = document.documentElement;

    function setDrawer(open, returnFocus = false) {
        const active = mobile.matches && open;
        root.toggleAttribute('data-drawer-open', active);
        toggle.setAttribute('aria-expanded', String(active));
        sidebar.inert = mobile.matches && !active;
        workspace.inert = active;

        if (active) {
            sidebar.setAttribute('role', 'dialog');
            sidebar.setAttribute('aria-modal', 'true');
            close.focus();
        } else {
            sidebar.removeAttribute('role');
            sidebar.removeAttribute('aria-modal');

            if (returnFocus && mobile.matches) {
                toggle.focus();
            } else if (!mobile.matches && document.activeElement === close) {
                sidebar.querySelector('.nav-link[aria-current], .nav-link')?.focus();
            }
        }
    }

    root.setAttribute('data-drawer-ready', '');
    setDrawer(false);
    toggle.addEventListener('click', () => setDrawer(true));
    close.addEventListener('click', () => setDrawer(false, true));
    backdrop.addEventListener('click', () => setDrawer(false, true));
    mobile.addEventListener('change', () => {
        const sidebarHadFocus = sidebar.contains(document.activeElement);
        setDrawer(false, sidebarHadFocus);
    });

    sidebar.addEventListener('keydown', (event) => {
        if (!root.hasAttribute('data-drawer-open')) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            setDrawer(false, true);
        }

        if (event.key === 'Tab') {
            const controls = sidebar.querySelectorAll('a[href], button:not([disabled])');
            const first = controls[0];
            const last = controls[controls.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
}

document.addEventListener('submit', (event) => {
    const message = event.submitter?.dataset.confirm ?? event.target.dataset.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});
