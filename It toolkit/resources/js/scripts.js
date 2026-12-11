/**
 * Interaksi ringan untuk modul Script Library (.bat):
 * 1. Salin isi script ke clipboard (dengan fallback untuk lingkungan HTTP lokal).
 * 2. Saran nama file otomatis saat mengisi judul pada form tambah script (ekstensi .bat terkunci di suffix).
 * 3. Muat file .bat lokal langsung ke form (client-side FileReader, tanpa eksekusi server).
 * 4. Konfirmasi sebelum menghapus script.
 */

/**
 * Salin teks ke clipboard menggunakan Clipboard API atau fallback textarea.
 * @param {string} text
 * @returns {Promise<boolean>}
 */
async function copyTextToClipboard(text) {
    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            // Lanjut ke fallback textarea
        }
    }

    const helper = document.createElement('textarea');
    helper.value = text;
    helper.setAttribute('readonly', '');
    helper.style.position = 'fixed';
    helper.style.opacity = '0';
    helper.style.pointerEvents = 'none';
    document.body.appendChild(helper);
    helper.select();

    let copied = false;
    try {
        copied = document.execCommand('copy');
    } catch {
        copied = false;
    }

    document.body.removeChild(helper);
    return copied;
}

/**
 * Konversi teks menjadi slug nama file bersih (tanpa .bat karena suffix sudah tetap).
 * @param {string} value
 * @returns {string}
 */
function suggestFilenameBase(value) {
    return value
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/\.(bat|cmd|txt)$/i, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 80);
}

/**
 * Ubah nama file menjadi saran judul yang mudah dibaca.
 * @param {string} filename
 * @returns {string}
 */
function filenameToTitle(filename) {
    const clean = filename
        .replace(/\.(bat|cmd|txt)$/i, '')
        .replace(/[-_]+/g, ' ')
        .trim();

    if (!clean) {
        return '';
    }

    return clean.replace(/\b\w/g, (char) => char.toUpperCase());
}

/**
 * @param {(message: string, tone?: 'neutral' | 'info' | 'success') => void} notify
 */
