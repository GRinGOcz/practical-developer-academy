(() => {
    'use strict';
    const root = document.documentElement;

    const select = document.querySelector('#theme-select');
    select.value = root.dataset.theme ?? 'system';
    select.closest('label').hidden = false;
    select.addEventListener('change', () => {
        if (select.value === 'system') {
            delete root.dataset.theme;
        } else {
            root.dataset.theme = select.value;
        }
        try {
            localStorage.setItem('pda_theme', select.value);
        } catch {
            // The choice then lasts only for this page.
        }
    });

    const toggle = document.querySelector('.menu-toggle');
    const nav = document.querySelector('#main-nav');
    const setOpen = (open) => {
        toggle.setAttribute('aria-expanded', String(open));
        nav.classList.toggle('is-open', open);
    };
    toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            toggle.focus();
        }
    });
})();
