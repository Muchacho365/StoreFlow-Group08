import './bootstrap';

function initStoreFlowShell() {
    const sidebar = document.querySelector('[data-sidebar-panel]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const toggleButtons = document.querySelectorAll('[data-sidebar-toggle]');
    const closeButtons = document.querySelectorAll('[data-sidebar-close]');

    const isDesktop = () => window.matchMedia('(min-width: 1024px)').matches;

    function setSidebarOpen(open) {
        if (!sidebar || !backdrop) {
            return;
        }

        sidebar.classList.toggle('-translate-x-full', !open);
        backdrop.classList.toggle('hidden', !open);
        document.body.classList.toggle('overflow-hidden', open && !isDesktop());

        toggleButtons.forEach((btn) => {
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    toggleButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!sidebar) {
                return;
            }

            const isClosed = sidebar.classList.contains('-translate-x-full');
            setSidebarOpen(isClosed);
        });
    });

    closeButtons.forEach((btn) => {
        btn.addEventListener('click', () => setSidebarOpen(false));
    });

    if (backdrop) {
        backdrop.addEventListener('click', () => setSidebarOpen(false));
    }

    window.addEventListener('resize', () => {
        if (isDesktop()) {
            document.body.classList.remove('overflow-hidden');
            if (backdrop) {
                backdrop.classList.add('hidden');
            }
            if (sidebar) {
                sidebar.classList.remove('-translate-x-full');
            }
        } else if (sidebar && backdrop && backdrop.classList.contains('hidden')) {
            sidebar.classList.add('-translate-x-full');
        }
    });

    const userMenuToggle = document.querySelector('[data-user-menu-toggle]');
    const userMenu = document.querySelector('[data-user-menu]');

    function setUserMenuOpen(open) {
        if (!userMenu || !userMenuToggle) {
            return;
        }

        userMenu.classList.toggle('hidden', !open);
        userMenuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (userMenuToggle && userMenu) {
        userMenuToggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const isHidden = userMenu.classList.contains('hidden');
            setUserMenuOpen(isHidden);
        });

        document.addEventListener('click', (event) => {
            if (!userMenu.classList.contains('hidden') && !userMenu.contains(event.target) && !userMenuToggle.contains(event.target)) {
                setUserMenuOpen(false);
            }
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setUserMenuOpen(false);
            if (!isDesktop()) {
                setSidebarOpen(false);
            }
        }
    });

    document.querySelectorAll('[data-flash-dismiss]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alert = btn.closest('[data-flash-alert]');
            if (alert) {
                alert.remove();
            }
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initStoreFlowShell);
} else {
    initStoreFlowShell();
}
