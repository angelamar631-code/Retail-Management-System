(() => {
    'use strict';

    const sidebar = document.getElementById('appSidebar');
    if (sidebar) {
        sidebar.addEventListener('hidden.bs.offcanvas', () => {
            const toggle = document.querySelector('[data-bs-target="#appSidebar"]');
            if (toggle) {
                toggle.focus();
            }
        });
    }
})();
