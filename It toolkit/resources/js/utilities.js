/**
 * Utilitas klien ringan untuk modul IT Utilities (Phase 5):
 * 1. Kalkulator IPv4 Subnet / CIDR
 * 2. Kalkulator Kapasitas RAID & Estimasi Transfer Storage
 * 3. Generator Hostname sesuai standar perusahaan
 * 4. Generator Password aman
 * 5. Filter cepat & salin teks pada halaman Referensi IT
 */

async function copyString(text) {
    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            // fallback
        }
    }

    const helper = document.createElement('textarea');
    helper.value = text;
    helper.setAttribute('readonly', '');
    helper.style.position = 'fixed';
    helper.style.opacity = '0';
    document.body.appendChild(helper);
    helper.select();

    let ok = false;
    try {
        ok = document.execCommand('copy');
    } catch {
        ok = false;
    }

    document.body.removeChild(helper);
    return ok;
}

function ipToInt(ip) {
    const parts = ip.trim().split('.');
    if (parts.length !== 4) {
        return null;
    }

    let result = 0;
    for (const part of parts) {
        if (!/^\d{1,3}$/.test(part)) {
            return null;
        }
        const num = Number(part);
        if (num < 0 || num > 255) {
            return null;
        }
        result = ((result << 8) | num) >>> 0;
    }

    return result;
}

function intToIp(num) {
    return [
        (num >>> 24) & 255,
        (num >>> 16) & 255,
        (num >>> 8) & 255,
        num & 255,
    ].join('.');
}

function initSubnetCalculator() {
    const root = document.querySelector('[data-subnet-calc]');
    if (!root) {
        return;
    }

    const ipInput = root.querySelector('[data-subnet-ip]');
    const cidrInput = root.querySelector('[data-subnet-cidr]');
    const errorEl = root.querySelector('[data-subnet-error]');

    const outNetwork = root.querySelector('[data-out-network]');
    const outBroadcast = root.querySelector('[data-out-broadcast]');
    const outMask = root.querySelector('[data-out-mask]');
    const outWildcard = root.querySelector('[data-out-wildcard]');
    const outRange = root.querySelector('[data-out-range]');
    const outHosts = root.querySelector('[data-out-hosts]');

    const calculate = () => {
        if (!(ipInput instanceof HTMLInputElement) || !(cidrInput instanceof HTMLSelectElement)) {
            return;
        }

        const ipInt = ipToInt(ipInput.value);
        const cidr = Number(cidrInput.value);

        if (ipInt === null || Number.isNaN(cidr) || cidr < 0 || cidr > 32) {
            if (errorEl) {
                errorEl.textContent = 'Format IPv4 tidak valid (contoh: 192.168.10.1).';
                errorEl.classList.remove('hidden');
            }
            return;
        }

        if (errorEl) {
            errorEl.classList.add('hidden');
        }

        const mask = cidr === 0 ? 0 : ((0xffffffff << (32 - cidr)) >>> 0);
        const wildcard = (~mask) >>> 0;
        const network = (ipInt & mask) >>> 0;
        const broadcast = (network | wildcard) >>> 0;

        let usableHosts = 0;
        let rangeText = '-';

        if (cidr === 32) {
            usableHosts = 1;
            rangeText = `${intToIp(network)} (host tunggal)`;
        } else if (cidr === 31) {
            usableHosts = 2;
            rangeText = `${intToIp(network)} — ${intToIp(broadcast)} (point-to-point)`;
        } else {
            usableHosts = Math.max(0, Math.pow(2, 32 - cidr) - 2);
            rangeText = `${intToIp((network + 1) >>> 0)} — ${intToIp((broadcast - 1) >>> 0)}`;
        }

        if (outNetwork) outNetwork.textContent = `${intToIp(network)}/${cidr}`;
        if (outBroadcast) outBroadcast.textContent = intToIp(broadcast);
        if (outMask) outMask.textContent = intToIp(mask);
        if (outWildcard) outWildcard.textContent = intToIp(wildcard);
        if (outRange) outRange.textContent = rangeText;
        if (outHosts) outHosts.textContent = usableHosts.toLocaleString('id-ID');
    };

    ipInput?.addEventListener('input', calculate);
    cidrInput?.addEventListener('change', calculate);
    calculate();
}

