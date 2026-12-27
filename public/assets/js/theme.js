// Runs before the page is painted, so a saved theme does not flash.
(() => {
    'use strict';
    const root = document.documentElement;
    root.classList.add('js');
    try {
        const theme = localStorage.getItem('pda_theme');
        if (theme === 'light' || theme === 'dark') {
            root.dataset.theme = theme;
        }
    } catch {
        // Storage can be blocked; the system theme then applies.
    }
})();