export function initScriptLibrary(notify) {
    // 1. Copy Script Button
    document.querySelectorAll('[data-copy-script]').forEach((button) => {
        button.addEventListener('click', async () => {
            const targetId = button.getAttribute('data-copy-script');
            const codeEl = targetId ? document.getElementById(targetId) : null;

            if (!codeEl) {
                return;
            }

            const text = codeEl.textContent ?? '';
            const ok = await copyTextToClipboard(text);

            if (!ok) {
                notify('Gagal menyalin script. Silakan salin secara manual.', 'info');
                return;
            }

            const defaultIcon = button.querySelector('[data-copy-icon="default"]');
            const doneIcon = button.querySelector('[data-copy-icon="done"]');
            const labelEl = button.querySelector('[data-copy-label]');

            if (defaultIcon && doneIcon) {
                defaultIcon.classList.add('hidden');
                doneIcon.classList.remove('hidden');
            }

            if (labelEl) {
                labelEl.textContent = 'Tersalin';
            }

            notify('Script berhasil disalin ke clipboard.', 'success');

            window.setTimeout(() => {
                if (defaultIcon && doneIcon) {
                    defaultIcon.classList.remove('hidden');
                    doneIcon.classList.add('hidden');
                }
                if (labelEl) {
                    labelEl.textContent = 'Salin';
                }
            }, 2000);
        });
    });

    // 2. Auto-suggest nama file pada form Tambah Script
    const titleInput = document.querySelector('[data-script-title-input]');
    const filenameInput = document.querySelector('[data-script-filename-input]');
    const contentInput = document.querySelector('[data-script-content-input]');
    let userEditedFilename =
        filenameInput instanceof HTMLInputElement && filenameInput.value.trim() !== '';

    if (
        titleInput instanceof HTMLInputElement &&
        filenameInput instanceof HTMLInputElement &&
        filenameInput.getAttribute('data-auto-suggest') === 'true'
    ) {
        filenameInput.addEventListener('input', () => {
            userEditedFilename = filenameInput.value.trim() !== '';
        });

        titleInput.addEventListener('input', () => {
            if (!userEditedFilename) {
                filenameInput.value = suggestFilenameBase(titleInput.value);
            }
        });
    }

    // 3. Muat file .bat lokal langsung ke form (client-side)
    const importer = document.querySelector('[data-bat-importer]');
    if (importer instanceof HTMLInputElement && contentInput instanceof HTMLTextAreaElement) {
        importer.addEventListener('change', () => {
            const file = importer.files?.[0];
            if (!file) {
                return;
            }

            if (file.size > 65000) {
                notify('Ukuran file terlalu besar (maksimal 65 KB).', 'info');
                importer.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = () => {
                const text = typeof reader.result === 'string' ? reader.result : '';
                contentInput.value = text.replace(/\r\n/g, '\n');

                if (filenameInput instanceof HTMLInputElement) {
                    filenameInput.value = suggestFilenameBase(file.name);
                    userEditedFilename = true;
                }

                if (titleInput instanceof HTMLInputElement && titleInput.value.trim() === '') {
                    titleInput.value = filenameToTitle(file.name);
                }

                notify(`File "${file.name}" berhasil dimuat ke form.`, 'success');
                importer.value = '';
            };

            reader.onerror = () => {
                notify('Gagal membaca file .bat. Silakan coba lagi.', 'info');
                importer.value = '';
            };

            reader.readAsText(file);
        });
    }

    // 4. Impor file output diagnostik (.txt) otomatis ke form Diagnostic Report
    const reportImporter = document.querySelector('[data-report-importer]');
    const rawOutputInput = document.querySelector('[data-report-raw-output]');

    if (reportImporter instanceof HTMLInputElement && rawOutputInput instanceof HTMLTextAreaElement) {
        const hostnameInput = document.querySelector('[data-report-hostname]');
        const serialInput = document.querySelector('[data-report-serial]');
        const deviceUserInput = document.querySelector('[data-report-device-user]');
        const verdictSelect = document.querySelector('[data-report-verdict]');
        const summaryInput = document.querySelector('[data-report-summary]');

        const parseDiagnosticText = (text) => {
            const normalized = text.replace(/\r\n/g, '\n');

            if (hostnameInput instanceof HTMLInputElement && hostnameInput.value.trim() === '') {
                const hostMatch = normalized.match(/^(?:Komputer|Hostname)\s*:\s*(.+)$/im);
                if (hostMatch?.[1]) {
                    hostnameInput.value = hostMatch[1].trim();
                }
            }

            if (deviceUserInput instanceof HTMLInputElement && deviceUserInput.value.trim() === '') {
                const userMatch = normalized.match(/^Pengguna(?:\s+Aktif)?\s*:\s*(.+)$/im);
                if (userMatch?.[1]) {
                    deviceUserInput.value = userMatch[1].trim();
                }
            }

            if (serialInput instanceof HTMLInputElement && serialInput.value.trim() === '') {
                const inlineSerial = normalized.match(/^Serial Number\s*:\s*(.+)$/im);
                const blockSerial = normalized.match(/--- SERIAL NUMBER BIOS ---\s*\n([^\n]+)/i);
                const serial = (inlineSerial?.[1] ?? blockSerial?.[1] ?? '').trim();
                if (serial && !/^kosong$/i.test(serial)) {
                    serialInput.value = serial;
                }
            }

            const hasilMatch = normalized.match(/\[HASIL\]\s*(.+)$/im);
            if (hasilMatch?.[1]) {
                const hasilText = hasilMatch[1].trim();
                if (summaryInput instanceof HTMLTextAreaElement && summaryInput.value.trim() === '') {
                    summaryInput.value = hasilText;
                }

                if (verdictSelect instanceof HTMLSelectElement) {
                    if (/INCONCLUSIVE/i.test(hasilText)) {
                        verdictSelect.value = 'inconclusive';
                    } else if (/NORMAL|SEHAT|AMAN|BERSIH/i.test(hasilText)) {
                        verdictSelect.value = 'normal';
                    } else if (/BERHASIL/i.test(hasilText)) {
                        verdictSelect.value = 'resolved';
                    } else {
                        verdictSelect.value = 'issue_found';
                    }
                }
            }
        };

        reportImporter.addEventListener('change', () => {
            const file = reportImporter.files?.[0];
            if (!file) {
                return;
            }

            if (file.size > 200000) {
                notify('Ukuran file laporan terlalu besar (maksimal 200 KB).', 'info');
                reportImporter.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = () => {
                const text = typeof reader.result === 'string' ? reader.result : '';
                rawOutputInput.value = text.replace(/\r\n/g, '\n');
                parseDiagnosticText(text);
                notify(`Laporan "${file.name}" berhasil dimuat dan diekstrak.`, 'success');
                reportImporter.value = '';
            };
            reader.readAsText(file);
        });
    }

    // 5. Konfirmasi hapus script / laporan / master data
    document.querySelectorAll('form[data-confirm-delete]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message =
                form.getAttribute('data-confirm-delete') ||
                'Apakah Anda yakin ingin menghapus script ini?';

            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
}
