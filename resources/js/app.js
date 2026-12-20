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