function initStorageAndRaidCalculator() {
    const raidRoot = document.querySelector('[data-raid-calc]');
    if (raidRoot) {
        const levelEl = raidRoot.querySelector('[data-raid-level]');
        const countEl = raidRoot.querySelector('[data-raid-count]');
        const sizeEl = raidRoot.querySelector('[data-raid-size]');
        const outUsable = raidRoot.querySelector('[data-out-usable]');
        const outFault = raidRoot.querySelector('[data-out-fault]');
        const outEff = raidRoot.querySelector('[data-out-efficiency]');

        const calcRaid = () => {
            const level = levelEl instanceof HTMLSelectElement ? levelEl.value : 'raid1';
            const n = Math.max(1, Number(countEl instanceof HTMLInputElement ? countEl.value : 2));
            const sizeGb = Math.max(1, Number(sizeEl instanceof HTMLInputElement ? sizeEl.value : 1000));
            const rawGb = n * sizeGb;

            let usable = 0;
            let fault = '-';

            if (level === 'raid0') {
                usable = rawGb;
                fault = '0 disk (tanpa redundansi)';
            } else if (level === 'raid1') {
                usable = n >= 2 ? sizeGb : 0;
                fault = n >= 2 ? `${n - 1} disk` : 'Minimal 2 disk';
            } else if (level === 'raid5') {
                usable = n >= 3 ? (n - 1) * sizeGb : 0;
                fault = n >= 3 ? '1 disk' : 'Minimal 3 disk';
            } else if (level === 'raid6') {
                usable = n >= 4 ? (n - 2) * sizeGb : 0;
                fault = n >= 4 ? '2 disk' : 'Minimal 4 disk';
            } else if (level === 'raid10') {
                usable = n >= 4 && n % 2 === 0 ? (n / 2) * sizeGb : 0;
                fault = n >= 4 && n % 2 === 0 ? '1 disk per pasangan mirror' : 'Minimal 4 disk (genap)';
            }

            const eff = rawGb > 0 ? Math.round((usable / rawGb) * 100) : 0;
            const formatSize = (gb) => (gb >= 1000 ? `${(gb / 1000).toFixed(2)} TB (${gb.toLocaleString('id-ID')} GB)` : `${gb.toLocaleString('id-ID')} GB`);

            if (outUsable) outUsable.textContent = usable > 0 ? formatSize(usable) : 'Konfigurasi tidak valid';
            if (outFault) outFault.textContent = fault;
            if (outEff) outEff.textContent = usable > 0 ? `${eff}% dari ${formatSize(rawGb)}` : '-';
        };

        levelEl?.addEventListener('change', calcRaid);
        countEl?.addEventListener('input', calcRaid);
        sizeEl?.addEventListener('input', calcRaid);
        calcRaid();
    }

    const transferRoot = document.querySelector('[data-transfer-calc]');
    if (transferRoot) {
        const sizeEl = transferRoot.querySelector('[data-transfer-size]');
        const speedEl = transferRoot.querySelector('[data-transfer-speed]');
        const outTime = transferRoot.querySelector('[data-out-time]');
        const outGib = transferRoot.querySelector('[data-out-gib]');

        const calcTransfer = () => {
            const gb = Math.max(0.1, Number(sizeEl instanceof HTMLInputElement ? sizeEl.value : 10));
            const mbps = Math.max(1, Number(speedEl instanceof HTMLSelectElement ? speedEl.value : 100));

            // 1 GB (desimal) = 8000 Megabit; faktor efisiensi jaringan realistis ~85%
            const seconds = Math.round((gb * 8000) / (mbps * 0.85));
            const gib = (gb * 0.93132257).toFixed(2);

            let timeLabel = `${seconds} detik`;
            if (seconds >= 3600) {
                const h = Math.floor(seconds / 3600);
                const m = Math.floor((seconds % 3600) / 60);
                timeLabel = `${h} jam ${m} menit`;
            } else if (seconds >= 60) {
                const m = Math.floor(seconds / 60);
                const s = seconds % 60;
                timeLabel = `${m} menit ${s} detik`;
            }

            if (outTime) outTime.textContent = `~${timeLabel}`;
            if (outGib) outGib.textContent = `${gib} GiB (tampilan Windows)`;
        };

        sizeEl?.addEventListener('input', calcTransfer);
        speedEl?.addEventListener('change', calcTransfer);
        calcTransfer();
    }
}

