/**
 * Piece preview: draws one piece to scale on its board, with its edging and the
 * board's grain, into an <svg class="piece-preview">. Styles: piece-preview.css.
 *
 * Shared by the customer's pieces editor (manage-projects.js) and the staff
 * order page (admin/job.php), so both show the same drawing.
 *
 *   KbmPiecePreview.draw(svg, {
 *       sheet:  { name, length, width, grain: 'none'|'length'|'width' } | null,
 *       length, width,                       // the piece, in mm
 *       edges:  { top, bottom, left, right }, // edging names, '' for none
 *       maxHeight                            // optional: tallest the drawing may be (px)
 *   })  ->  { state: 'fits'|'rotated'|'no', turned: bool }
 *
 * Edges as entered on the pieces form: L1 top, L2 bottom, W2 left, W1 right.
 */
(function (global) {
    'use strict';

    const SVG_NS = 'http://www.w3.org/2000/svg';
    const GRAIN_TEXT = { length: 'grain along the length', width: 'grain across the width' };

    function svgEl(tag, attrs, text) {
        const el = document.createElementNS(SVG_NS, tag);
        Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, v));
        if (text !== undefined) el.textContent = text;
        return el;
    }

    /**
     * 'fits' (piece length along the board length) | 'rotated' (piece length
     * across the board) | 'no'. The piece length must follow the grain.
     */
    function fit(length, width, sheet) {
        const normal = sheet.grain !== 'width';
        const turned = sheet.grain !== 'length';
        if (normal && length <= sheet.length && width <= sheet.width) return 'fits';
        if (turned && length <= sheet.width && width <= sheet.length) return 'rotated';
        return 'no';
    }

    /** "Name (L × W mm) · grain …" for a caption under the drawing. */
    function boardText(sheet) {
        return sheet
            ? `${sheet.name} (${sheet.length} × ${sheet.width} mm)${sheet.grain && sheet.grain !== 'none' ? ' · ' + GRAIN_TEXT[sheet.grain] : ''}`
            : '';
    }

    function draw(svg, opts) {
        while (svg.firstChild) svg.removeChild(svg.firstChild);

        const sheet = opts.sheet && opts.sheet.length > 0 && opts.sheet.width > 0 ? opts.sheet : null;
        let length = Number(opts.length);
        let width = Number(opts.width);
        const hasPiece = length > 0 && width > 0;
        let edges = Object.assign({ top: '', bottom: '', left: '', right: '' }, opts.edges || {});

        // Draw in real pixels: the drawing is as wide as the panel, and its
        // height follows the board's shape.
        const W = Math.max(Math.round(svg.getBoundingClientRect().width) || 640, 280);
        const setHeight = (h) => {
            svg.setAttribute('viewBox', `0 0 ${W} ${Math.round(h)}`);
            svg.style.height = `${Math.round(h)}px`;
        };

        if (!sheet && !hasPiece) {
            setHeight(200);
            svg.appendChild(svgEl('text', { x: W / 2, y: 104, 'text-anchor': 'middle', class: 'hint' }, 'Choose a board and enter the piece size'));
            return { state: 'fits', turned: false };
        }

        const state = hasPiece && sheet ? fit(length, width, sheet) : 'fits';
        // Turned: the piece's length runs across the board. That's "rotated to fit"
        // on a plain board, and the required way round when the grain runs across.
        const turned = state === 'rotated' || (state === 'no' && !!sheet && sheet.grain === 'width');
        if (turned) {
            [length, width] = [width, length];
            edges = { top: edges.left, bottom: edges.right, left: edges.bottom, right: edges.top };
        }

        // Size label in the customer's terms (before any display rotation).
        const dimLabel = `${turned ? width : length} × ${turned ? length : width} mm${state === 'no' ? ' — too big' : ''}`;

        // Display only: always draw the board landscape (long side across) so it can
        // fill the panel width. The piece and its edging turn with the board.
        let boardL = sheet ? sheet.length : 0;
        let boardW = sheet ? sheet.width : 0;
        const swapped = !!(sheet && boardW > boardL);
        if (swapped) {
            [boardL, boardW] = [boardW, boardL];
            [length, width] = [width, length];
            edges = { top: edges.left, left: edges.top, bottom: edges.right, right: edges.bottom };
        }

        // The board spans 80% of the panel width (10% margin each side for edging
        // labels), but the drawing is kept compact: at most 360px (or 45% of the
        // screen) tall. On wide screens the height limit wins and the board is centred.
        const padX = W * 0.1, padY = 30;
        const spanL = Math.max(boardL, hasPiece ? length : 0);
        const spanW = Math.max(boardW, hasPiece ? width : 0);
        const maxH = opts.maxHeight > 0 ? Math.max(140, opts.maxHeight) : Math.max(200, Math.min(360, window.innerHeight * 0.45));
        const scale = Math.min((W - padX * 2) / spanL, (maxH - padY * 2) / spanW);
        const H = spanW * scale + padY * 2;
        const ox = (W - spanL * scale) / 2;
        const oy = padY;
        setHeight(H);

        // Grain lines: across the drawing when the grain follows the drawn board length.
        const grainAcross = sheet && sheet.grain && sheet.grain !== 'none' ? ((sheet.grain === 'length') !== swapped) : null;
        const grainLines = (x, y, w, h) => {
            if (grainAcross === null) return;
            const step = 9;
            const g = svgEl('g', { class: 'grain' });
            if (grainAcross) {
                for (let gy = y + step; gy < y + h - 2; gy += step) g.appendChild(svgEl('line', { x1: x, y1: gy, x2: x + w, y2: gy }));
            } else {
                for (let gx = x + step; gx < x + w - 2; gx += step) g.appendChild(svgEl('line', { x1: gx, y1: y, x2: gx, y2: y + h }));
            }
            svg.appendChild(g);
        };

        if (sheet) {
            svg.appendChild(svgEl('rect', { x: ox, y: oy, width: boardL * scale, height: boardW * scale, class: 'board' }));
            grainLines(ox, oy, boardL * scale, boardW * scale);
        }

        if (!hasPiece) {
            svg.appendChild(svgEl('text', { x: W / 2, y: H / 2, 'text-anchor': 'middle', class: 'hint' }, 'Enter the piece length and width'));
            return { state, turned };
        }

        const pw = length * scale, ph = width * scale;
        svg.appendChild(svgEl('rect', { x: ox, y: oy, width: pw, height: ph, class: 'piece' + (state === 'no' ? ' too-big' : '') }));
        grainLines(ox, oy, pw, ph);

        const lines = {
            top: [ox, oy, ox + pw, oy],
            bottom: [ox, oy + ph, ox + pw, oy + ph],
            left: [ox, oy, ox, oy + ph],
            right: [ox + pw, oy, ox + pw, oy + ph],
        };
        Object.entries(edges).forEach(([side, name]) => {
            if (!name) return;
            const [x1, y1, x2, y2] = lines[side];
            svg.appendChild(svgEl('line', { x1, y1, x2, y2, class: 'edge' }));
            const label = { top: [ox + pw / 2, oy - 6, 'middle'], bottom: [ox + pw / 2, oy + ph + 14, 'middle'],
                            left: [ox - 6, oy + ph / 2, 'end'], right: [ox + pw + 6, oy + ph / 2, 'start'] }[side];
            svg.appendChild(svgEl('text', { x: label[0], y: label[1], 'text-anchor': label[2], class: 'edge-label' }, name));
        });

        // Size label: inside the piece when there is room, otherwise just below it.
        const roomInside = pw >= dimLabel.length * 7 + 12 && ph >= 24;
        svg.appendChild(svgEl('text', roomInside
            ? { x: ox + pw / 2, y: oy + ph / 2 + 4, 'text-anchor': 'middle', class: 'dim' }
            : { x: ox, y: Math.min(oy + ph + (edges.bottom ? 30 : 16), H - 4), 'text-anchor': 'start', class: 'dim' }, dimLabel));

        return { state, turned };
    }

    global.KbmPiecePreview = { draw, fit, boardText, GRAIN_TEXT };
})(window);
