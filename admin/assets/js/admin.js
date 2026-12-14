(function () {
    'use strict';
    const donationDialog = document.getElementById('si-donation-dialog');
    const donationOpen = document.querySelector('[data-si-donate-open]');
    const donationClose = document.querySelector('[data-si-donate-close]');
    const donationQrs = document.querySelectorAll('[data-si-donation-qr]');
    const donationCopies = document.querySelectorAll('[data-si-copy-wallet]');

    if (donationDialog && donationOpen && typeof donationDialog.showModal === 'function') {
        donationOpen.addEventListener('click', () => donationDialog.showModal());
        if (donationClose) {
            donationClose.addEventListener('click', () => donationDialog.close());
        }
        donationDialog.addEventListener('click', event => {
            if (event.target === donationDialog) donationDialog.close();
        });
    }

    donationQrs.forEach(donationQr => {
        try {
            if (typeof window.qrcode !== 'function') {
                throw new Error('QR generator is unavailable.');
            }
            const qr = window.qrcode(0, 'M');
            qr.addData(donationQr.getAttribute('data-qr-value') || '');
            qr.make();
            donationQr.innerHTML = qr.createSvgTag(4, 4);
        } catch (error) {
            donationQr.textContent = donationQr.getAttribute('data-error-message') || 'QR code could not be generated.';
        }
    });

    const donationCurrency = document.getElementById('si-donation-currency');
    if (donationCurrency) {
        const donationWallets = document.querySelectorAll('[data-si-donation-wallet]');
        const showDonationWallet = value => {
            donationWallets.forEach(wallet => {
                wallet.hidden = wallet.getAttribute('data-si-donation-wallet') !== value;
            });
        };
        donationCurrency.addEventListener('change', () => showDonationWallet(donationCurrency.value));
        showDonationWallet(donationCurrency.value);
    }

    donationCopies.forEach(donationCopy => {
        donationCopy.addEventListener('click', async () => {
            const section = donationCopy.closest('.si-donation-crypto');
            const address = section ? section.querySelector('.si-donation-address') : null;
            const status = section ? section.querySelector('[data-si-copy-status]') : null;
            if (!address || !status) return;

            const fallbackCopy = () => {
                const field = document.createElement('textarea');
                field.value = address.textContent || '';
                field.setAttribute('readonly', 'readonly');
                field.style.position = 'fixed';
                field.style.opacity = '0';
                document.body.appendChild(field);
                field.select();
                const copied = document.execCommand('copy');
                field.remove();
                return copied;
            };

            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(address.textContent || '');
                } else if (!fallbackCopy()) {
                    throw new Error('Clipboard copy was rejected.');
                }
                status.textContent = donationCopy.getAttribute('data-copy-success') || '';
            } catch (error) {
                status.textContent = donationCopy.getAttribute('data-copy-error') || '';
            }
        });
    });

    // First-visit product tour; completion is stored per WordPress user in this browser.
    if (typeof ShopInspectorAdmin !== 'undefined') {
        const tourOverlay = document.getElementById('si-tour-overlay');
        const tourLauncher = document.getElementById('si-tour-launcher');
        if (tourOverlay && tourLauncher) {
            const t = ShopInspectorAdmin.strings || {};
            const tourSteps = [
                { target: '.si-tabs', title: t.tourDashboardTitle, text: t.tourDashboardText },
                { target: '.si-hero', title: t.tourScanTitle, text: t.tourScanText },
                { target: '.si-stats', title: t.tourStatsTitle, text: t.tourStatsText },
                { target: '.si-panel', title: t.tourResultsTitle, text: t.tourResultsText },
                { target: '.si-side', title: t.tourReportsTitle, text: t.tourReportsText }
            ].filter(step => document.querySelector(step.target));
            let tourIndex = 0;
            const tourCard = tourOverlay.querySelector('.si-tour-card');
            const tourTitle = document.getElementById('si-tour-title');
            const tourDescription = document.getElementById('si-tour-description');
            const tourCount = document.getElementById('si-tour-count');
            const tourProgress = document.getElementById('si-tour-progress');
            const prevButton = document.getElementById('si-tour-prev');
            const nextButton = document.getElementById('si-tour-next');
            const skipButton = document.getElementById('si-tour-skip');
            let highlighted = null;
            const storageKey = 'shopInspectorTourCompleted_' + String(ShopInspectorAdmin.userId || 'user');
            const clearHighlight = () => {
                if (highlighted) highlighted.classList.remove('si-tour-highlight');
                highlighted = null;
            };
            const closeTour = completed => {
                clearHighlight();
                tourOverlay.hidden = true;
                document.body.classList.remove('si-tour-open');
                if (completed) {
                    try { window.localStorage.setItem(storageKey, '1'); } catch (error) { /* Storage may be disabled. */ }
                }
            };
            const showTourStep = () => {
                clearHighlight();
                const step = tourSteps[tourIndex];
                if (!step) return closeTour(true);
                highlighted = document.querySelector(step.target);
                if (highlighted) {
                    highlighted.classList.add('si-tour-highlight');
                    highlighted.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                tourTitle.textContent = step.title || t.tourTitle || 'Shop Inspector';
                tourDescription.textContent = step.text || '';
                tourCount.textContent = (t.tourStep || 'Step {current} of {total}')
                    .replace('{current}', String(tourIndex + 1)).replace('{total}', String(tourSteps.length));
                tourProgress.style.width = ((tourIndex + 1) / tourSteps.length * 100) + '%';
                prevButton.textContent = t.tourPrevious || 'Previous';
                prevButton.disabled = tourIndex === 0;
                nextButton.textContent = tourIndex === tourSteps.length - 1 ? (t.tourFinish || 'Finish') : (t.tourNext || 'Next');
                skipButton.textContent = t.tourSkip || 'Skip tour';
            };
            const openTour = () => {
                if (!tourSteps.length) return;
                tourIndex = 0;
                tourOverlay.hidden = false;
                document.body.classList.add('si-tour-open');
                showTourStep();
                nextButton.focus();
            };
            tourLauncher.addEventListener('click', openTour);
            prevButton.addEventListener('click', () => { if (tourIndex > 0) { tourIndex--; showTourStep(); } });
            nextButton.addEventListener('click', () => {
                if (tourIndex < tourSteps.length - 1) { tourIndex++; showTourStep(); }
                else closeTour(true);
            });
            skipButton.addEventListener('click', () => closeTour(true));
            document.getElementById('si-tour-close').addEventListener('click', () => closeTour(true));
            tourOverlay.addEventListener('click', event => { if (event.target === tourOverlay) closeTour(true); });
            document.addEventListener('keydown', event => { if (event.key === 'Escape' && !tourOverlay.hidden) closeTour(true); });
            let hasSeenTour = false;
            try { hasSeenTour = window.localStorage.getItem(storageKey) === '1'; } catch (error) { /* Start tour when storage is unavailable. */ }
            if (!hasSeenTour && document.querySelector('.si-hero')) window.setTimeout(openTour, 450);
        }
    }

    const start = document.getElementById('si-start-scan');
    const body = document.getElementById('si-results-body');
    if (!start || !body || typeof ShopInspectorAdmin === 'undefined') return;

    let allRows = Array.isArray(ShopInspectorAdmin.results) ? ShopInspectorAdmin.results : [];
    const previousRows = allRows.slice();
    const progressWrap = document.getElementById('si-progress-wrap');
    const progressBar = document.getElementById('si-progress-bar');
    const progressText = document.getElementById('si-progress-text');
    let editorModal = null;
    let lastEditLink = null;
    let currentPage = 1;

    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, c => ({
            '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;'
        }[c]));
    }
    const ROW_STATUSES = ['good', 'warning', 'bad'];
    const ROW_REQUIRED_KEYS = ['id', 'name', 'sku', 'type', 'edit_url', 'score', 'issues', 'status'];
    // Same pattern as Shop_Inspector_Admin::to_finite_number() in PHP.
    const NUMERIC_STRING = /^[+-]?(?:\d+(?:\.\d*)?|\.\d+)(?:[eE][+-]?\d+)?$/;
    function isPlainObject(value) {
        return value !== null && typeof value === 'object' && !Array.isArray(value);
    }
    function toFiniteNumber(value) {
        if (typeof value === 'string') {
            value = NUMERIC_STRING.test(value) ? Number(value) : null;
        }
        return typeof value === 'number' && Number.isFinite(value) ? value : null;
    }
    function normalizeIssue(issue) {
        if (!isPlainObject(issue) || typeof issue.code !== 'string' || typeof issue.label !== 'string') {
            return null;
        }
        const weight = toFiniteNumber(issue.weight);
        if (weight === null || weight < 0) {
            return null;
        }
        return { code: issue.code, label: issue.label, weight: weight };
    }
    // Returns a safe copy of a product row, or null when the row does not match the PHP scanner output.
    function normalizeRow(row) {
        if (!isPlainObject(row)) return null;
        if (!ROW_REQUIRED_KEYS.every(key => Object.prototype.hasOwnProperty.call(row, key))) return null;
        const id = toFiniteNumber(row.id);
        const score = toFiniteNumber(row.score);
        if (id === null || !Number.isSafeInteger(id) || id < 1) return null;
        if (score === null || score < 0 || score > 100) return null;
        if (typeof row.name !== 'string' || typeof row.type !== 'string') return null;
        if (!Array.isArray(row.issues) || !ROW_STATUSES.includes(row.status)) return null;
        if (row.sku !== null && typeof row.sku !== 'string' && !(typeof row.sku === 'number' && Number.isFinite(row.sku))) return null;
        if (row.edit_url !== null && typeof row.edit_url !== 'string') return null;
        // Same thresholds as Shop_Inspector_Scanner::inspect_product().
        const expected = score >= 85 ? 'good' : (score >= 60 ? 'warning' : 'bad');
        if (row.status !== expected) return null;
        const issues = row.issues.map(normalizeIssue);
        if (issues.some(issue => issue === null)) return null;
        return {
            id: id,
            name: row.name,
            sku: row.sku === null ? '' : String(row.sku),
            type: row.type,
            edit_url: row.edit_url === null ? '' : row.edit_url,
            score: score,
            issues: issues,
            status: row.status
        };
    }
    function updateIssueFilter(rows) {
        const control = document.getElementById('si-issue-filter');
        const selected = control.value;
        const issues = new Map();

        rows.forEach(row => row.issues.forEach(issue => {
            if (issue.code && !issues.has(issue.code)) {
                issues.set(issue.code, issue.label);
            }
        }));

        const options = Array.from(issues.entries()).sort((a, b) =>
            a[1].localeCompare(b[1], ShopInspectorAdmin.locale)
        );
        control.innerHTML = `<option value="all">${esc(ShopInspectorAdmin.strings.allIssues)}</option>` +
            options.map(([code, label]) =>
                `<option value="${esc(code)}">${esc(label)}</option>`
            ).join('');
        control.value = selected === 'all' || issues.has(selected) ? selected : 'all';
    }
    function updatePagination(totalRows, pageCount, pageSize) {
        const status = ShopInspectorAdmin.strings.pageStatus
            .replace('{current}', String(currentPage))
            .replace('{total}', String(pageCount));
        const count = ShopInspectorAdmin.strings.resultCount.replace('{count}', String(totalRows));

        document.getElementById('si-page-status').textContent = `${status} · ${count}`;
        document.getElementById('si-prev-page').disabled = currentPage <= 1;
        document.getElementById('si-next-page').disabled = currentPage >= pageCount;
        document.getElementById('si-page-size').value = String(pageSize);
    }
    function render(rows) {
        const query = (document.getElementById('si-search').value || '').toLowerCase();
        const issueFilter = document.getElementById('si-issue-filter');
        const safeRows = (Array.isArray(rows) ? rows : []).map(normalizeRow).filter(Boolean);
        updateIssueFilter(safeRows);
        const filtered = safeRows.filter(row => {
            const matchesName = row.name.toLowerCase().includes(query);
            const matchesIssue = issueFilter.value === 'all' ||
                row.issues.some(issue => issue.code === issueFilter.value);
            return matchesName && matchesIssue;
        });
        const requestedPageSize = Number(document.getElementById('si-page-size').value);
        const pageSize = [10, 25, 50].includes(requestedPageSize) ? requestedPageSize : 10;
        const pageCount = Math.max(1, Math.ceil(filtered.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        const firstRow = (currentPage - 1) * pageSize;
        const pageRows = filtered.slice(firstRow, firstRow + pageSize);

        body.innerHTML = pageRows.length ? pageRows.map(row => {
            const problems = row.issues.map(issue => `<span class="si-pill">${esc(issue.label)}</span>`).join('') || `<span class="si-pill si-pill-none">${esc(ShopInspectorAdmin.strings.noIssuesDetected)}</span>`;
            const detailsId = `si-product-fields-${row.id}`;
            const toggleLabel = esc(ShopInspectorAdmin.strings.expandRow);
            let editLink = `<span>${esc(ShopInspectorAdmin.strings.editUnavailable)}</span>`;
            if (typeof row.edit_url === 'string' && row.edit_url.trim()) {
                try {
                    const editUrl = new URL(row.edit_url, window.location.href);
                    if ((editUrl.protocol === 'http:' || editUrl.protocol === 'https:') &&
                        editUrl.origin === window.location.origin) {
                        editLink = `<a class="si-edit-product" href="${esc(editUrl.href)}">${esc(ShopInspectorAdmin.strings.editProduct)}</a>`;
                    }
                } catch (error) {
                    // Invalid URLs are shown as plain text instead of links.
                }
            }
            return `<tr data-status="${esc(row.status)}">
                <td><button type="button" class="si-row-toggle" data-product-id="${esc(row.id)}" aria-expanded="false" aria-controls="${detailsId}" aria-label="${toggleLabel}" title="${toggleLabel}"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button><strong>${esc(row.name)}</strong><small>#${esc(row.id)}</small></td>
                <td>${esc(row.sku || '—')}</td>
                <td><span class="si-score ${esc(row.status)}">${esc(row.score)}/100</span></td>
                <td>${problems}</td>
                <td>${editLink}</td></tr>
                <tr class="si-edit-details" data-product-id="${esc(row.id)}" id="${detailsId}" hidden><td colspan="5"><div class="si-inline-edit-panel" data-product-id="${esc(row.id)}"><p>${esc(ShopInspectorAdmin.strings.loadingEditFields)}</p></div></td></tr>`;
        }).join('') : `<tr><td colspan="5" class="si-empty">${esc(ShopInspectorAdmin.strings.noProductsMatch)}</td></tr>`;
        updatePagination(filtered.length, pageCount, pageSize);
    }

    async function productEditRequest(action, productId, fields) {
        const data = new URLSearchParams({
            action: action,
            nonce: ShopInspectorAdmin.nonce,
            product_id: String(productId)
        });
        if (fields) data.set('fields', JSON.stringify(fields));

        const response = await fetch(ShopInspectorAdmin.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: data.toString()
        });

        let json;
        try {
            json = await response.json();
        } catch (error) {
            throw new Error(ShopInspectorAdmin.strings.editFieldsError);
        }

        if (!response.ok || !json || json.success !== true || !json.data) {
            const message = json && json.data && typeof json.data.message === 'string'
                ? json.data.message
                : ShopInspectorAdmin.strings.editFieldsError;
            throw new Error(message);
        }

        return json.data;
    }

    function renderProductEditForm(data) {
        const fields = data.fields || {};
        const sections = [];
        let canSave = false;
        const label = value => `<label>${esc(value)}</label>`;
        const fullEditorLink = data.edit_url
            ? `<a class="si-edit-product" href="${esc(data.edit_url)}">${esc(ShopInspectorAdmin.strings.editProduct)}</a>`
            : '';
        const input = (field, value, type, extra) =>
            `<input type="${type || 'text'}" data-field="${field}" data-original-value="${esc(value)}" value="${esc(value)}"${extra || ''}>`;
        const textarea = (field, value, extra) =>
            `<textarea data-field="${field}" data-original-value="${esc(value)}" rows="4"${extra || ''}>${esc(value)}</textarea>`;

        if (fields.image) {
            canSave = true;
            sections.push(`<div class="si-inline-field si-inline-image">${label(fields.image.label)}<div class="si-image-picker"><img class="si-image-preview" src="${esc(fields.image.url || '')}" alt=""${fields.image.url ? '' : ' hidden'}><input type="hidden" data-field="image_id" data-original-value="${esc(fields.image.id || '')}" value="${esc(fields.image.id || '')}"><button type="button" class="button" data-action="choose-image">${esc(ShopInspectorAdmin.strings.chooseImage)}</button></div></div>`);
        }
        if (fields.price) {
            canSave = true;
            sections.push(`<div class="si-inline-field">${label(fields.price.regular_label)}${input('regular_price', fields.price.regular_price, 'number', ' min="0" step="any"')}</div><div class="si-inline-field">${label(fields.price.sale_label)}${input('sale_price', fields.price.sale_price, 'number', ' min="0" step="any"')}</div>`);
        }
        if (fields.variation_prices) {
            canSave = fields.variation_prices.items.length > 0 || canSave;
            const items = fields.variation_prices.items.map(item => `<fieldset class="si-variation-edit" data-variation-id="${esc(item.id)}"><legend>${esc(item.name)}</legend><div class="si-inline-field">${label(fields.variation_prices.regular_label)}<input type="number" min="0" step="any" data-variation-regular-price data-original-value="${esc(item.regular_price)}" value="${esc(item.regular_price)}"></div><div class="si-inline-field">${label(fields.variation_prices.sale_label)}<input type="number" min="0" step="any" data-variation-sale-price data-original-value="${esc(item.sale_price)}" value="${esc(item.sale_price)}"></div></fieldset>`).join('');
            sections.push(`<section class="si-variation-fields"><h3>${esc(fields.variation_prices.label)}</h3>${items || `<p>${esc(ShopInspectorAdmin.strings.noEditableFields)} ${fullEditorLink}</p>`}</section>`);
        }
        if (fields.weight) {
            canSave = true;
            sections.push(`<div class="si-inline-field">${label(fields.weight.label)}${input('weight', fields.weight.value, 'number', ' min="0.0000001" step="any"')}<small>${esc(fields.weight.unit)}</small></div>`);
        }
        if (fields.variation_weights) {
            canSave = fields.variation_weights.items.length > 0 || canSave;
            const items = fields.variation_weights.items.map(item => `<fieldset class="si-variation-edit" data-variation-id="${esc(item.id)}"><legend>${esc(item.name)}</legend><div class="si-inline-field">${label(fields.variation_weights.label)}<input type="number" min="0.0000001" step="any" data-variation-weight data-original-value="${esc(item.weight)}" value="${esc(item.weight)}"><small>${esc(fields.variation_weights.unit)}</small></div></fieldset>`).join('');
            sections.push(`<section class="si-variation-fields"><h3>${esc(fields.variation_weights.label)}</h3>${items || `<p>${esc(ShopInspectorAdmin.strings.noEditableFields)} ${fullEditorLink}</p>`}</section>`);
        }
        if (fields.short_description) {
            canSave = true;
            sections.push(`<div class="si-inline-field si-inline-field-wide">${label(fields.short_description.label)}${textarea('short_description', fields.short_description.value)}</div>`);
        }
        if (fields.description) {
            canSave = true;
            sections.push(`<div class="si-inline-field si-inline-field-wide">${label(fields.description.label)}${textarea('description', fields.description.value)}</div>`);
        }
        if (fields.sku) {
            canSave = true;
            sections.push(`<div class="si-inline-field">${label(fields.sku.label)}${input('sku', fields.sku.value, 'text')}</div>`);
        }
        if (fields.category) {
            canSave = true;
            const selectedIds = fields.category.selected_ids.map(String).sort();
            const selected = new Set(selectedIds);
            const options = fields.category.terms.map(term => `<option value="${esc(term.id)}"${selected.has(String(term.id)) ? ' selected' : ''}>${esc(term.name)}</option>`).join('');
            sections.push(`<div class="si-inline-field">${label(fields.category.label)}<select data-field="category_ids" data-original-value="${esc(JSON.stringify(selectedIds))}" multiple size="5">${options}</select></div>`);
        }
        if (fields.shipping_class) {
            canSave = true;
            const selectedClassId = String(fields.shipping_class.selected_id || '');
            const classOptions = fields.shipping_class.terms.map(term => `<option value="${esc(term.id)}"${selectedClassId === String(term.id) ? ' selected' : ''}>${esc(term.name)}</option>`).join('');
            sections.push(`<div class="si-inline-field">${label(fields.shipping_class.label)}<select data-field="shipping_class_id" data-original-value="${esc(selectedClassId)}"><option value="">${esc(fields.shipping_class.none_label)}</option>${classOptions}</select></div>`);
        }
        if (fields.stock) {
            canSave = true;
            if (fields.stock.is_variable && fields.stock.items.length) {
                const items = fields.stock.items.map(item => {
                    if (item.manages_stock) {
                        const quantity = item.stock_quantity == null ? '' : item.stock_quantity;
                        return `<fieldset class="si-variation-edit" data-variation-id="${esc(item.id)}"><legend>${esc(item.name)}</legend><div class="si-inline-field">${label(fields.stock.quantity_label)}<input type="number" min="0" step="1" data-variation-stock-quantity data-original-value="${esc(quantity)}" value="${esc(quantity)}"></div></fieldset>`;
                    }
                    const status = ['outofstock', 'onbackorder'].includes(item.stock_status) ? item.stock_status : 'instock';
                    return `<fieldset class="si-variation-edit" data-variation-id="${esc(item.id)}"><legend>${esc(item.name)}</legend><div class="si-inline-field">${label(fields.stock.status_label)}<select data-variation-stock-status data-original-value="${esc(status)}"><option value="instock"${status === 'instock' ? ' selected' : ''}>${esc(ShopInspectorAdmin.strings.inStock)}</option><option value="outofstock"${status === 'outofstock' ? ' selected' : ''}>${esc(ShopInspectorAdmin.strings.outOfStock)}</option><option value="onbackorder"${status === 'onbackorder' ? ' selected' : ''}>${esc(ShopInspectorAdmin.strings.onBackorder)}</option></select></div></fieldset>`;
                }).join('');
                sections.push(`<section class="si-variation-fields"><h3>${esc(fields.stock.label)}</h3>${items}</section>`);
            } else if (fields.stock.manages_stock) {
                sections.push(`<div class="si-inline-field">${label(fields.stock.quantity_label)}${input('stock_quantity', fields.stock.quantity == null ? '' : fields.stock.quantity, 'number', ' min="0" step="1"')}</div>`);
            } else {
                const status = ['outofstock', 'onbackorder'].includes(fields.stock.status) ? fields.stock.status : 'instock';
                sections.push(`<div class="si-inline-field">${label(fields.stock.label)}<select data-field="stock_status" data-original-value="${esc(status)}"><option value="instock"${status === 'instock' ? ' selected' : ''}>${esc(ShopInspectorAdmin.strings.inStock)}</option><option value="outofstock"${status === 'outofstock' ? ' selected' : ''}>${esc(ShopInspectorAdmin.strings.outOfStock)}</option><option value="onbackorder"${status === 'onbackorder' ? ' selected' : ''}>${esc(ShopInspectorAdmin.strings.onBackorder)}</option></select></div>`);
            }
        }
        if (fields.weight_unit) {
            sections.push(`<div class="si-inline-notice"><strong>${esc(fields.weight_unit.label)} (${esc(fields.weight_unit.unit)}):</strong> ${esc(fields.weight_unit.message)} <a href="${esc(fields.weight_unit.settings_url)}">${esc(ShopInspectorAdmin.strings.weightSettings)}</a></div>`);
        }

        if (!canSave) {
            return `<div class="si-inline-edit-message">${sections.join('') || `<p>${esc(ShopInspectorAdmin.strings.noEditableFields)}</p>`}</div>`;
        }

        return `<form class="si-inline-edit-form" data-product-id="${esc(data.product_id)}" novalidate><div class="si-inline-edit-fields">${sections.join('')}</div><div class="si-inline-edit-actions"><button type="submit" class="button button-primary" disabled>${esc(ShopInspectorAdmin.strings.saveChanges)}</button><span class="si-inline-edit-status" role="status" aria-live="polite"></span></div></form>`;
    }

    async function loadProductEditFields(panel, successMessage) {
        panel.innerHTML = `<p>${esc(ShopInspectorAdmin.strings.loadingEditFields)}</p>`;
        try {
            const data = await productEditRequest('shop_inspector_get_product_edit_fields', panel.dataset.productId);
            panel.innerHTML = renderProductEditForm(data);
            const form = panel.querySelector('.si-inline-edit-form');
            if (form) updateProductEditSaveButton(form);
            if (successMessage) {
                const status = panel.querySelector('.si-inline-edit-status');
                if (status) status.textContent = successMessage;
            }
        } catch (error) {
            panel.innerHTML = `<p class="si-inline-edit-error">${esc(error.message || ShopInspectorAdmin.strings.editFieldsError)}</p><button type="button" class="button" data-action="retry-edit-fields">${esc(ShopInspectorAdmin.strings.retry)}</button>`;
        }
    }

    function collectProductEditFields(form) {
        const fields = {};
        const hasChanged = control => {
            const value = control.multiple
                ? JSON.stringify(Array.from(control.selectedOptions).map(option => option.value).sort())
                : control.value;
            return value !== control.dataset.originalValue;
        };
        form.querySelectorAll('[data-field]').forEach(input => {
            if (hasChanged(input)) {
                fields[input.dataset.field] = input.multiple
                    ? Array.from(input.selectedOptions).map(option => option.value)
                    : input.value;
            }
        });
        form.querySelectorAll('.si-variation-edit').forEach(item => {
            const id = item.dataset.variationId;
            if (item.querySelector('[data-variation-regular-price]')) {
                const prices = {};
                const regular = item.querySelector('[data-variation-regular-price]');
                const sale = item.querySelector('[data-variation-sale-price]');
                if (hasChanged(regular)) prices.regular_price = regular.value;
                if (hasChanged(sale)) prices.sale_price = sale.value;
                if (Object.keys(prices).length) {
                    fields.variation_prices = fields.variation_prices || {};
                    fields.variation_prices[id] = prices;
                }
            } else if (item.querySelector('[data-variation-weight]')) {
                const weight = item.querySelector('[data-variation-weight]');
                if (hasChanged(weight)) {
                    fields.variation_weights = fields.variation_weights || {};
                    fields.variation_weights[id] = weight.value;
                }
            } else if (item.querySelector('[data-variation-stock-quantity]')) {
                const quantity = item.querySelector('[data-variation-stock-quantity]');
                if (hasChanged(quantity)) {
                    fields.variation_stock = fields.variation_stock || {};
                    fields.variation_stock[id] = { quantity: quantity.value };
                }
            } else if (item.querySelector('[data-variation-stock-status]')) {
                const status = item.querySelector('[data-variation-stock-status]');
                if (hasChanged(status)) {
                    fields.variation_stock = fields.variation_stock || {};
                    fields.variation_stock[id] = { status: status.value };
                }
            }
        });
        return fields;
    }

    function updateProductEditSaveButton(form) {
        const button = form.querySelector('[type="submit"]');
        if (button) button.disabled = Object.keys(collectProductEditFields(form)).length === 0;
    }

    async function saveProductEditForm(form) {
        const button = form.querySelector('[type="submit"]');
        const status = form.querySelector('.si-inline-edit-status');
        const changedFields = collectProductEditFields(form);
        if (!Object.keys(changedFields).length) return;
        button.disabled = true;
        status.textContent = ShopInspectorAdmin.strings.savingChanges;

        try {
            const productId = form.dataset.productId;
            const data = await productEditRequest(
                'shop_inspector_save_product_fields',
                productId,
                changedFields
            );
            const updatedRow = normalizeRow(data.row);
            if (!updatedRow) throw new Error(ShopInspectorAdmin.strings.editFieldsError);

            allRows = allRows.map(row => Number(row.id) === updatedRow.id ? updatedRow : row);
            render(allRows);
            const toggle = body.querySelector(`.si-row-toggle[data-product-id="${updatedRow.id}"]`);
            if (toggle) {
                toggleProductEdit(toggle, data.message || ShopInspectorAdmin.strings.changesSaved);
            }
        } catch (error) {
            button.disabled = false;
            status.textContent = error.message || ShopInspectorAdmin.strings.editFieldsError;
            status.classList.add('si-inline-edit-error');
        }
    }

    function toggleProductEdit(toggle, successMessage) {
        const productId = toggle.dataset.productId;
        const details = body.querySelector(`.si-edit-details[data-product-id="${productId}"]`);
        const panel = details && details.querySelector('.si-inline-edit-panel');
        if (!details || !panel) return;

        details.hidden = !details.hidden;
        const expanded = !details.hidden;
        toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        toggle.setAttribute('aria-label', expanded ? ShopInspectorAdmin.strings.collapseRow : ShopInspectorAdmin.strings.expandRow);
        toggle.title = expanded ? ShopInspectorAdmin.strings.collapseRow : ShopInspectorAdmin.strings.expandRow;
        toggle.innerHTML = `<span class="dashicons ${expanded ? 'dashicons-arrow-up-alt2' : 'dashicons-arrow-down-alt2'}" aria-hidden="true"></span>`;

        if (expanded && panel.dataset.loaded !== 'true') {
            panel.dataset.loaded = 'true';
            loadProductEditFields(panel, successMessage);
        } else if (expanded && successMessage) {
            loadProductEditFields(panel, successMessage);
        }
    }

    let mediaFrame = null;
    function chooseProductImage(button) {
        const panel = button.closest('.si-inline-edit-panel');
        if (!panel || !window.wp || typeof window.wp.media !== 'function') {
            const status = panel && panel.querySelector('.si-inline-edit-status');
            if (status) status.textContent = ShopInspectorAdmin.strings.mediaUnavailable;
            return;
        }

        if (!mediaFrame) {
            mediaFrame = window.wp.media({
                title: ShopInspectorAdmin.strings.mediaTitle,
                button: { text: ShopInspectorAdmin.strings.mediaButton },
                library: { type: 'image' },
                multiple: false
            });
        }

        mediaFrame.off('select');
        mediaFrame.on('select', function () {
            const attachment = mediaFrame.state().get('selection').first().toJSON();
            const imageId = panel.querySelector('[data-field="image_id"]');
            const preview = panel.querySelector('.si-image-preview');
            imageId.value = attachment.id;
            preview.src = attachment.sizes && attachment.sizes.thumbnail
                ? attachment.sizes.thumbnail.url
                : attachment.url;
            preview.hidden = false;
            updateProductEditSaveButton(panel.querySelector('.si-inline-edit-form'));
        });
        mediaFrame.open();
    }

    function closeEditor() {
        if (!editorModal || editorModal.overlay.hidden) return;
        editorModal.frame.src = 'about:blank';
        editorModal.overlay.hidden = true;
        document.body.classList.remove('si-modal-open');
        if (lastEditLink) lastEditLink.focus();
    }

    function createEditorModal() {
        if (editorModal) return editorModal;

        const overlay = document.createElement('div');
        overlay.className = 'si-editor-overlay';
        overlay.hidden = true;
        overlay.setAttribute('role', 'presentation');

        const dialog = document.createElement('section');
        dialog.className = 'si-editor-dialog';
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-modal', 'true');
        dialog.setAttribute('aria-labelledby', 'si-editor-title');

        const header = document.createElement('header');
        header.className = 'si-editor-header';

        const title = document.createElement('h2');
        title.id = 'si-editor-title';
        title.textContent = ShopInspectorAdmin.strings.editorTitle;

        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'si-editor-close';
        close.setAttribute('aria-label', ShopInspectorAdmin.strings.editorClose);
        close.innerHTML = '<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>';
        close.addEventListener('click', closeEditor);

        const loading = document.createElement('p');
        loading.className = 'si-editor-loading';
        loading.textContent = ShopInspectorAdmin.strings.editorLoading;

        const frame = document.createElement('iframe');
        frame.className = 'si-editor-frame';
        frame.title = ShopInspectorAdmin.strings.editorTitle;
        frame.addEventListener('load', function () {
            loading.hidden = true;
        });

        header.appendChild(title);
        header.appendChild(close);
        dialog.appendChild(header);
        dialog.appendChild(loading);
        dialog.appendChild(frame);
        overlay.appendChild(dialog);
        overlay.addEventListener('click', function (event) {
            if (event.target === overlay) closeEditor();
        });
        document.body.appendChild(overlay);
        editorModal = { overlay: overlay, frame: frame, close: close, loading: loading };
        return editorModal;
    }

    body.addEventListener('click', function (event) {
        const toggle = event.target.closest('.si-row-toggle');
        if (toggle) {
            event.preventDefault();
            toggleProductEdit(toggle);
            return;
        }

        const imageButton = event.target.closest('[data-action="choose-image"]');
        if (imageButton) {
            event.preventDefault();
            chooseProductImage(imageButton);
            return;
        }

        const retryButton = event.target.closest('[data-action="retry-edit-fields"]');
        if (retryButton) {
            const panel = retryButton.closest('.si-inline-edit-panel');
            if (panel) {
                panel.dataset.loaded = 'false';
                loadProductEditFields(panel);
                panel.dataset.loaded = 'true';
            }
            return;
        }

        const link = event.target.closest('.si-edit-product');
        if (!link) return;

        event.preventDefault();
        let editUrl;
        try {
            editUrl = new URL(link.href, window.location.href);
        } catch (error) {
            return;
        }
        if ((editUrl.protocol !== 'http:' && editUrl.protocol !== 'https:') ||
            editUrl.origin !== window.location.origin) return;

        editUrl.searchParams.set('shop_inspector_modal', '1');
        lastEditLink = link;
        const modal = createEditorModal();
        modal.overlay.hidden = false;
        modal.loading.hidden = false;
        document.body.classList.add('si-modal-open');
        modal.frame.src = editUrl.href;
        modal.close.focus();
    });

    body.addEventListener('submit', function (event) {
        const form = event.target;
        if (!form.classList || !form.classList.contains('si-inline-edit-form')) return;
        event.preventDefault();
        saveProductEditForm(form);
    });

    ['input', 'change'].forEach(eventName => {
        body.addEventListener(eventName, function (event) {
            const form = event.target.closest('.si-inline-edit-form');
            if (form) updateProductEditSaveButton(form);
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeEditor();
    });
    // Batch retry policy: transient failures only. The same page and run ID are re-sent;
    // the PHP scanner replays the stored response if the batch was already committed.
    // A JSON {success:false} reply (error.isPluginError) was produced by the plugin itself and
    // may already have aborted the scan, so it is never retried; HTML, empty or unparsable
    // 5xx bodies come from a gateway or a PHP fatal error and are retried.
    const MAX_BATCH_RETRIES = 4;
    const RETRYABLE_BATCH_CODES = [
        'shop_inspector_batch_already_running',
        'shop_inspector_batch_lock_lost',
        'shop_inspector_final_report_save_failed',
        'shop_inspector_scan_state_conflict'
    ];
    const RETRYABLE_HTTP_STATUSES = [500, 502, 503, 504];
    function shouldRetryBatch(error, attempt) {
        if (!error || attempt >= MAX_BATCH_RETRIES) {
            return false;
        }
        if (error.isNetworkError === true) {
            return true;
        }
        if (error.status === 409) {
            return RETRYABLE_BATCH_CODES.includes(error.code);
        }
        if (error.isPluginError === true) {
            return false;
        }
        return RETRYABLE_HTTP_STATUSES.includes(error.status);
    }
   async function batch(page, runId) {
    const data = new URLSearchParams({
        action: 'shop_inspector_scan_batch',
        nonce: ShopInspectorAdmin.nonce,
        page: String(page),
        run_id: runId
    });

    let response;

    try {
        response = await fetch(ShopInspectorAdmin.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
            },
            body: data.toString()
        });
    } catch (error) {
        const networkError = error instanceof Error
            ? error
            : new Error('Could not connect to the server.');

        networkError.isNetworkError = true;
        throw networkError;
    }

    let json;

    try {
        json = await response.json();
    } catch (error) {
        const parseError = new Error('The server returned an invalid response. Check the PHP error log and server status.');

        parseError.status = response.status;
        throw parseError;
    }

    if (!response.ok || (json && json.success === false)) {
        const message = json && json.data && typeof json.data.message === 'string'
            ? json.data.message
            : ShopInspectorAdmin.strings.error;

        const error = new Error(message);
        error.code = json && json.data && typeof json.data.code === 'string'
            ? json.data.code
            : '';
        error.status = response.status;
        error.isPluginError = json !== null && typeof json === 'object' && json.success === false;

        throw error;
    }

    if (!json || typeof json !== 'object' || Array.isArray(json) || json.success !== true) {
        throw new Error('The server response structure is invalid.');
    }

    const result = json.data;

    if (!result || typeof result !== 'object' || Array.isArray(result)) {
        throw new Error('The scan response data is incomplete or invalid.');
    }

    if (
        typeof result.scanned !== 'number' ||
        !Number.isSafeInteger(result.scanned) ||
        result.scanned < 0
    ) {
        throw new Error('The number of scanned products in the response is invalid.');
    }

    if (typeof result.done !== 'boolean') {
        throw new Error('The batch completion status in the response is invalid.');
    }

    if (!Array.isArray(result.items)) {
        throw new Error('The returned product list is invalid.');
    }

    const items = result.items.map(normalizeRow);

    if (items.some(item => item === null)) {
        throw new Error('The structure of one product row is invalid.');
    }

    result.items = items;

    return result;
}
    async function startScan() {
    const data = new URLSearchParams({
        action: 'shop_inspector_scan_start',
        nonce: ShopInspectorAdmin.nonce
    });

    const response = await fetch(ShopInspectorAdmin.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
        },
        body: data.toString()
    });

    let json;

    try {
        json = await response.json();
    } catch (error) {
        throw new Error('The server returned an invalid response when starting the scan.');
    }

    if (!response.ok || !json || json.success !== true) {
        const message = json && json.data && typeof json.data.message === 'string'
            ? json.data.message
            : ShopInspectorAdmin.strings.error;

        throw new Error(message);
    }

    const runId = json.data && json.data.run_id;

    if (typeof runId !== 'string' || !/^[a-f0-9-]{36}$/i.test(runId)) {
        throw new Error('The scan run ID is invalid.');
    }

    return runId;
}

