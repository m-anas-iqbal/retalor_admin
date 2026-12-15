// Admin UI interactions (mirrors public/assets/admin/app.js for Vite bundling)
(() => {
    const sidebar = document.querySelector('[data-sidebar]');
    const overlay = document.querySelector('[data-sidebar-overlay]');
    const toggleBtn = document.querySelector('[data-sidebar-toggle]');

    const setDrawer = (open) => {
        if (!sidebar || !overlay || !toggleBtn) return;
        sidebar.classList.toggle('is-open', open);
        overlay.classList.toggle('is-open', open);
        toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => setDrawer(!sidebar.classList.contains('is-open')));
    }

    if (overlay) {
        overlay.addEventListener('click', () => setDrawer(false));
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') setDrawer(false);
    });
})();
