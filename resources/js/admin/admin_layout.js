(() => {
    const layout = document.getElementById('admin-layout');
    const toggle = layout?.querySelector('[data-sidebar-toggle]');

    if (!layout || !toggle) return;

    if (window.matchMedia('(max-width: 700px)').matches) {
        layout.classList.add('is-sidebar-collapsed');
    }

    const updateToggle = () => {
        const expanded = !layout.classList.contains('is-sidebar-collapsed');
        toggle.setAttribute('aria-expanded', String(expanded));
        toggle.setAttribute('aria-label', expanded ? 'Collapse sidebar' : 'Expand sidebar');
        toggle.title = expanded ? 'Collapse sidebar' : 'Expand sidebar';
    };

    toggle.addEventListener('click', () => {
        layout.classList.toggle('is-sidebar-collapsed');
        updateToggle();
    });

    updateToggle();
})();
