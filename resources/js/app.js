// Theme toggle. The pre-paint choice lives in the layout's inline head script.
import { initCaptureWidgets } from './infer/capture.js';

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

const sidebar = document.querySelector('[data-sidebar]');
if (sidebar) {
    const overlay = document.querySelector('[data-sidebar-overlay]');
    const openButton = document.querySelector('[data-sidebar-toggle]');
    const closeButtons = document.querySelectorAll('[data-sidebar-close]');

    const closeSidebar = () => {
        sidebar.classList.remove('is-open');
        overlay?.classList.add('hidden');
        document.body.classList.remove('sidebar-open');
        openButton?.setAttribute('aria-expanded', 'false');
    };

    const openSidebar = () => {
        sidebar.classList.add('is-open');
        overlay?.classList.remove('hidden');
        document.body.classList.add('sidebar-open');
        openButton?.setAttribute('aria-expanded', 'true');
        sidebar.querySelector('[data-sidebar-close]')?.focus();
    };

    openButton?.addEventListener('click', openSidebar);
    closeButtons.forEach((button) => button.addEventListener('click', closeSidebar));
    overlay?.addEventListener('click', closeSidebar);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.classList.contains('is-open')) closeSidebar();
    });
    window.matchMedia('(min-width: 1024px)').addEventListener('change', (event) => {
        if (event.matches) closeSidebar();
    });
}

const initCaptures = (scope = document) => initCaptureWidgets(scope);
const observeCaptures = () => {
    initCaptures();
    // Livewire renders the player widget after "Start practice" and swaps phases,
    // so initialize any capture widget inserted by a DOM morph.
    new MutationObserver((mutations) => {
        for (const mutation of mutations) {
            for (const node of mutation.addedNodes) {
                if (node.nodeType === Node.ELEMENT_NODE) initCaptures(node);
            }
        }
    }).observe(document.body, { childList: true, subtree: true });
};
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', observeCaptures);
} else {
    observeCaptures();
}
document.addEventListener('livewire:navigated', () => initCaptures());
