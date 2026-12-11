const STORAGE_KEY = 'toolkit-theme';

/**
 * Baca tema aktif saat ini dari atribut dokumen.
 * @returns {'light' | 'dark'}
 */
export function getCurrentTheme() {
    return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
}

/**
 * Terapkan tema ke elemen <html>, simpan ke localStorage, dan sinkronkan seluruh kontrol tema.
 * @param {'light' | 'dark'} theme
 */
export function applyTheme(theme) {
    const normalized = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', normalized);

    try {
        window.localStorage.setItem(STORAGE_KEY, normalized);
    } catch {
        // Abaikan jika browser memblokir akses localStorage.
    }

    try {
        document.cookie = `${STORAGE_KEY}=${normalized}; path=/; max-age=31536000; SameSite=Lax`;
    } catch {
        // Abaikan jika browser memblokir cookie.
    }

    syncThemeControls(normalized);
}

/**
 * Toggle antara Light Mode dan Dark Mode.
 */
export function toggleTheme() {
    const next = getCurrentTheme() === 'dark' ? 'light' : 'dark';
    applyTheme(next);
}

/**
 * Sinkronkan atribut ARIA dan label pada tombol toggle header & halaman Settings.
 * @param {'light' | 'dark'} theme
 */
export function syncThemeControls(theme) {
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        const isDark = theme === 'dark';
        button.setAttribute('aria-pressed', String(isDark));
        button.setAttribute(
            'aria-label',
            isDark ? 'Ganti ke Light Mode' : 'Ganti ke Dark Mode'
        );
        button.setAttribute(
            'title',
            isDark ? 'Ganti ke Light Mode' : 'Ganti ke Dark Mode'
        );
    });

    document.querySelectorAll('[data-theme-option]').forEach((button) => {
        const option = button.getAttribute('data-theme-option');
        button.setAttribute('aria-pressed', String(option === theme));
    });
}

/**
 * Pasang event listener untuk seluruh kontrol pemilihan tema.
 */
export function initTheme() {
    syncThemeControls(getCurrentTheme());

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => toggleTheme());
    });

    document.querySelectorAll('[data-theme-option]').forEach((button) => {
        button.addEventListener('click', () => {
            const selected = button.getAttribute('data-theme-option');
            if (selected === 'light' || selected === 'dark') {
                applyTheme(selected);
            }
        });
    });

    // Sinkronkan apabila tema diubah dari tab lain pada origin yang sama.
    window.addEventListener('storage', (event) => {
        if (event.key === STORAGE_KEY && (event.newValue === 'light' || event.newValue === 'dark')) {
            document.documentElement.setAttribute('data-theme', event.newValue);
            syncThemeControls(event.newValue);
        }
    });
}