async function abortScan(runId) {
    if (!runId) return;

    const data = new URLSearchParams({
        action: 'shop_inspector_scan_abort',
        nonce: ShopInspectorAdmin.nonce,
        run_id: runId
    });

    const response = await fetch(ShopInspectorAdmin.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
        },
        body: data
    });

    const json = await response.json();

    if (!response.ok || !json || json.success !== true) {
        throw new Error(
            json && json.data && json.data.message
                ? json.data.message
                : 'The scan could not be canceled.'
        );
    }
}

start.addEventListener('click', async function () {
    start.disabled = true;
    allRows = [];
    progressWrap.hidden = false;
    progressText.textContent = ShopInspectorAdmin.strings.starting;
    progressBar.style.width = '0%';

    let page = 1;
    let runId = null;

    try {
        runId = await startScan();

        while (true) {
            let result;
            let attempt = 0;

            while (true) {
                try {
                    result = await batch(page, runId);
                    break;
                } catch (error) {
                    if (!shouldRetryBatch(error, attempt)) {
                        throw error;
                    }

                    attempt++;
                    await new Promise(resolve =>
                        window.setTimeout(resolve, 500 * attempt)
                    );
                }
            }

            allRows = allRows.concat(result.items);

            progressText.textContent =
                `${ShopInspectorAdmin.strings.progress}: ${result.scanned} products`;

            progressBar.style.width = result.done
                ? '100%'
                : `${Math.min(95, page * 5)}%`;

            render(allRows);

            if (result.done) {
                break;
            }

            if (
                !Number.isSafeInteger(result.next_page) ||
                result.next_page !== page + 1
            ) {
                throw new Error('The next batch number is invalid.');
            }

            page = result.next_page;
        }

        progressText.textContent =
            `${ShopInspectorAdmin.strings.done} Products: ${allRows.length}`;

        window.setTimeout(() => window.location.reload(), 900);

    } catch (error) {

    let abortFailed = false;

    if (runId) {
        try {
            await abortScan(runId);
        } catch (abortError) {
            abortFailed = true;
            console.error('Scan abort failed:', abortError);
        }
    }

    allRows = previousRows.slice();
    render(allRows);

    progressBar.style.width = '0%';

    progressText.textContent = abortFailed
        ? `${error.message || ShopInspectorAdmin.strings.error} The scan could not be canceled; a previous process may still be active.`
        : (error.message || ShopInspectorAdmin.strings.error);

    start.disabled = false;
}
});
    render(allRows);
    document.getElementById('si-search').addEventListener('input', () => {
        currentPage = 1;
        render(allRows);
    });
    document.getElementById('si-issue-filter').addEventListener('change', () => {
        currentPage = 1;
        render(allRows);
    });
    document.getElementById('si-page-size').addEventListener('change', () => {
        currentPage = 1;
        render(allRows);
    });
    document.getElementById('si-prev-page').addEventListener('click', () => {
        currentPage = Math.max(1, currentPage - 1);
        render(allRows);
    });
    document.getElementById('si-next-page').addEventListener('click', () => {
        currentPage++;
        render(allRows);
    });
})();
