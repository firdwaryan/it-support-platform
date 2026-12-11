/**
 * Interaksi formulir Purchase Request:
 * - Tambah / hapus baris item dinamis
 * - Hitung subtotal item, total ongkir per platform/baris, biaya lain, diskon & grand total secara langsung
 */
export function initProcurement() {
    const form = document.querySelector('[data-pr-form]');
    if (!form) {
        return;
    }

    const container = form.querySelector('[data-pr-items]');
    const template = form.querySelector('template[data-pr-item-template]');
    const addButton = form.querySelector('[data-pr-add-item]');
    const itemsTotalEl = form.querySelector('[data-pr-items-total]');
    const shippingTotalEl = form.querySelector('[data-pr-shipping-total]');
    const otherFeesInput = form.querySelector('[data-pr-other-fees]');
    const discountInput = form.querySelector('[data-pr-discount]');
    const totalEl = form.querySelector('[data-pr-grand-total]');
    const currency = form.getAttribute('data-pr-currency') || 'IDR';
    const symbol = form.getAttribute('data-pr-currency-symbol') || 'Rp';

    if (!container || !template) {
        return;
    }

    const formatMoney = (amount) => {
        const value = Number.isFinite(amount) ? amount : 0;
        if (currency === 'IDR') {
            return `${symbol} ${Math.round(value).toLocaleString('id-ID')}`;
        }

        return `${symbol} ${value.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })}`;
    };

    const reindexAndCalculate = () => {
        const rows = Array.from(container.querySelectorAll('[data-pr-item-row]'));
        let itemsTotal = 0;
        let shippingTotal = 0;

        rows.forEach((row, index) => {
            const label = row.querySelector('[data-pr-row-number]');
            if (label) {
                label.textContent = `#${index + 1}`;
            }

            row.querySelectorAll('[data-field]').forEach((input) => {
                const field = input.getAttribute('data-field');
                if (field) {
                    input.name = `items[${index}][${field}]`;
                }
            });

            const qtyInput = row.querySelector('[data-field="quantity"]');
            const priceInput = row.querySelector('[data-field="estimated_unit_price"]');
            const shipInput = row.querySelector('[data-field="shipping_cost"]');
            const subtotalEl = row.querySelector('[data-pr-row-subtotal]');

            const qty = Math.max(0, Number.parseInt(qtyInput?.value || '0', 10) || 0);
            const price = Math.max(0, Number.parseFloat(priceInput?.value || '0') || 0);
            const ship = Math.max(0, Number.parseFloat(shipInput?.value || '0') || 0);
            const rowSubtotal = qty * price;

            itemsTotal += rowSubtotal;
            shippingTotal += ship;

            if (subtotalEl) {
                subtotalEl.textContent = formatMoney(rowSubtotal + ship);
            }

            const removeBtn = row.querySelector('[data-pr-remove-item]');
            if (removeBtn) {
                removeBtn.disabled = rows.length <= 1;
                removeBtn.style.opacity = rows.length <= 1 ? '0.35' : '1';
            }
        });

        const otherFees = Math.max(0, Number.parseFloat(otherFeesInput?.value || '0') || 0);
        const discount = Math.max(0, Number.parseFloat(discountInput?.value || '0') || 0);
        const grandTotal = Math.max(0, itemsTotal + shippingTotal + otherFees - discount);

        if (itemsTotalEl) {
            itemsTotalEl.textContent = formatMoney(itemsTotal);
        }
        if (shippingTotalEl) {
            shippingTotalEl.textContent = formatMoney(shippingTotal);
        }
        if (totalEl) {
            totalEl.textContent = formatMoney(grandTotal);
        }
    };

    if (addButton) {
        addButton.addEventListener('click', () => {
            const clone = template.content.cloneNode(true);
            container.appendChild(clone);
            reindexAndCalculate();

            const rows = container.querySelectorAll('[data-pr-item-row]');
            const lastRow = rows[rows.length - 1];
            const firstInput = lastRow?.querySelector('[data-field="item_name"]');
            firstInput?.focus();
        });
    }

    container.addEventListener('click', (event) => {
        const removeBtn = event.target.closest('[data-pr-remove-item]');
        if (!removeBtn) {
            return;
        }

        const rows = container.querySelectorAll('[data-pr-item-row]');
        if (rows.length <= 1) {
            return;
        }

        const row = removeBtn.closest('[data-pr-item-row]');
        row?.remove();
        reindexAndCalculate();
    });

    container.addEventListener('input', (event) => {
        if (
            event.target.matches('[data-field="quantity"]') ||
            event.target.matches('[data-field="estimated_unit_price"]') ||
            event.target.matches('[data-field="shipping_cost"]')
        ) {
            reindexAndCalculate();
        }
    });

    otherFeesInput?.addEventListener('input', reindexAndCalculate);
    discountInput?.addEventListener('input', reindexAndCalculate);

    reindexAndCalculate();
}
