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
    const toggleButtons = document.querySelectorAll('[data-sidebar-toggle]');
    const closeButtons = document.querySelectorAll('[data-sidebar-close]');
    const desktop = window.matchMedia('(min-width: 1024px)');
    const isCollapsed = () => root.dataset.sidebarCollapsed === 'true';

    const syncToggle = () => {
        const expanded = desktop.matches ? !isCollapsed() : sidebar.classList.contains('is-open');
        const label = desktop.matches
            ? (expanded ? 'Hide sidebar' : 'Show sidebar')
            : (expanded ? 'Close menu' : 'Open menu');
        toggleButtons.forEach((button) => {
            button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            button.setAttribute('aria-label', label);
            button.setAttribute('title', label);
        });
    };

    const closeDrawer = () => {
        sidebar.classList.remove('is-open');
        overlay?.classList.add('hidden');
        document.body.classList.remove('sidebar-open');
        syncToggle();
    };

    const openDrawer = () => {
        sidebar.classList.add('is-open');
        overlay?.classList.remove('hidden');
        document.body.classList.add('sidebar-open');
        syncToggle();
        sidebar.querySelector('[data-sidebar-close]')?.focus();
    };

    const setCollapsed = (collapsed) => {
        if (collapsed) root.dataset.sidebarCollapsed = 'true';
        else delete root.dataset.sidebarCollapsed;
        try {
            localStorage.setItem('sidebar-collapsed', collapsed ? '1' : '0');
        } catch {
            // Storage blocked: collapse still applies for this page.
        }
        syncToggle();
    };

    toggleButtons.forEach((button) => button.addEventListener('click', () => {
        if (desktop.matches) {
            setCollapsed(!isCollapsed());
        } else if (sidebar.classList.contains('is-open')) {
            closeDrawer();
        } else {
            openDrawer();
        }
    }));
    closeButtons.forEach((button) => button.addEventListener('click', closeDrawer));
    overlay?.addEventListener('click', closeDrawer);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !desktop.matches && sidebar.classList.contains('is-open')) closeDrawer();
    });
    desktop.addEventListener('change', closeDrawer);
    syncToggle();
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