function initHostnameGenerator(notify) {
    const root = document.querySelector('[data-hostname-gen]');
    if (!root) {
        return;
    }

    const patternEl = root.querySelector('[data-hn-pattern]');
    const typeEl = root.querySelector('[data-hn-type]');
    const deptEl = root.querySelector('[data-hn-dept]');
    const locEl = root.querySelector('[data-hn-loc]');
    const seqEl = root.querySelector('[data-hn-seq]');
    const outEl = root.querySelector('[data-hn-output]');
    const copyBtn = root.querySelector('[data-hn-copy]');

    const render = () => {
        const pattern = patternEl instanceof HTMLInputElement && patternEl.value.trim() !== ''
            ? patternEl.value.trim()
            : '{TYPE}-{DEPT}-{NO}';
        const type = typeEl instanceof HTMLSelectElement ? typeEl.value : 'LT';
        const dept = deptEl instanceof HTMLSelectElement ? deptEl.value : 'IT';
        const loc = locEl instanceof HTMLSelectElement ? locEl.value : 'HQ';
        const rawSeq = Math.max(1, Number(seqEl instanceof HTMLInputElement ? seqEl.value : 1));
        const seq = String(rawSeq).padStart(3, '0');

        let result = pattern
            .replace(/\{TYPE\}/gi, type)
            .replace(/\{DEPT\}/gi, dept)
            .replace(/\{LOKASI\}|\{LOC\}/gi, loc)
            .replace(/\{NO\}|\{SEQ\}/gi, seq)
            .replace(/^(LT|PC|SRV|PRN)(?=-)/i, type)
            .toUpperCase()
            .replace(/[^A-Z0-9-]/g, '')
            .slice(0, 15);

        if (outEl) {
            outEl.textContent = result || `${type}-${dept}-${seq}`;
        }
    };

    [patternEl, typeEl, deptEl, locEl, seqEl].forEach((el) => {
        el?.addEventListener('input', render);
        el?.addEventListener('change', render);
    });

    copyBtn?.addEventListener('click', async () => {
        const text = outEl?.textContent?.trim() ?? '';
        if (text && (await copyString(text))) {
            notify(`Hostname "${text}" disalin ke clipboard.`, 'success');
        }
    });

    render();
}

