/**
 * Manage pieces page (app/Views/jobs/manage_projects.php).
 * Loaded only on that page.
 *
 * - Board Type filters the Board list; picking a board selects its type.
 * - Each row is checked as you type and when the board changes
 *   (size must fit the board; on a grained board the piece length runs along
 *   the grain, so it can only go one way round).
 * - Grain: 'none' | 'length' (along the board length) | 'width' (across it).
 * - Preview draws the active row to scale on its board, with edging.
 * - Add Row copies the previous row's board and edging.
 * - Warns before leaving with unsaved changes.
 */
(function () {
    'use strict';

    const form = document.getElementById('projects-form');
    const container = document.getElementById('project-container');
    if (!form || !container) return;

    const locked = form.dataset.locked === '1';
    const svg = document.getElementById('preview-svg');
    const caption = document.getElementById('preview-caption');
    const boardCaption = document.getElementById('preview-board');

    let activeRow = null;
    let dirty = false;
    let submitting = false;

    // ---------- helpers ----------
    const rows = () => Array.from(container.querySelectorAll('.project-row'));
    const field = (row, name) => row.querySelector(`[name="${name}[]"]`);
    const num = (input) => {
        const v = parseFloat(input && input.value);
        return Number.isFinite(v) ? v : NaN;
    };

    function selectedSheet(row) {
        const select = field(row, 'sheet_id');
        const opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) return null;
        return {
            id: opt.value,
            name: opt.dataset.name || opt.textContent.trim(),
            length: parseFloat(opt.dataset.length) || 0,
            width: parseFloat(opt.dataset.width) || 0,
            stock: parseInt(opt.dataset.stock || '0', 10),
            grain: opt.dataset.grain || 'none',
        };
    }

    function edgeName(row, fieldName) {
        const select = field(row, fieldName);
        return select && select.value ? select.options[select.selectedIndex].textContent.trim() : '';
    }

    // Fit rules and the drawing are shared with the staff order page (piece-preview.js).
    const fit = KbmPiecePreview.fit;

    function isBlankNewRow(row) {
        return !field(row, 'project_id').value
            && !field(row, 'sheet_id').value
            && !field(row, 'sheet_length').value
            && !field(row, 'sheet_width').value
            && !field(row, 'other_details').value.trim();
    }

    // ---------- option lists (filled on first use) ----------
    // Rows are sent with only their chosen option; the full list comes from a <template>
    // the first time the select is opened or focused, keeping the chosen value.
    const OPTION_TEMPLATES = { 'board-type-select': 'opts-board-type', 'sheet-select': 'opts-sheet', 'edge-select': 'opts-edge' };
    function fillSelect(select) {
        if (!select || select.dataset.full === '1' || select.disabled) return;
        const cls = Object.keys(OPTION_TEMPLATES).find((c) => select.classList.contains(c));
        const tpl = cls && document.getElementById(OPTION_TEMPLATES[cls]);
        if (!tpl) return;
        const value = select.value;
        select.replaceChildren(tpl.content.cloneNode(true));
        select.value = value;
        if (select.value !== value) select.selectedIndex = 0;
        select.dataset.full = '1';
        if (cls === 'sheet-select') filterBoards(select.closest('.project-row'));
    }
    // mousedown runs before the list opens; focusin covers the keyboard.
    ['mousedown', 'focusin', 'touchstart'].forEach((type) => {
        container.addEventListener(type, (e) => {
            if (e.target.tagName === 'SELECT') fillSelect(e.target);
        }, { passive: true });
    });

    // ---------- board type filter ----------
    function filterBoards(row) {
        const type = row.querySelector('.board-type-select').value;
        const select = field(row, 'sheet_id');
        Array.from(select.options).forEach((opt) => {
            if (!opt.value) return;
            const show = !type || opt.dataset.boardType === type;
            opt.hidden = !show;
            opt.disabled = !show;
            if (!show && opt.selected) select.value = '';
        });
    }

    // ---------- validation ----------
    function setError(input, message) {
        input.classList.add('is-invalid');
        const msg = document.createElement('div');
        msg.className = 'field-error';
        msg.textContent = message;
        input.parentElement.appendChild(msg);
    }

    /** Validates one row, shows messages under the fields, returns true if OK. */
    function validateRow(row) {
        row.querySelectorAll('.field-error').forEach((el) => el.remove());
        row.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        row.classList.remove('row-invalid');
        row.removeAttribute('title');

        if (isBlankNewRow(row)) return true; // ignored on save

        const sheetSelect = field(row, 'sheet_id');
        const lengthInput = field(row, 'sheet_length');
        const widthInput = field(row, 'sheet_width');
        const qtyInput = field(row, 'quantity');
        const sheet = selectedSheet(row);
        const length = num(lengthInput);
        const width = num(widthInput);
        const qty = num(qtyInput);
        let ok = true;

        if (!sheet) {
            setError(sheetSelect, 'Choose a board.');
            ok = false;
        } else if (sheet.stock <= 0 && sheet.id !== row.dataset.originalSheet) {
            setError(sheetSelect, 'This board is out of stock.');
            ok = false;
        }

        if (!(length > 0)) { setError(lengthInput, 'Enter a length.'); ok = false; }
        if (!(width > 0)) { setError(widthInput, 'Enter a width.'); ok = false; }
        if (!(Number.isInteger(qty) && qty >= 1 && qty <= 1000)) { setError(qtyInput, '1 to 1000.'); ok = false; }

        if (sheet && length > 0 && width > 0 && fit(length, width, sheet) === 'no') {
            setError(lengthInput, sheet.grain === 'none'
                ? `Too big for this board (${sheet.length} × ${sheet.width}).`
                : `Doesn't fit along the grain (board ${sheet.length} × ${sheet.width}).`);
            widthInput.classList.add('is-invalid');
            ok = false;
        }

        if (!ok) row.classList.add('row-invalid');
        return ok;
    }

    // ---------- preview (to scale) ----------
    function renderPreview(row) {
        if (!row) {
            while (svg.firstChild) svg.removeChild(svg.firstChild);
            return;
        }

        const index = rows().indexOf(row) + 1;
        const sheet = selectedSheet(row);

        caption.textContent = `Previewing row ${index} of ${rows().length}`;
        boardCaption.textContent = KbmPiecePreview.boardText(sheet);

        // Edges as entered: L1 top, L2 bottom, W2 left, W1 right.
        const result = KbmPiecePreview.draw(svg, {
            sheet,
            length: num(field(row, 'sheet_length')),
            width: num(field(row, 'sheet_width')),
            edges: {
                top: edgeName(row, 'edging_length1'),
                bottom: edgeName(row, 'edging_length2'),
                left: edgeName(row, 'edging_width2'),
                right: edgeName(row, 'edging_width1'),
            },
        });

        if (result.state === 'rotated') {
            caption.textContent = `Previewing row ${index} of ${rows().length} · `
                + (sheet.grain === 'width' ? 'length along the grain' : 'rotated to fit');
        }
    }

    function setActive(row) {
        if (activeRow) activeRow.classList.remove('is-active');
        activeRow = row;
        if (row) row.classList.add('is-active');
        renderPreview(row);
    }

    // ---------- rows ----------
    function renumber() {
        const all = rows();
        all.forEach((row, i) => {
            row.querySelector('.row-number').textContent = i + 1;
            row.querySelector('.remove-row-btn').disabled = locked || all.length <= 1;
        });
    }

    function addRow() {
        const all = rows();
        const source = all[all.length - 1];
        const row = source.cloneNode(true);

        // Copy selections (cloneNode doesn't keep the live select values).
        row.querySelectorAll('select').forEach((select, i) => {
            select.value = source.querySelectorAll('select')[i].value;
        });
        field(row, 'project_id').value = '';
        field(row, 'sheet_length').value = '';
        field(row, 'sheet_width').value = '';
        field(row, 'quantity').value = '1';
        field(row, 'other_details').value = '';
        row.dataset.originalSheet = '';
        row.classList.remove('is-active', 'row-invalid');
        row.removeAttribute('title');
        row.querySelectorAll('.field-error').forEach((el) => el.remove());
        row.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));

        container.appendChild(row);
        filterBoards(row);
        renumber();
        setActive(row);
        dirty = true;
        field(row, 'sheet_length').focus();
        row.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    // ---------- events ----------
    container.addEventListener('focusin', (e) => {
        const row = e.target.closest('.project-row');
        if (row && row !== activeRow) setActive(row);
    });

    container.addEventListener('change', (e) => {
        const row = e.target.closest('.project-row');
        if (!row) return;
        dirty = true;

        if (e.target.classList.contains('board-type-select')) {
            filterBoards(row);
        }
        if (e.target.classList.contains('sheet-select')) {
            const opt = e.target.options[e.target.selectedIndex];
            const typeSelect = row.querySelector('.board-type-select');
            if (opt && opt.dataset.boardType && typeSelect.value !== opt.dataset.boardType) {
                typeSelect.value = opt.dataset.boardType;
                filterBoards(row);
            }
        }
        validateRow(row);
        setActive(row);
    });

    container.addEventListener('input', (e) => {
        const row = e.target.closest('.project-row');
        if (!row) return;
        dirty = true;
        validateRow(row);
        if (row === activeRow) renderPreview(row); else setActive(row);
    });

    // Clicking a row (outside its inputs) or its eye button previews it and brings
    // the preview into view. Works on locked jobs too, where the inputs are disabled.
    const previewPanel = svg.closest('.mp-panel');
    function showPreviewOf(row) {
        if (row !== activeRow) setActive(row);
        const r = previewPanel.getBoundingClientRect();
        if (r.top < 60 || r.top > window.innerHeight * 0.5) {
            // Leave room for the sticky navbar.
            const nav = document.getElementById('siteHeader');
            const offset = (nav ? nav.getBoundingClientRect().height : 60) + 12;
            window.scrollTo({ top: r.top + window.scrollY - offset, behavior: 'smooth' });
        }
    }
    container.addEventListener('click', (e) => {
        const row = e.target.closest('.project-row');
        if (!row || e.target.closest('input, select, textarea, label, .remove-row-btn')) return;
        showPreviewOf(row);
    });
    container.addEventListener('keydown', (e) => {
        const btn = e.target.closest('.preview-row-btn');
        if (btn && (e.key === 'Enter' || e.key === ' ')) {
            e.preventDefault();
            showPreviewOf(btn.closest('.project-row'));
        }
    });

    container.addEventListener('click', (e) => {
        const btn = e.target.closest('.remove-row-btn');
        if (!btn || rows().length <= 1) return;
        const row = btn.closest('.project-row');
        if (!confirm('Remove this row? It will be deleted when you save.')) return;
        row.remove();
        dirty = true;
        renumber();
        setActive(rows()[0]);
    });

    // Redraw the preview at the new width when the window is resized.
    let resizeTimer = null;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => renderPreview(activeRow), 150);
    });

    const addBtn = document.getElementById('add-row-btn');
    if (addBtn) addBtn.addEventListener('click', addRow);

    form.addEventListener('submit', (e) => {
        const invalid = rows().filter((row) => !validateRow(row));
        if (invalid.length) {
            e.preventDefault();
            setActive(invalid[0]);
            invalid[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            alert(`Please fix ${invalid.length === 1 ? 'row ' + (rows().indexOf(invalid[0]) + 1) : invalid.length + ' rows'} before saving.`);
            return;
        }
        submitting = true;

        // Send all rows as one JSON field. Sent field by field, a big cutting list
        // passes PHP's max_input_vars limit (1000 fields by default) and the rows
        // after the limit would be lost.
        const rowsJson = document.getElementById('rows-json');
        if (rowsJson && window.JSON) {
            rowsJson.value = JSON.stringify(rows().map((row) => {
                const data = {};
                row.querySelectorAll('[name$="[]"]').forEach((el) => { data[el.name.slice(0, -2)] = el.value; });
                return data;
            }));
            // Disabled fields are not sent; re-enabled if the user comes back (see pageshow).
            form.querySelectorAll('.project-row [name$="[]"]').forEach((el) => { el.disabled = true; });
        }

        // Prevent double submits; the clicked button's name/value is still sent.
        setTimeout(() => document.querySelectorAll('button[form="projects-form"], #projects-form button[type="submit"]')
            .forEach((b) => { b.disabled = true; }), 0);

        // Loader: Save, Save & Optimize or Save & Re-optimize (from the clicked button).
        if (window.KbmLoader) {
            const mode = (e.submitter && e.submitter.getAttribute('data-loader')) || 'save';
            window.KbmLoader.show(mode);
        }
    });

    // Back/forward cache: the page can come back with the fields disabled at submit.
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        submitting = false;
        form.querySelectorAll('.project-row [name$="[]"]:disabled').forEach((el) => { el.disabled = false; });
        document.querySelectorAll('button[form="projects-form"], #projects-form button[type="submit"]')
            .forEach((b) => { b.disabled = false; });
        const rowsJson = document.getElementById('rows-json');
        if (rowsJson) rowsJson.value = '';
    });

    window.addEventListener('beforeunload', (e) => {
        if (dirty && !submitting) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    // ---------- init ----------
    rows().forEach((row) => {
        filterBoards(row);
        // Show field messages; keep the server's highlight even for errors only it can detect.
        const serverInvalid = row.classList.contains('row-invalid');
        const serverTitle = row.getAttribute('title');
        validateRow(row);
        if (serverInvalid) {
            row.classList.add('row-invalid');
            if (serverTitle) row.setAttribute('title', serverTitle);
        }
    });
    renumber();
    setActive(container.querySelector('.project-row.row-invalid') || rows()[0]);
})();
