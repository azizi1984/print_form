import * as bootstrapModule from 'bootstrap';

/**
 * Shared Visual Layout Designer for Export Declaration Templates
 * (Header, Detail, and Footer Templates)
 *
 * Reads configuration from `window.__TEMPLATE_DESIGNER_CONFIG__`.
 */
export function initTemplateDesigner(config) {
    if (!config) return;

    const bs = window.bootstrap || bootstrapModule;
    const isReadOnly = Boolean(config.isReadOnly);
    const layoutKey = config.layoutKey || 'template_layout_config';
    const saveUrl = config.saveUrl || '';
    const dbLayout = config.dbLayout || {};
    const fieldsMap = config.fieldsMap || {};
    const resetConfirmMessage = config.resetConfirmMessage || 'คุณแน่ใจหรือไม่ว่าต้องการล้างการจัดวางฟิลด์ทั้งหมดของแบบฟอร์มนี้?';
    const isRefreshed = Boolean(config.isRefreshed);

    let activeCell = null;
    let activeTargetPlus = null;
    let pendingCustomTextCell = null;
    let pendingCustomStrCell = null;
    let pendingCustomStrEditIndex = null;
    let customStrSelectedFields = [];
    let pendingCustomSumCell = null;
    let pendingCustomSumEditIndex = null;
    let customSumSelectedFields = [];
    let isDirty = false;
    let currentMode = 'design'; // 'design' or 'preview'

    const cells = document.querySelectorAll('.grid-cell:not(.cell-last):not(.cell-static)');
    const fields = document.querySelectorAll('.field-item');
    const targetPluses = document.querySelectorAll('.target-plus');
    const btnClear = document.getElementById('btnClearCell');
    const btnReset = document.getElementById('btnResetAll');
    const btnSave = document.getElementById('btnSaveLayout');
    const btnBack = document.getElementById('btnBack');
    const btnModeDesign = document.getElementById('btnModeDesign');
    const btnModePreview = document.getElementById('btnModePreview');
    const dirtyIndicator = document.getElementById('dirtyIndicator');
    const designTableLayout = document.getElementById('design-table-layout');

    // Load saved layout from Database or fallback to localStorage
    let savedLayout = (dbLayout && Object.keys(dbLayout).length > 0)
        ? dbLayout
        : (JSON.parse(localStorage.getItem(layoutKey)) || {});

    // Escape HTML helper to prevent XSS in custom text / field labels
    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    // Update dirty state indicator
    function setDirty(state) {
        if (isReadOnly) return;
        isDirty = state;
        if (dirtyIndicator) {
            dirtyIndicator.classList.toggle('d-none', !isDirty);
        }
    }

    // Parse Custom Str+Str JSON config stored in customText
    function parseCustomStrConfig(customText) {
        if (!customText) {
            return { sep: ' ', fields: [] };
        }
        try {
            const parsed = JSON.parse(customText);
            if (parsed && Array.isArray(parsed.fields)) {
                return {
                    sep: typeof parsed.sep === 'string' ? parsed.sep : ' ',
                    fields: parsed.fields,
                };
            }
        } catch (e) {
            const parts = String(customText).split('+').map(s => s.trim()).filter(Boolean);
            return { sep: ' ', fields: parts };
        }
        return { sep: ' ', fields: [] };
    }

    // Parse Custom SUM JSON config stored in customText
    function parseCustomSumConfig(customText) {
        if (!customText) {
            return { fields: [] };
        }
        try {
            const parsed = JSON.parse(customText);
            if (parsed && Array.isArray(parsed.fields)) {
                return { fields: parsed.fields };
            }
        } catch (e) {
            const parts = String(customText).split('+').map(s => s.trim()).filter(Boolean);
            return { fields: parts };
        }
        return { fields: [] };
    }

    // Numeric mock value for Custom SUM preview
    function getNumericSampleValue(fieldId) {
        const lower = (fieldId || '').toLowerCase();
        if (lower === 'tot_grs' || lower.includes('grs')) return 12450.00;
        if (lower.includes('net')) return 11800.00;
        if (lower.includes('fob_f')) return 45250.00;
        if (lower.includes('fob_b')) return 1606375.00;
        if (lower.includes('duty') || lower.includes('tax')) return 1200.00;
        if (lower.includes('qty') || lower.includes('pkg')) return 250.00;
        const raw = getSampleValue(fieldId, null);
        const match = String(raw).replace(/,/g, '').match(/-?\d+(\.\d+)?/);
        return match ? parseFloat(match[0]) : 100.00;
    }

    // Display label (app_showt) for a field
    function getFieldDisplayLabel(fieldId, fallbackLabel, customText) {
        if (fieldId === 'custom_text') {
            return `Custom Text: ${customText || ''}`;
        }
        if (fieldId === 'custom_str_concat') {
            const cfg = parseCustomStrConfig(customText);
            if (cfg.fields.length > 0) {
                const labels = cfg.fields.map(fid => getFieldDisplayLabel(fid, fid, null));
                return labels.join(' + ');
            }
            return fallbackLabel || 'Custom Str+Str';
        }
        if (fieldId === 'custom_sum') {
            const cfg = parseCustomSumConfig(customText);
            if (cfg.fields.length > 0) {
                const labels = cfg.fields.map(fid => getFieldDisplayLabel(fid, fid, null));
                return `SUM(${labels.join(' + ')})`;
            }
            return fallbackLabel || 'Custom SUM';
        }
        if (fieldsMap[fieldId]) {
            return fieldsMap[fieldId].app_showt;
        }
        if (fallbackLabel && fallbackLabel.includes('(')) {
            const startIdx = fallbackLabel.indexOf('(');
            const endIdx = fallbackLabel.lastIndexOf(')');
            if (startIdx !== -1 && endIdx !== -1 && endIdx > startIdx) {
                return fallbackLabel.substring(startIdx + 1, endIdx).trim();
            }
        }
        return fallbackLabel || fieldId;
    }

    // Simulated realistic mock data for preview mode
    function getSampleValue(fieldId, customText) {
        if (fieldId === 'custom_text') {
            return customText || '';
        }
        if (fieldId === 'custom_str_concat') {
            const cfg = parseCustomStrConfig(customText);
            if (cfg.fields.length > 0) {
                return cfg.fields.map(fid => getSampleValue(fid, null)).join(cfg.sep);
            }
            return '';
        }
        if (fieldId === 'custom_sum') {
            const cfg = parseCustomSumConfig(customText);
            if (cfg.fields.length > 0) {
                const total = cfg.fields.reduce((acc, fid) => acc + getNumericSampleValue(fid), 0);
                return total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
            return '0.00';
        }
        const lower = (fieldId || '').toLowerCase();
        if (lower === 'mng_name' || lower.includes('mng_name')) return 'นายสมชาย รักไทย';
        if (lower === 'mng_card' || lower.includes('mng_card')) return '1-1007-00123-45-6';
        if (lower === 'tot_grs' || lower.includes('grs')) return '12,450.000';
        if (lower === 'tot_grs_u' || lower.endsWith('_u')) return 'KGM';
        if (lower === 'job_no' || lower.includes('job')) return 'EX-2026-000845';
        if (lower.includes('decl') || lower.includes('ref_no')) return 'A0010690900123';
        if (lower.includes('net')) return '11,800.000';
        if (lower.includes('fob_f')) return '45,250.00 USD';
        if (lower.includes('fob_b')) return '1,606,375.00';
        if (lower.includes('duty') || lower.includes('tax')) return '0.00';
        if (lower.includes('date')) return '15/09/2026';
        if (lower.includes('tariff') || lower.includes('hs')) return '8471.30.20';
        if (lower.includes('qty') || lower.includes('pkg')) return '250 CTN';

        return getFieldDisplayLabel(fieldId, '');
    }

    // Normalize savedLayout entries for backward compatibility
    Object.keys(savedLayout).forEach(key => {
        const data = savedLayout[key];
        if (data && !Array.isArray(data)) {
            savedLayout[key] = data.fieldId ? [data] : [];
        }
    });

    // --- Custom Text Modal Logic ---
    function requestCustomText(cellEl) {
        if (isReadOnly) return;
        pendingCustomTextCell = cellEl;
        const input = document.getElementById('customTextInput');
        const error = document.getElementById('customTextError');
        if (input) input.value = '';
        if (error) error.classList.add('d-none');

        const modalEl = document.getElementById('customTextModal');
        if (!modalEl) return;
        bs.Modal.getOrCreateInstance(modalEl).show();

        setTimeout(() => {
            if (input) input.focus();
        }, 300);
    }

    function confirmCustomText() {
        const input = document.getElementById('customTextInput');
        const error = document.getElementById('customTextError');
        const val = input ? input.value.trim() : '';

        if (!val) {
            if (error) error.classList.remove('d-none');
            if (input) input.focus();
            return;
        }

        if (pendingCustomTextCell) {
            const cellId = pendingCustomTextCell.id;
            if (!Array.isArray(savedLayout[cellId])) {
                savedLayout[cellId] = [];
            }

            savedLayout[cellId].push({
                fieldId: 'custom_text',
                fieldName: `Custom Text: ${val}`,
                customText: val,
            });

            renderCellFields(pendingCustomTextCell);
            setDirty(true);
        }

        const modalEl = document.getElementById('customTextModal');
        if (modalEl) bs.Modal.getOrCreateInstance(modalEl).hide();
        pendingCustomTextCell = null;
    }

    const btnConfirmCustom = document.getElementById('btnConfirmCustomText');
    if (btnConfirmCustom) {
        btnConfirmCustom.addEventListener('click', confirmCustomText);
    }

    const customTextInput = document.getElementById('customTextInput');
    if (customTextInput) {
        customTextInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                confirmCustomText();
            }
        });
    }

    // --- Custom Str+Str Modal Logic ---
    function renderCustomStrChips() {
        const chipsContainer = document.getElementById('customStrSelectedChips');
        const previewBox = document.getElementById('customStrPreviewBox');
        const previewText = document.getElementById('customStrPreviewText');
        const sepSelect = document.getElementById('customStrSeparator');
        const errorEl = document.getElementById('customStrError');
        if (!chipsContainer) return;

        if (errorEl) errorEl.classList.add('d-none');

        if (customStrSelectedFields.length === 0) {
            chipsContainer.innerHTML = '<span class="text-muted small px-1">คลิกเลือกฟิลด์จากรายการด้านล่างเพื่อนำมาต่อกัน (อย่างน้อย 2 ฟิลด์)</span>';
            if (previewBox) previewBox.classList.add('d-none');
            return;
        }

        let html = '';
        customStrSelectedFields.forEach((fid, idx) => {
            if (idx > 0) {
                html += '<span class="fw-bold text-primary mx-1">+</span>';
            }
            const label = escapeHtml(getFieldDisplayLabel(fid, fid, null));
            html += `
                <span class="custom-str-chip">
                    <span>${label}</span>
                    <i class="bi bi-x-circle-fill btn-remove-chip" data-idx="${idx}" title="ลบฟิลด์นี้"></i>
                </span>
            `;
        });
        chipsContainer.innerHTML = html;

        chipsContainer.querySelectorAll('.btn-remove-chip').forEach(btn => {
            btn.addEventListener('click', function () {
                const idx = parseInt(this.getAttribute('data-idx'), 10);
                customStrSelectedFields.splice(idx, 1);
                renderCustomStrChips();
            });
        });

        if (previewBox && previewText) {
            const sep = sepSelect ? sepSelect.value : ' ';
            const sample = customStrSelectedFields.map(fid => getSampleValue(fid, null)).join(sep);
            previewText.textContent = sample;
            previewBox.classList.remove('d-none');
        }
    }

    function requestCustomStr(cellEl, editIndex = null) {
        if (isReadOnly) return;
        pendingCustomStrCell = cellEl;
        pendingCustomStrEditIndex = editIndex;
        customStrSelectedFields = [];

        const sepSelect = document.getElementById('customStrSeparator');
        const searchInput = document.getElementById('customStrFieldSearch');
        const errorEl = document.getElementById('customStrError');

        if (sepSelect) sepSelect.value = ' ';
        if (errorEl) errorEl.classList.add('d-none');

        if (editIndex !== null && savedLayout[cellEl.id] && savedLayout[cellEl.id][editIndex]) {
            const existing = savedLayout[cellEl.id][editIndex];
            const cfg = parseCustomStrConfig(existing.customText);
            customStrSelectedFields = [...cfg.fields];
            if (sepSelect) sepSelect.value = cfg.sep;
        }

        if (searchInput) {
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input'));
        }

        renderCustomStrChips();

        const modalEl = document.getElementById('customStrModal');
        if (!modalEl) return;
        bs.Modal.getOrCreateInstance(modalEl).show();

        setTimeout(() => {
            if (searchInput) searchInput.focus();
        }, 300);
    }

    const customStrFieldOptions = document.querySelectorAll('.custom-str-field-option');
    customStrFieldOptions.forEach(opt => {
        const addFn = function (e) {
            e.stopPropagation();
            const fid = opt.getAttribute('data-field');
            if (!fid) return;
            customStrSelectedFields.push(fid);
            renderCustomStrChips();
        };
        opt.addEventListener('click', addFn);
        const btn = opt.querySelector('.btn-add-str-field');
        if (btn) btn.addEventListener('click', addFn);
    });

    const customStrSearch = document.getElementById('customStrFieldSearch');
    if (customStrSearch) {
        customStrSearch.addEventListener('input', function () {
            const query = this.value.toLowerCase().trim();
            customStrFieldOptions.forEach(opt => {
                const text = opt.innerText.toLowerCase();
                const fid = (opt.getAttribute('data-field') || '').toLowerCase();
                opt.style.setProperty('display', (text.includes(query) || fid.includes(query)) ? 'flex' : 'none', 'important');
            });
        });
    }

    const customStrSepSelect = document.getElementById('customStrSeparator');
    if (customStrSepSelect) {
        customStrSepSelect.addEventListener('change', renderCustomStrChips);
    }

    const btnClearCustomStr = document.getElementById('btnClearCustomStrFields');
    if (btnClearCustomStr) {
        btnClearCustomStr.addEventListener('click', function () {
            customStrSelectedFields = [];
            renderCustomStrChips();
        });
    }

    const btnConfirmCustomStr = document.getElementById('btnConfirmCustomStr');
    if (btnConfirmCustomStr) {
        btnConfirmCustomStr.addEventListener('click', function () {
            const errorEl = document.getElementById('customStrError');
            const errorTextEl = document.getElementById('customStrErrorText');
            const sepSelect = document.getElementById('customStrSeparator');

            if (customStrSelectedFields.length < 2) {
                if (errorTextEl) errorTextEl.textContent = 'กรุณาเลือกอย่างน้อย 2 ฟิลด์เพื่อนำมาต่อกัน';
                if (errorEl) errorEl.classList.remove('d-none');
                return;
            }

            const sep = sepSelect ? sepSelect.value : ' ';
            const payload = JSON.stringify({ sep, fields: customStrSelectedFields });
            if (payload.length > 255) {
                if (errorTextEl) errorTextEl.textContent = 'จำนวนฟิลด์ที่ต่อกันยาวเกินขีดจำกัด (สูงสุด 255 ตัวอักษร) กรุณาลดจำนวนฟิลด์ลง';
                if (errorEl) errorEl.classList.remove('d-none');
                return;
            }

            if (pendingCustomStrCell) {
                const cellId = pendingCustomStrCell.id;
                if (!Array.isArray(savedLayout[cellId])) {
                    savedLayout[cellId] = [];
                }

                const joinedLabels = customStrSelectedFields
                    .map(fid => getFieldDisplayLabel(fid, fid, null))
                    .join(' + ');

                const entry = {
                    fieldId: 'custom_str_concat',
                    fieldName: `Custom Str+Str: ${joinedLabels}`,
                    customText: payload,
                };

                if (pendingCustomStrEditIndex !== null && savedLayout[cellId][pendingCustomStrEditIndex]) {
                    savedLayout[cellId][pendingCustomStrEditIndex] = entry;
                } else {
                    savedLayout[cellId].push(entry);
                }

                renderCellFields(pendingCustomStrCell);
                setDirty(true);
            }

            const modalEl = document.getElementById('customStrModal');
            if (modalEl) bs.Modal.getOrCreateInstance(modalEl).hide();
            pendingCustomStrCell = null;
            pendingCustomStrEditIndex = null;
        });
    }

    // --- Custom SUM Modal Logic (Numeric Fields Only) ---
    function renderCustomSumChips() {
        const chipsContainer = document.getElementById('customSumSelectedChips');
        const previewBox = document.getElementById('customSumPreviewBox');
        const previewText = document.getElementById('customSumPreviewText');
        const errorEl = document.getElementById('customSumError');
        if (!chipsContainer) return;

        if (errorEl) errorEl.classList.add('d-none');

        if (customSumSelectedFields.length === 0) {
            chipsContainer.innerHTML = '<span class="text-muted small px-1">คลิกเลือกฟิลด์ตัวเลขจากรายการด้านล่างเพื่อนำมาบวกกัน (อย่างน้อย 2 ฟิลด์)</span>';
            if (previewBox) previewBox.classList.add('d-none');
            return;
        }

        let html = '';
        customSumSelectedFields.forEach((fid, idx) => {
            if (idx > 0) {
                html += '<span class="fw-bold text-success mx-1">+</span>';
            }
            const label = escapeHtml(getFieldDisplayLabel(fid, fid, null));
            html += `
                <span class="custom-sum-chip">
                    <span>${label}</span>
                    <i class="bi bi-x-circle-fill btn-remove-sum-chip" data-idx="${idx}" title="ลบฟิลด์นี้"></i>
                </span>
            `;
        });
        chipsContainer.innerHTML = html;

        chipsContainer.querySelectorAll('.btn-remove-sum-chip').forEach(btn => {
            btn.addEventListener('click', function () {
                const idx = parseInt(this.getAttribute('data-idx'), 10);
                customSumSelectedFields.splice(idx, 1);
                renderCustomSumChips();
            });
        });

        if (previewBox && previewText) {
            const nums = customSumSelectedFields.map(fid => getNumericSampleValue(fid));
            const total = nums.reduce((acc, n) => acc + n, 0);
            const fmt = n => n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            previewText.textContent = `${nums.map(fmt).join(' + ')} = ${fmt(total)}`;
            previewBox.classList.remove('d-none');
        }
    }

    function requestCustomSum(cellEl, editIndex = null) {
        if (isReadOnly) return;
        pendingCustomSumCell = cellEl;
        pendingCustomSumEditIndex = editIndex;
        customSumSelectedFields = [];

        const searchInput = document.getElementById('customSumFieldSearch');
        const errorEl = document.getElementById('customSumError');

        if (errorEl) errorEl.classList.add('d-none');

        if (editIndex !== null && savedLayout[cellEl.id] && savedLayout[cellEl.id][editIndex]) {
            const existing = savedLayout[cellEl.id][editIndex];
            const cfg = parseCustomSumConfig(existing.customText);
            customSumSelectedFields = [...cfg.fields];
        }

        if (searchInput) {
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input'));
        }

        renderCustomSumChips();

        const modalEl = document.getElementById('customSumModal');
        if (!modalEl) return;
        bs.Modal.getOrCreateInstance(modalEl).show();

        setTimeout(() => {
            if (searchInput) searchInput.focus();
        }, 300);
    }

    const customSumFieldOptions = document.querySelectorAll('.custom-sum-field-option');
    customSumFieldOptions.forEach(opt => {
        const addFn = function (e) {
            e.stopPropagation();
            const fid = opt.getAttribute('data-field');
            if (!fid) return;
            customSumSelectedFields.push(fid);
            renderCustomSumChips();
        };
        opt.addEventListener('click', addFn);
        const btn = opt.querySelector('.btn-add-sum-field');
        if (btn) btn.addEventListener('click', addFn);
    });

    const customSumSearch = document.getElementById('customSumFieldSearch');
    if (customSumSearch) {
        customSumSearch.addEventListener('input', function () {
            const query = this.value.toLowerCase().trim();
            customSumFieldOptions.forEach(opt => {
                const text = opt.innerText.toLowerCase();
                const fid = (opt.getAttribute('data-field') || '').toLowerCase();
                opt.style.setProperty('display', (text.includes(query) || fid.includes(query)) ? 'flex' : 'none', 'important');
            });
        });
    }

    const btnClearCustomSum = document.getElementById('btnClearCustomSumFields');
    if (btnClearCustomSum) {
        btnClearCustomSum.addEventListener('click', function () {
            customSumSelectedFields = [];
            renderCustomSumChips();
        });
    }

    const btnConfirmCustomSum = document.getElementById('btnConfirmCustomSum');
    if (btnConfirmCustomSum) {
        btnConfirmCustomSum.addEventListener('click', function () {
            const errorEl = document.getElementById('customSumError');
            const errorTextEl = document.getElementById('customSumErrorText');

            if (customSumSelectedFields.length < 2) {
                if (errorTextEl) errorTextEl.textContent = 'กรุณาเลือกอย่างน้อย 2 ฟิลด์ตัวเลขเพื่อนำมาบวกกัน';
                if (errorEl) errorEl.classList.remove('d-none');
                return;
            }

            const payload = JSON.stringify({ fields: customSumSelectedFields });
            if (payload.length > 255) {
                if (errorTextEl) errorTextEl.textContent = 'จำนวนฟิลด์ที่รวมกันยาวเกินขีดจำกัด (สูงสุด 255 ตัวอักษร) กรุณาลดจำนวนฟิลด์ลง';
                if (errorEl) errorEl.classList.remove('d-none');
                return;
            }

            if (pendingCustomSumCell) {
                const cellId = pendingCustomSumCell.id;
                if (!Array.isArray(savedLayout[cellId])) {
                    savedLayout[cellId] = [];
                }

                const joinedLabels = customSumSelectedFields
                    .map(fid => getFieldDisplayLabel(fid, fid, null))
                    .join(' + ');

                const entry = {
                    fieldId: 'custom_sum',
                    fieldName: `Custom SUM: ${joinedLabels}`,
                    customText: payload,
                };

                if (pendingCustomSumEditIndex !== null && savedLayout[cellId][pendingCustomSumEditIndex]) {
                    savedLayout[cellId][pendingCustomSumEditIndex] = entry;
                } else {
                    savedLayout[cellId].push(entry);
                }

                renderCellFields(pendingCustomSumCell);
                setDirty(true);
            }

            const modalEl = document.getElementById('customSumModal');
            if (modalEl) bs.Modal.getOrCreateInstance(modalEl).hide();
            pendingCustomSumCell = null;
            pendingCustomSumEditIndex = null;
        });
    }

    // --- Core Cell Binding & Rendering ---
    function bindFieldToCell(cellEl, fieldId, fieldLabel) {
        if (isReadOnly) {
            window.showToast('warning', 'เทมเพลตมาตรฐานส่วนกลางเปิดให้อ่านได้อย่างเดียว');
            return;
        }

        if (fieldId === 'custom_text') {
            requestCustomText(cellEl);
            return;
        }
        if (fieldId === 'custom_str_concat') {
            requestCustomStr(cellEl);
            return;
        }
        if (fieldId === 'custom_sum') {
            requestCustomSum(cellEl);
            return;
        }

        const cellId = cellEl.id;
        if (!Array.isArray(savedLayout[cellId])) {
            savedLayout[cellId] = [];
        }

        // Prevent duplicate field in the same cell
        const exists = savedLayout[cellId].some(item => item.fieldId === fieldId);
        if (exists) {
            window.showToast('danger', 'ฟิลด์นี้ถูกเลือกในช่องนี้แล้ว');
            return;
        }

        savedLayout[cellId].push({
            fieldId,
            fieldName: fieldLabel,
            customText: null,
        });

        renderCellFields(cellEl);
        setDirty(true);
    }

    function renderCellFields(cellEl) {
        const cellId = cellEl.id;
        const fieldsList = savedLayout[cellId] || [];
        const contentEl = cellEl.querySelector('.cell-content');
        if (!contentEl) return;

        if (fieldsList.length === 0) {
            cellEl.classList.remove('cell-filled');
            contentEl.innerHTML = '';
            return;
        }

        cellEl.classList.add('cell-filled');

        if (currentMode === 'preview') {
            let previewHtml = '<div class="d-flex flex-wrap align-items-center justify-content-center gap-1 w-100">';
            fieldsList.forEach(field => {
                const val = escapeHtml(getSampleValue(field.fieldId, field.customText));
                previewHtml += `<span class="preview-value" title="${val}">${val}</span>`;
            });
            previewHtml += '</div>';
            contentEl.innerHTML = previewHtml;
            return;
        }

        let html = '<div class="cell-fields-list d-flex flex-wrap align-items-center justify-content-center gap-1" style="pointer-events: auto;">';
        fieldsList.forEach((field, index) => {
            const rawDisplayLabel = getFieldDisplayLabel(field.fieldId, field.fieldName, field.customText);
            const displayLabel = escapeHtml(rawDisplayLabel);
            const safeFieldId = escapeHtml(field.fieldId);
            let badgeClass = 'tp-badge';
            let badgeStyle = '';
            let prefixIcon = '';
            let labelTitle = displayLabel;

            if (field.fieldId === 'custom_text') {
                badgeClass = 'tp-badge bg-warning border-warning text-dark';
                badgeStyle = 'color: #000 !important;';
            } else if (field.fieldId === 'custom_str_concat') {
                badgeClass = 'tp-badge tp-badge-concat';
                prefixIcon = '<i class="bi bi-link-45deg"></i>';
                labelTitle = isReadOnly
                    ? `Custom Str+Str: ${displayLabel}`
                    : `Custom Str+Str: ${displayLabel} (คลิกเพื่อแก้ไข)`;
            } else if (field.fieldId === 'custom_sum') {
                badgeClass = 'tp-badge tp-badge-sum';
                prefixIcon = '<i class="bi bi-calculator"></i>';
                labelTitle = isReadOnly
                    ? `Custom SUM: ${displayLabel}`
                    : `Custom SUM: ${displayLabel} (คลิกเพื่อแก้ไข)`;
            }

            const deleteIcon = isReadOnly
                ? ''
                : `<i class="bi bi-x-circle-fill tp-badge-delete" data-index="${index}" title="Remove field"></i>`;

            html += `
                <span class="${badgeClass}" data-field-id="${safeFieldId}" style="${badgeStyle}">
                    ${prefixIcon}
                    <span class="tp-badge-label" data-edit-index="${index}" title="${labelTitle}" style="max-width: 110px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: inline-block; vertical-align: middle; ${badgeStyle}">${displayLabel}</span>
                    ${deleteIcon}
                </span>
            `;
        });
        html += '</div>';
        contentEl.innerHTML = html;

        if (!isReadOnly) {
            contentEl.querySelectorAll('.tp-badge-concat .tp-badge-label').forEach(lbl => {
                lbl.addEventListener('click', function (e) {
                    e.stopPropagation();
                    requestCustomStr(cellEl, parseInt(this.getAttribute('data-edit-index'), 10));
                });
            });

            contentEl.querySelectorAll('.tp-badge-sum .tp-badge-label').forEach(lbl => {
                lbl.addEventListener('click', function (e) {
                    e.stopPropagation();
                    requestCustomSum(cellEl, parseInt(this.getAttribute('data-edit-index'), 10));
                });
            });

            contentEl.querySelectorAll('.tp-badge-delete').forEach(btn => {
                btn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    removeFieldFromCell(cellEl, parseInt(this.getAttribute('data-index'), 10));
                });
            });
        }
    }

    function removeFieldFromCell(cellEl, index) {
        if (isReadOnly) return;
        const cellId = cellEl.id;
        if (Array.isArray(savedLayout[cellId])) {
            savedLayout[cellId].splice(index, 1);
            if (savedLayout[cellId].length === 0) {
                delete savedLayout[cellId];
            }
            setDirty(true);
        }
        renderCellFields(cellEl);
    }

    function unbindFieldFromCell(cellEl) {
        if (isReadOnly) return;
        delete savedLayout[cellEl.id];
        setDirty(true);
        renderCellFields(cellEl);
    }

    function renderAllCells() {
        cells.forEach(cell => renderCellFields(cell));
    }

    // Initialize grid
    renderAllCells();

    if (isRefreshed && typeof window.showToast === 'function') {
        window.showToast('success', 'รีเฟรชข้อมูลฟิลด์จากฐานข้อมูลสดเรียบร้อยแล้ว (อัปเดต Cache ใหม่)');
    }

    // Mode Switching Handlers
    if (btnModeDesign && btnModePreview && designTableLayout) {
        btnModeDesign.addEventListener('click', function () {
            currentMode = 'design';
            btnModeDesign.classList.add('mode-btn-active', 'text-white');
            btnModeDesign.classList.remove('text-secondary');
            btnModePreview.classList.remove('mode-btn-active', 'text-white');
            btnModePreview.classList.add('text-secondary');
            designTableLayout.classList.remove('preview-mode');
            renderAllCells();
        });

        btnModePreview.addEventListener('click', function () {
            currentMode = 'preview';
            btnModePreview.classList.add('mode-btn-active', 'text-white');
            btnModePreview.classList.remove('text-secondary');
            btnModeDesign.classList.remove('mode-btn-active', 'text-white');
            btnModeDesign.classList.add('text-secondary');
            designTableLayout.classList.add('preview-mode');
            if (activeCell) {
                activeCell.classList.remove('active');
                activeCell = null;
            }
            renderAllCells();
        });
    }

    // Cell click handler
    cells.forEach(cell => {
        cell.addEventListener('click', function () {
            if (currentMode === 'preview' || isReadOnly) return;
            if (activeCell) {
                activeCell.classList.remove('active');
            }
            activeCell = this;
            activeCell.classList.add('active');
        });
    });

    // Right sidebar field click handler
    fields.forEach(field => {
        field.addEventListener('click', function () {
            if (isReadOnly) {
                window.showToast('warning', 'เทมเพลตมาตรฐานส่วนกลางเปิดให้อ่านได้อย่างเดียว กรุณาคัดลอกเทมเพลตเพื่อปรับแต่ง');
                return;
            }
            if (currentMode === 'preview') {
                window.showToast('primary', 'กรุณาสลับกลับมาที่ Design Mode ก่อนทำการเลือกฟิลด์');
                return;
            }
            if (!activeCell) {
                window.showToast('danger', 'กรุณาคลิกเลือกช่องตาราง (Grid Cell) บนฟอร์มก่อน');
                return;
            }
            const contentEl = activeCell.querySelector('.cell-content');
            if (!contentEl) {
                window.showToast('danger', 'ช่องนี้ไม่สามารถผูกฟิลด์ข้อมูลได้');
                activeCell.classList.remove('active');
                activeCell = null;
                return;
            }
            const fieldId = this.getAttribute('data-field');
            const fieldName = this.querySelector('span').innerText.trim();

            bindFieldToCell(activeCell, fieldId, fieldName);

            activeCell.classList.remove('active');
            activeCell = null;
        });
    });

    // Target-plus click handler (opens field selector modal)
    targetPluses.forEach(tp => {
        tp.addEventListener('click', function (e) {
            e.stopPropagation();
            if (currentMode === 'preview' || isReadOnly) return;

            activeTargetPlus = this;

            const modalSearch = document.getElementById('modalFieldSearchInput');
            if (modalSearch) {
                modalSearch.value = '';
                modalSearch.dispatchEvent(new Event('input'));
            }

            const modalEl = document.getElementById('fieldSelectorModal');
            if (modalEl) bs.Modal.getOrCreateInstance(modalEl).show();
        });
    });

    // Modal field selection handler
    const modalFieldItems = document.querySelectorAll('.modal-field-item');
    modalFieldItems.forEach(item => {
        const addBtn = item.querySelector('.select-field-btn');

        const selectFn = function (e) {
            e.stopPropagation();
            if (!activeTargetPlus || isReadOnly) return;

            const fieldId = item.getAttribute('data-field');
            const fieldLabel = item.getAttribute('data-label');

            const cellEl = activeTargetPlus.closest('.grid-cell');
            if (cellEl) {
                bindFieldToCell(cellEl, fieldId, fieldLabel);
            }

            const modalEl = document.getElementById('fieldSelectorModal');
            if (modalEl) bs.Modal.getOrCreateInstance(modalEl).hide();

            activeTargetPlus = null;
        };

        item.addEventListener('click', selectFn);
        if (addBtn) {
            addBtn.addEventListener('click', selectFn);
        }
    });

    // Modal search filtering
    const modalSearchInput = document.getElementById('modalFieldSearchInput');
    if (modalSearchInput) {
        modalSearchInput.addEventListener('input', function () {
            const query = this.value.toLowerCase().trim();
            modalFieldItems.forEach(item => {
                const text = item.innerText.toLowerCase();
                const fieldId = (item.getAttribute('data-field') || '').toLowerCase();
                item.style.setProperty('display', (text.includes(query) || fieldId.includes(query)) ? 'flex' : 'none', 'important');
            });
        });
    }

    // Clear selected cell
    if (btnClear) {
        btnClear.addEventListener('click', function () {
            if (isReadOnly) return;
            if (!activeCell) {
                window.showToast('danger', 'กรุณาคลิกเลือกช่องที่ต้องการล้างข้อมูลก่อน');
                return;
            }
            unbindFieldFromCell(activeCell);
            activeCell.classList.remove('active');
            activeCell = null;
            window.showToast('primary', 'ล้างข้อมูลในช่องที่เลือกแล้ว');
        });
    }

    // Reset all cells
    function doResetAll() {
        cells.forEach(cell => {
            unbindFieldFromCell(cell);
            cell.classList.remove('active');
        });
        savedLayout = {};
        activeCell = null;
        setDirty(true);
        window.showToast('primary', 'รีเซ็ตแบบฟอร์มเรียบร้อยแล้ว');
    }

    if (btnReset) {
        btnReset.addEventListener('click', function () {
            if (isReadOnly) return;
            window.showConfirmModal({
                title: 'รีเซ็ตแบบฟอร์ม',
                message: resetConfirmMessage,
                type: 'danger',
                iconClass: 'bi-arrow-counterclockwise text-danger',
                confirmText: 'ล้างฟอร์ม',
                onConfirm: doResetAll,
            });
        });
    }

    // Save Layout via Fetch API
    if (btnSave) {
        btnSave.addEventListener('click', async function () {
            if (isReadOnly || !saveUrl) return;
            const originalHtml = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Saving...';

            localStorage.setItem(layoutKey, JSON.stringify(savedLayout));

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            try {
                const response = await fetch(saveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ layout: savedLayout }),
                });

                const res = await response.json().catch(() => ({}));

                if (!response.ok || res.success === false) {
                    throw new Error(res.message || response.statusText || 'เกิดข้อผิดพลาดในการบันทึกข้อมูล');
                }

                setDirty(false);
                window.showToast('success', res.message || 'บันทึกตำแหน่งเลย์เอาต์เรียบร้อยแล้ว!');
            } catch (err) {
                window.showToast('danger', err.message || 'เกิดข้อผิดพลาดในการบันทึกข้อมูล');
                console.error(err);
            } finally {
                this.disabled = false;
                this.innerHTML = originalHtml;
            }
        });
    }

    // Browser beforeunload protection
    function handleBeforeUnload(e) {
        if (isDirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    }
    window.addEventListener('beforeunload', handleBeforeUnload);

    // Back button navigation protection (Dirty check)
    if (btnBack) {
        btnBack.addEventListener('click', function (e) {
            if (isDirty) {
                e.preventDefault();
                const modalEl = document.getElementById('unsavedWarningModal');
                if (modalEl) bs.Modal.getOrCreateInstance(modalEl).show();
            }
        });
    }

    // Confirm leave button inside unsaved warning modal (bypass browser Leave site? dialog)
    const btnConfirmLeave = document.getElementById('btnConfirmLeave');
    if (btnConfirmLeave) {
        btnConfirmLeave.addEventListener('click', function () {
            isDirty = false;
            window.removeEventListener('beforeunload', handleBeforeUnload);
        });
    }

    // --- HTML5 Drag and Drop Handlers ---
    fields.forEach(field => {
        field.addEventListener('dragstart', function (e) {
            if (currentMode === 'preview' || isReadOnly) {
                e.preventDefault();
                return;
            }
            e.dataTransfer.setData('field-id', this.getAttribute('data-field'));
            e.dataTransfer.setData('field-name', this.querySelector('span').innerText.trim());
            this.style.opacity = '0.5';
        });

        field.addEventListener('dragend', function () {
            this.style.opacity = '1.0';
        });
    });

    cells.forEach(cell => {
        cell.addEventListener('dragover', function (e) {
            if (currentMode === 'preview' || isReadOnly) return;
            e.preventDefault();
            if (this.querySelector('.cell-content')) {
                this.classList.add('drag-over');
            }
        });

        cell.addEventListener('dragleave', function () {
            this.classList.remove('drag-over');
        });

        cell.addEventListener('drop', function (e) {
            if (currentMode === 'preview' || isReadOnly) return;
            e.preventDefault();
            this.classList.remove('drag-over');

            if (!this.querySelector('.cell-content')) return;

            const fieldId = e.dataTransfer.getData('field-id');
            const fieldName = e.dataTransfer.getData('field-name');
            if (!fieldId || !fieldName) return;

            bindFieldToCell(this, fieldId, fieldName);
        });
    });

    targetPluses.forEach(tp => {
        tp.addEventListener('dragover', function (e) {
            if (currentMode === 'preview' || isReadOnly) return;
            e.preventDefault();
            e.stopPropagation();
            this.classList.add('drag-over');
        });

        tp.addEventListener('dragleave', function (e) {
            e.stopPropagation();
            this.classList.remove('drag-over');
        });

        tp.addEventListener('drop', function (e) {
            if (currentMode === 'preview' || isReadOnly) return;
            e.preventDefault();
            e.stopPropagation();
            this.classList.remove('drag-over');

            const fieldId = e.dataTransfer.getData('field-id');
            const fieldName = e.dataTransfer.getData('field-name');
            if (!fieldId || !fieldName) return;

            const cellEl = this.closest('.grid-cell');
            if (cellEl) {
                bindFieldToCell(cellEl, fieldId, fieldName);
            }
        });
    });

    // Right sidebar field search filter
    const searchInput = document.getElementById('fieldSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const query = this.value.toLowerCase().trim();
            fields.forEach(field => {
                const text = field.innerText.toLowerCase();
                const fieldId = (field.getAttribute('data-field') || '').toLowerCase();
                field.style.setProperty('display', (text.includes(query) || fieldId.includes(query)) ? 'flex' : 'none', 'important');
            });
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if (window.__TEMPLATE_DESIGNER_CONFIG__) {
        initTemplateDesigner(window.__TEMPLATE_DESIGNER_CONFIG__);
    }
});