function initPasswordGenerator(notify) {
    const root = document.querySelector('[data-password-gen]');
    if (!root) {
        return;
    }

    const lengthEl = root.querySelector('[data-pw-length]');
    const symbolsEl = root.querySelector('[data-pw-symbols]');
    const outEl = root.querySelector('[data-pw-output]');
    const genBtn = root.querySelector('[data-pw-generate]');
    const copyBtn = root.querySelector('[data-pw-copy]');

    const generate = () => {
        const len = Math.min(32, Math.max(8, Number(lengthEl instanceof HTMLSelectElement ? lengthEl.value : 14)));
        const useSymbols = symbolsEl instanceof HTMLInputElement ? symbolsEl.checked : true;

        // Hindari karakter membingungkan (0, O, I, l, 1) agar mudah diketik pengguna
        const upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        const lower = 'abcdefghijkmnopqrstuvwxyz';
        const digits = '23456789';
        const symbols = '!@#$%&*-_';
        const pool = upper + lower + digits + (useSymbols ? symbols : '');

        const randomValues = new Uint32Array(len);
        window.crypto.getRandomValues(randomValues);

        const chars = [
            upper[randomValues[0] % upper.length],
            lower[randomValues[1] % lower.length],
            digits[randomValues[2] % digits.length],
        ];
        if (useSymbols) {
            chars.push(symbols[randomValues[3] % symbols.length]);
        }

        for (let i = chars.length; i < len; i++) {
            chars.push(pool[randomValues[i] % pool.length]);
        }

        // Fisher-Yates shuffle
        const shuffleValues = new Uint32Array(chars.length);
        window.crypto.getRandomValues(shuffleValues);
        for (let i = chars.length - 1; i > 0; i--) {
            const j = shuffleValues[i] % (i + 1);
            [chars[i], chars[j]] = [chars[j], chars[i]];
        }

        if (outEl) {
            outEl.textContent = chars.join('');
        }
    };

    genBtn?.addEventListener('click', generate);
    lengthEl?.addEventListener('change', generate);
    symbolsEl?.addEventListener('change', generate);

    copyBtn?.addEventListener('click', async () => {
        const text = outEl?.textContent?.trim() ?? '';
        if (text && (await copyString(text))) {
            notify('Password sementara disalin ke clipboard.', 'success');
        }
    });

    generate();
}

function initReferenceHelpers(notify) {
    const filterInput = document.querySelector('[data-ref-filter]');
    if (filterInput instanceof HTMLInputElement) {
        filterInput.addEventListener('input', () => {
            const q = filterInput.value.trim().toLowerCase();
            document.querySelectorAll('[data-ref-row]').forEach((row) => {
                const haystack = (row.textContent ?? '').toLowerCase();
                row.classList.toggle('hidden', q !== '' && !haystack.includes(q));
            });
        });
    }

    document.querySelectorAll('[data-copy-text]').forEach((button) => {
        button.addEventListener('click', async () => {
            const text = button.getAttribute('data-copy-text') ?? '';
            if (text && (await copyString(text))) {
                notify(`"${text}" disalin ke clipboard.`, 'success');
            }
        });
    });
}

function initMacFormatter(notify) {
    const root = document.querySelector('[data-mac-gen]');
    if (!root) return;

    const inputEl = root.querySelector('[data-mac-input]');
    const colonEl = root.querySelector('[data-mac-colon]');
    const dashEl = root.querySelector('[data-mac-dash]');
    const ciscoEl = root.querySelector('[data-mac-cisco]');
    const bareEl = root.querySelector('[data-mac-bare]');
    const errorEl = root.querySelector('[data-mac-error]');

    function update() {
        const raw = (inputEl?.value ?? '').replace(/[^a-fA-F0-9]/g, '').toUpperCase();
        if (raw.length !== 12) {
            if (errorEl) {
                errorEl.textContent = raw.length === 0 ? '' : 'MAC Address harus tepat 12 karakter heksadesimal.';
                errorEl.classList.toggle('hidden', raw.length === 0);
            }
            [colonEl, dashEl, ciscoEl, bareEl].forEach((el) => {
                if (el) el.textContent = '-';
            });
            return;
        }

        if (errorEl) {
            errorEl.textContent = '';
            errorEl.classList.add('hidden');
        }
        const pairs = raw.match(/.{2}/g) ?? [];
        const quads = raw.toLowerCase().match(/.{4}/g) ?? [];
        if (colonEl) colonEl.textContent = pairs.join(':');
        if (dashEl) dashEl.textContent = pairs.join('-');
        if (ciscoEl) ciscoEl.textContent = quads.join('.');
        if (bareEl) bareEl.textContent = raw;
    }

    inputEl?.addEventListener('input', update);
    root.querySelectorAll('[data-mac-copy-target]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const target = root.querySelector(btn.getAttribute('data-mac-copy-target') ?? '');
            const text = target?.textContent?.trim() ?? '';
            if (text && text !== '-' && (await copyString(text))) {
                notify(`MAC ${text} disalin ke clipboard.`, 'success');
            }
        });
    });

    update();
}

