// Theme toggle. The pre-paint choice lives in the layout's inline head script.
const root = document.documentElement;
const toggle = document.querySelector('[data-theme-toggle]');

if (toggle) {
    const label = toggle.querySelector('[data-theme-label]');

    const sync = () => {
        const isLight = root.dataset.theme === 'light';
        toggle.setAttribute('aria-label', isLight ? 'Switch to dark theme' : 'Switch to light theme');
        if (label) label.textContent = isLight ? 'Dark' : 'Light';
    };

    toggle.addEventListener('click', () => {
        root.dataset.theme = root.dataset.theme === 'light' ? 'dark' : 'light';
        try {
            localStorage.setItem('theme', root.dataset.theme);
        } catch {
            // Private mode / blocked storage: theme still switches for this page.
        }
        sync();
    });

    sync();
}
