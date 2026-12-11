import { initTheme } from './theme';
import { initScriptLibrary } from './scripts';
import { initUtilities } from './utilities';
import { initProcurement } from './procurement';

let toastTimeoutId = null;

/**
 * Tampilkan pemberitahuan ringan (toast) untuk modul placeholder,
 * status koneksi ITAM, atau aksi cepat seperti salin script.
 * @param {string} message
 * @param {'neutral' | 'info' | 'success'} tone
 */
export function showToast(message, tone = 'neutral') {
    const toast = document.querySelector('[data-toolkit-toast]');
    const textEl = document.querySelector('[data-toolkit-toast-message]');
    const dotEl = document.querySelector('[data-toolkit-toast-dot]');

    if (!toast || !textEl) {
        return;
    }

    textEl.textContent = message;

    if (dotEl) {
        if (tone === 'success') {
            dotEl.style.backgroundColor = 'var(--status-available)';
        } else if (tone === 'info') {
            dotEl.style.backgroundColor = 'var(--status-unconfigured)';
        } else {
            dotEl.style.backgroundColor = 'var(--status-neutral)';
        }
    }

    toast.setAttribute('data-visible', 'true');

    if (toastTimeoutId !== null) {
        window.clearTimeout(toastTimeoutId);
    }

    toastTimeoutId = window.setTimeout(() => {
        toast.setAttribute('data-visible', 'false');
    }, 3600);
}

function initModuleNotices() {
    document.querySelectorAll('[data-module-notice]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const message = trigger.getAttribute('data-module-notice');
            const tone = trigger.getAttribute('data-notice-tone') || 'neutral';

            if (message) {
                showToast(message, tone);
            }
        });
    });

    const closeBtn = document.querySelector('[data-toolkit-toast-close]');
    const toast = document.querySelector('[data-toolkit-toast]');

    if (closeBtn && toast) {
        closeBtn.addEventListener('click', () => {
            toast.setAttribute('data-visible', 'false');
            if (toastTimeoutId !== null) {
                window.clearTimeout(toastTimeoutId);
                toastTimeoutId = null;
            }
        });
    }
}

function initGlobalSearchShortcut() {
    const input = document.querySelector('[data-global-search-input]');
    if (!input) {
        return;
    }

    document.addEventListener('keydown', (event) => {
        const isCtrlK = (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k';
        const target = event.target;
        const isEditable = target && (
            target.tagName === 'INPUT' ||
            target.tagName === 'TEXTAREA' ||
            target.tagName === 'SELECT' ||
            target.isContentEditable
        );

        if (isCtrlK || (event.key === '/' && !isEditable && !event.ctrlKey && !event.metaKey && !event.altKey)) {
            event.preventDefault();
            input.focus();
            input.select();
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    initModuleNotices();
    initGlobalSearchShortcut();
    initScriptLibrary(showToast);
    initUtilities(showToast);
    initProcurement();
});