function initBase64AndTimestamp(notify) {
    const root = document.querySelector('[data-codec-tool]');
    if (!root) return;

    const b64Plain = root.querySelector('[data-b64-plain]');
    const b64Encoded = root.querySelector('[data-b64-encoded]');
    const b64Err = root.querySelector('[data-b64-error]');
    const tsInput = root.querySelector('[data-ts-input]');
    const tsLocal = root.querySelector('[data-ts-local]');
    const tsUtc = root.querySelector('[data-ts-utc]');
    const tsNowBtn = root.querySelector('[data-ts-now]');

    b64Plain?.addEventListener('input', () => {
        try {
            if (b64Err) b64Err.classList.add('hidden');
            const bytes = new TextEncoder().encode(b64Plain.value);
            let bin = '';
            bytes.forEach((b) => { bin += String.fromCharCode(b); });
            if (b64Encoded) b64Encoded.value = b64Plain.value === '' ? '' : btoa(bin);
        } catch {
            if (b64Err) {
                b64Err.textContent = 'Gagal mengodekan teks ke Base64.';
                b64Err.classList.remove('hidden');
            }
        }
    });

    b64Encoded?.addEventListener('input', () => {
        const val = b64Encoded.value.trim();
        if (val === '') {
            if (b64Plain) b64Plain.value = '';
            if (b64Err) b64Err.classList.add('hidden');
            return;
        }
        try {
            const bin = atob(val);
            const bytes = Uint8Array.from(bin, (c) => c.charCodeAt(0));
            if (b64Plain) b64Plain.value = new TextDecoder().decode(bytes);
            if (b64Err) b64Err.classList.add('hidden');
        } catch {
            if (b64Err) {
                b64Err.textContent = 'String Base64 tidak valid.';
                b64Err.classList.remove('hidden');
            }
        }
    });

    function updateTs() {
        const raw = (tsInput?.value ?? '').trim();
        if (!/^\d+$/.test(raw)) {
            if (tsLocal) tsLocal.textContent = '-';
            if (tsUtc) tsUtc.textContent = '-';
            return;
        }
        const num = Number(raw);
        const ms = raw.length >= 13 ? num : num * 1000;
        const d = new Date(ms);
        if (Number.isNaN(d.getTime())) {
            if (tsLocal) tsLocal.textContent = '-';
            if (tsUtc) tsUtc.textContent = '-';
            return;
        }
        if (tsLocal) tsLocal.textContent = d.toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'medium' });
        if (tsUtc) tsUtc.textContent = d.toISOString();
    }

    tsInput?.addEventListener('input', updateTs);
    tsNowBtn?.addEventListener('click', () => {
        if (tsInput) tsInput.value = String(Math.floor(Date.now() / 1000));
        updateTs();
        notify('Timestamp saat ini diisi.', 'info');
    });

    if (tsInput && !tsInput.value) {
        tsInput.value = String(Math.floor(Date.now() / 1000));
    }
    updateTs();
}

/**
 * @param {(message: string, tone?: 'neutral' | 'info' | 'success') => void} notify
 */
export function initUtilities(notify) {
    initSubnetCalculator();
    initStorageAndRaidCalculator();
    initHostnameGenerator(notify);
    initPasswordGenerator(notify);
    initMacFormatter(notify);
    initBase64AndTimestamp(notify);
    initReferenceHelpers(notify);
}
