const sidebar = document.getElementById('sidebar');
const toggle = document.querySelector('[data-admin-sidebar-toggle]');
const backdrop = document.querySelector('[data-admin-sidebar-backdrop]');

if (sidebar && toggle && backdrop) {
    const close = () => {
        sidebar.classList.remove('is-open');
        backdrop.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'باز کردن منو');
        document.body.classList.remove('panel-menu-open');
    };

    toggle.addEventListener('click', () => {
        if (sidebar.classList.contains('is-open')) {
            close();
            return;
        }

        sidebar.classList.add('is-open');
        backdrop.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', 'بستن منو');
        document.body.classList.add('panel-menu-open');
    });

    backdrop.addEventListener('click', close);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
            close();
            toggle.focus();
        }
    });
    window.matchMedia('(min-width: 1024px)').addEventListener('change', close);
}
