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

    const copy = async (button, getText) => {
        const label = button.textContent;
        try {
            await navigator.clipboard.writeText(await getText());
            button.textContent = 'Zkopírováno';
        } catch {
            button.textContent = 'Kopírování selhalo';
        }
        setTimeout(() => { button.textContent = label; }, 2000);
    };

    for (const code of document.querySelectorAll('pre > code')) {
        const language = /language-(\w+)/.exec(code.className)?.[1];
        const text = code.textContent;
        if (language && window.hljs?.getLanguage(language)) {
            window.hljs.highlightElement(code);
        }

        const bar = document.createElement('div');
        bar.className = 'code-bar';
        const name = document.createElement('span');
        name.textContent = { php: 'PHP', sh: 'Terminál', output: 'Výstup' }[language] ?? '';
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = 'Kopírovat';
        button.addEventListener('click', () => copy(button, () => text));
        bar.append(name, button);

        const pre = code.parentElement;
        const wrapper = document.createElement('div');
        wrapper.className = 'code-block';
        pre.replaceWith(wrapper);
        wrapper.append(bar, pre);
    }

    for (const button of document.querySelectorAll('.copy-lesson')) {
        button.hidden = false;
        button.addEventListener('click', () => copy(button, async () => {
            const response = await fetch(button.dataset.source);
            if (!response.ok) {
                throw new Error('Lesson text is not available.');
            }
            return response.text();
        }));
    }

    const run = document.querySelector('[data-run-status]');
    if (run && ['queued', 'running'].includes(run.dataset.status)) {
        let delay = 1000;
        const poll = async () => {
            try {
                const response = await fetch(run.dataset.runStatus);
                if (response.ok && (await response.json()).status !== run.dataset.status) {
                    location.assign('?tab=tests');
                    return;
                }
            } catch {
                // The application may be restarting; try again later.
            }
            delay = Math.min(delay * 1.3, 5000);
            setTimeout(poll, delay);
        };
        setTimeout(poll, delay);
    }
})();
